<?php
require_once __DIR__ . "/../Models/admin-avis.php";

// Mettre false une fois la page terminée : affiche le vrai message MySQL en cas d'erreur
const MODE_DEBUG = true;

$erreurs = [];          // erreurs de la modale de réponse
$erreurAction = null;   // erreur d'une action de la liste (affichée en haut de page)
$ancien = ['idavis' => '', 'reponse' => ''];

$messages = [
    'statut'  => "Statut de l'avis mis à jour.",
    'reponse' => 'Réponse enregistrée.',
    'suppr'   => 'Avis supprimé.',
];
$messageSucces = $messages[parametre($_GET, 'msg')] ?? null;

// Filtres de la liste (dans l'adresse de la page)
$filtres = [
    'q'      => mb_substr(parametre($_GET, 'q'), 0, 100),
    'note'   => in_array(parametre($_GET, 'note'), ['1', '2', '3', '4', '5'], true) ? parametre($_GET, 'note') : '',
    'statut' => isset(STATUTS_AVIS[parametre($_GET, 'statut')]) ? parametre($_GET, 'statut') : '',
];

// ===== Aiguillage des actions =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = parametre($_POST, 'action');

    try {
        if ($action === 'statut') {
            $erreurAction = traiterStatut($pdo);
        } elseif ($action === 'repondre') {
            traiterReponse($pdo, $erreurs, $ancien);
        } elseif ($action === 'supprimer') {
            $erreurAction = traiterSuppression($pdo);
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $detail = MODE_DEBUG ? ' [' . $e->getMessage() . ']' : '';
        if ($action === 'repondre') {
            $erreurs[] = "Erreur lors de l'enregistrement. Réessayez." . $detail;
        } else {
            $erreurAction = "Erreur lors de l'opération. Réessayez." . $detail;
        }
    }
}

// ===== Données de la page =====
$stats = statsAvis($pdo);
$liste = listerAvis($pdo, $filtres['q'], $filtres['note'], $filtres['statut'], max(1, (int) parametre($_GET, 'page')));
$avis    = $liste['lignes'];
$total   = $liste['total'];
$page    = $liste['page'];
$nbPages = $liste['nb_pages'];

// ===== Traitements =====
function parametre(array $source, string $nom): string
{
    $valeur = $source[$nom] ?? '';
    return is_string($valeur) ? trim($valeur) : '';
}

// On revient sur la même page de la liste, avec les mêmes filtres
function rediriger(string $msg): void
{
    $params = array_filter(
        array_intersect_key($_GET, array_flip(['q', 'note', 'statut', 'page'])),
        fn($v) => is_string($v) && $v !== ''
    );
    $params['msg'] = $msg;
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '?' . http_build_query($params));
    exit;
}

function traiterStatut(PDO $pdo): ?string
{
    $id = (int) parametre($_POST, 'idavis');
    $statut = parametre($_POST, 'statut');

    if (!isset(STATUTS_AVIS[$statut])) {
        return 'Statut invalide.';
    }
    if (!trouverAvis($pdo, $id)) {
        return 'Avis introuvable.';
    }

    changerStatutAvis($pdo, $id, $statut);
    rediriger('statut');
    return null;
}

function traiterReponse(PDO $pdo, array &$erreurs, array &$ancien): void
{
    $ancien = [
        'idavis'  => parametre($_POST, 'idavis'),
        'reponse' => parametre($_POST, 'reponse'),
    ];

    if (!ctype_digit($ancien['idavis']) || !trouverAvis($pdo, (int) $ancien['idavis'])) {
        $erreurs[] = 'Avis introuvable.';
        return;
    }
    if (mb_strlen($ancien['reponse']) > 1000) {
        $erreurs[] = 'La réponse est limitée à 1000 caractères.';
        return;
    }

    repondreAvis($pdo, (int) $ancien['idavis'], $ancien['reponse']);
    rediriger('reponse');
}

function traiterSuppression(PDO $pdo): ?string
{
    $id = (int) parametre($_POST, 'idavis');
    if (!trouverAvis($pdo, $id)) {
        return 'Avis introuvable.';
    }

    supprimerAvis($pdo, $id);
    rediriger('suppr');
    return null;
}

// ===== Affichage =====
function echapper(string $valeur): string
{
    return htmlspecialchars($valeur, ENT_QUOTES, 'UTF-8');
}

function initiales(string $prenom, string $nom): string
{
    return mb_strtoupper(mb_substr($prenom, 0, 1, 'UTF-8') . mb_substr($nom, 0, 1, 'UTF-8'), 'UTF-8');
}

// Couleur de l'avatar : toujours la même pour un même utilisateur
function couleurAvatar(string $id): string
{
    $couleurs = ['pink', 'blue', 'yellow', 'green', 'purple'];
    return $couleurs[crc32($id) % count($couleurs)];
}

// "24 nov. 2026"
function dateCourte(?string $date): string
{
    $ts = $date ? strtotime($date) : false;
    if (!$ts) {
        return '—';
    }
    $mois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin',
             'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    return date('j', $ts) . ' ' . $mois[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

function classeStatut(string $statut): string
{
    return match ($statut) {
        'publie'     => 'status--confirmed',
        'en_attente' => 'status--pending',
        default      => 'status--cancelled',
    };
}

// ★★★★☆
function etoiles(int $note): string
{
    $note = max(0, min(5, $note));
    $html = '<span class="etoiles" role="img" aria-label="' . $note . ' sur 5">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<i class="' . ($i <= $note ? 'fa-solid' : 'fa-regular') . ' fa-star" aria-hidden="true"></i>';
    }
    return $html . '</span>';
}

function renderAvis(array $avis): void
{
    foreach ($avis as $a) {
        $id        = (int) $a['idavis'];
        $client    = trim((string) $a['prenom'] . ' ' . (string) $a['nom']);
        $statut    = (string) $a['statut'];
        $note      = (int) $a['note'];
        $titre     = (string) ($a['titre'] ?? '');
        $commentaire = (string) $a['commentaire'];
        $reponse   = (string) ($a['reponse'] ?? '');

        // Élément noté : la prestation si elle existe, sinon la destination
        $lieu = trim((string) ($a['nomville'] ?? '') . ($a['nompays'] ? ', ' . $a['nompays'] : ''), ', ');
        if ($a['nomprestation'] !== null) {
            $element = (string) $a['nomprestation'];
            $detail  = trim((string) ($a['typeprestation'] ?? 'Prestation') . ' · ' . (string) $a['nomdestination']);
        } else {
            $element = (string) $a['nomdestination'];
            $detail  = 'Destination' . ($lieu !== '' ? ' · ' . $lieu : '');
        }

        // Les data-* servent à remplir la fenêtre de réponse
        echo '<tr data-id="' . $id . '" data-client="' . echapper($client) . '" data-note="' . $note . '"'
           . ' data-element="' . echapper($element) . '" data-titre="' . echapper($titre) . '"'
           . ' data-commentaire="' . echapper($commentaire) . '" data-reponse="' . echapper($reponse) . '">';

        echo '<td><span class="client-cell"><span class="avatar avatar--' . couleurAvatar((string) $a['idutilisateur']) . '">'
           . echapper(initiales((string) $a['prenom'], (string) $a['nom'])) . '</span>'
           . '<span><strong>' . echapper($client) . '</strong><small>' . echapper((string) $a['email']) . '</small></span></span></td>';

        echo '<td class="avis-texte">' . etoiles($note);
        if ($titre !== '') {
            echo '<strong>' . echapper($titre) . '</strong>';
        }
        echo '<p>' . echapper(mb_strimwidth($commentaire, 0, 160, '…', 'UTF-8')) . '</p>';
        if ($reponse !== '') {
            echo '<span class="avis-reponse-badge"><i class="fa-solid fa-reply" aria-hidden="true"></i> Répondu</span>';
        }
        echo '</td>';

        echo '<td><strong>' . echapper($element) . '</strong><small>' . echapper($detail) . '</small></td>';
        echo '<td>' . dateCourte($a['date_avis']) . '</td>';
        echo '<td><span class="status ' . classeStatut($statut) . '">' . (STATUTS_AVIS[$statut] ?? $statut) . '</span></td>';

        echo '<td><div class="row-actions">';
        echo '<button type="button" class="row-menu reply-avis" aria-label="Répondre à ' . echapper($client) . '" title="Répondre">'
           . '<i class="fa-solid fa-reply" aria-hidden="true"></i></button>';

        if ($statut !== 'publie') {
            echo boutonStatut($id, 'publie', 'Publier', 'fa-circle-check', 'row-menu--ok');
        }
        if ($statut !== 'masque') {
            echo boutonStatut($id, 'masque', 'Masquer', 'fa-eye-slash', '');
        }

        echo '<form method="post" class="inline-form delete-form" data-nom="' . echapper($client) . '">';
        echo '<input type="hidden" name="action" value="supprimer">';
        echo '<input type="hidden" name="idavis" value="' . $id . '">';
        echo '<button type="submit" class="row-menu" aria-label="Supprimer l\'avis de ' . echapper($client) . '" title="Supprimer">'
           . '<i class="fa-regular fa-trash-can" aria-hidden="true"></i></button></form>';
        echo '</div></td>';
        echo '</tr>';
    }
}

function boutonStatut(int $id, string $statut, string $libelle, string $icone, string $classe): string
{
    return '<form method="post" class="inline-form">'
         . '<input type="hidden" name="action" value="statut">'
         . '<input type="hidden" name="idavis" value="' . $id . '">'
         . '<input type="hidden" name="statut" value="' . $statut . '">'
         . '<button type="submit" class="row-menu ' . $classe . '" aria-label="' . $libelle . ' cet avis" title="' . $libelle . '">'
         . '<i class="fa-solid ' . $icone . '" aria-hidden="true"></i></button></form>';
}

// Adresse d'une page de la liste, en gardant la recherche et les filtres
function urlPage(int $page, array $filtres): string
{
    $params = array_filter($filtres, fn($v) => $v !== '');
    if ($page > 1) {
        $params['page'] = $page;
    }
    return '?' . http_build_query($params);
}

// 1 … 4 5 6 … 31
function pagesAffichees(int $page, int $nbPages): array
{
    $pages = array_unique(array_filter(
        [1, $page - 1, $page, $page + 1, $nbPages],
        fn($p) => $p >= 1 && $p <= $nbPages
    ));
    sort($pages);

    $resultat = [];
    $precedent = 0;
    foreach ($pages as $p) {
        if ($p - $precedent > 1) {
            $resultat[] = '...';
        }
        $resultat[] = $p;
        $precedent = $p;
    }
    return $resultat;
}