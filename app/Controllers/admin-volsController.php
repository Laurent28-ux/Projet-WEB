<?php
require_once __DIR__ . "/../Models/admin-vols.php";

// Mettre false une fois la page terminée : affiche le vrai message MySQL en cas d'erreur
const MODE_DEBUG = true;

$erreurs = [];             // erreurs du formulaire (affichées dans la modale)
$erreurSuppression = null; // erreur de suppression (affichée en haut de page)
$ancien = [
    'action' => 'ajouter', 'idprestation' => '', 'idcompagnie' => '', 'nouvelle_compagnie' => '',
    'numero' => '', 'classe' => '', 'idville_depart' => 0, 'idville_arrivee' => 0,
    'date_depart' => '', 'heure_depart' => '', 'date_arrivee' => '', 'heure_arrivee' => '',
    'place' => '', 'statut' => 'Disponible', 'prix' => '', 'iddestination' => '',
];

$messages = [
    'ajout' => 'Vol ajouté avec succès.',
    'modif' => 'Vol modifié avec succès.',
    'suppr' => 'Vol supprimé.',
];
$messageSucces = $messages[$_GET['msg'] ?? ''] ?? null;

// ===== Aiguillage des actions =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'supprimer') {
            $erreurSuppression = traiterSuppression($pdo);
        } elseif ($action === 'ajouter' || $action === 'modifier') {
            traiterFormulaire($pdo, $action, $erreurs, $ancien);
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $detail = MODE_DEBUG ? ' [' . $e->getMessage() . ']' : '';
        if ($action === 'supprimer') {
            $erreurSuppression = 'Erreur lors de la suppression. Réessayez.' . $detail;
        } else {
            $erreurs[] = "Erreur lors de l'enregistrement. Réessayez." . $detail;
        }
    }
}

// ===== Traitements =====
function rediriger(string $msg): void
{
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '?msg=' . $msg);
    exit;
}

function traiterSuppression(PDO $pdo): ?string
{
    $id = trim($_POST['idprestation'] ?? '');
    $vol = trouverVol($pdo, $id);

    if (!$vol) {
        return 'Vol introuvable.';
    }

    try {
        supprimerVol($pdo, $id);
    } catch (PDOException $e) {
        // 1451 = le vol est référencé ailleurs (une réservation, par exemple)
        if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
            return "Impossible de supprimer le vol {$vol['numero']} : il est utilisé par une réservation. "
                 . "Passez-le plutôt en « Annulé ».";
        }
        throw $e;
    }

    rediriger('suppr');
    return null;
}

function traiterFormulaire(PDO $pdo, string $action, array &$erreurs, array &$ancien): void
{
    $ancien = [
        'action'             => $action,
        'idprestation'       => trim($_POST['idprestation'] ?? ''),
        'idcompagnie'        => trim($_POST['idcompagnie'] ?? ''),
        'nouvelle_compagnie' => trim($_POST['nouvelle_compagnie'] ?? ''),
        'numero'             => mb_strtoupper(trim($_POST['numero'] ?? '')),
        'classe'             => trim($_POST['classe'] ?? ''),
        'idville_depart'     => (int) ($_POST['idville_depart'] ?? 0),
        'idville_arrivee'    => (int) ($_POST['idville_arrivee'] ?? 0),
        'date_depart'        => trim($_POST['date_depart'] ?? ''),
        'heure_depart'       => trim($_POST['heure_depart'] ?? ''),
        'date_arrivee'       => trim($_POST['date_arrivee'] ?? ''),
        'heure_arrivee'      => trim($_POST['heure_arrivee'] ?? ''),
        'place'              => trim($_POST['place'] ?? ''),
        'statut'             => $_POST['statut'] ?? 'Disponible',
        'prix'               => trim($_POST['prix'] ?? ''),
        'iddestination'      => trim($_POST['iddestination'] ?? ''),
    ];
    $a = $ancien;

    if ($action === 'modifier' && !trouverVol($pdo, $a['idprestation'])) {
        $erreurs[] = 'Vol introuvable.';
        return;
    }

    // Compagnie : une compagnie existante, ou une nouvelle à créer
    $nouvelleCompagnie = $a['idcompagnie'] === 'nouvelle';
    if ($nouvelleCompagnie) {
        if ($a['nouvelle_compagnie'] === '' || mb_strlen($a['nouvelle_compagnie']) > 100) {
            $erreurs[] = 'Saisissez le nom de la nouvelle compagnie (100 caractères maximum).';
        }
    } elseif (!ctype_digit($a['idcompagnie']) || !compagnieExiste($pdo, (int) $a['idcompagnie'])) {
        $erreurs[] = 'Choisissez une compagnie.';
    }

    if ($a['numero'] === '' || mb_strlen($a['numero']) > 20) {
        $erreurs[] = 'Le numéro de vol est obligatoire (20 caractères maximum).';
    }
    if ($a['classe'] === '' || mb_strlen($a['classe']) > 30) {
        $erreurs[] = 'La classe est obligatoire (30 caractères maximum).';
    }
    if (!ctype_digit($a['place'])) {
        $erreurs[] = 'Le nombre de places doit être un entier positif ou nul.';
    }
    if (!in_array($a['statut'], ['Disponible', 'Annulé'], true)) {
        $erreurs[] = 'Statut invalide.';
    }
    if (!is_numeric($a['prix']) || $a['prix'] < 0) {
        $erreurs[] = 'Le prix doit être un nombre positif.';
    }
    if ($a['iddestination'] === '' || !destinationExiste($pdo, $a['iddestination'])) {
        $erreurs[] = 'Choisissez la destination associée au vol.';
    }

    if ($a['idville_depart'] <= 0 || !villeExiste($pdo, $a['idville_depart'])) {
        $erreurs[] = 'Choisissez une ville de départ valide.';
    }
    if ($a['idville_arrivee'] <= 0 || !villeExiste($pdo, $a['idville_arrivee'])) {
        $erreurs[] = "Choisissez une ville d'arrivée valide.";
    }
    if ($a['idville_depart'] > 0 && $a['idville_depart'] === $a['idville_arrivee']) {
        $erreurs[] = "Le départ et l'arrivée doivent être différents.";
    }

    $datesOk = dateValide($a['date_depart']) && dateValide($a['date_arrivee']);
    $heuresOk = heureValide($a['heure_depart']) && heureValide($a['heure_arrivee']);
    if (!$datesOk || !$heuresOk) {
        $erreurs[] = "Les dates et heures de départ et d'arrivée sont obligatoires.";
    } elseif (new DateTime($a['date_arrivee'] . ' ' . $a['heure_arrivee'])
            <= new DateTime($a['date_depart'] . ' ' . $a['heure_depart'])) {
        $erreurs[] = "L'arrivée doit être postérieure au départ.";
    }

    if ($erreurs) {
        return;
    }

    $donnees = [
        'idcompagnie'        => $nouvelleCompagnie ? 0 : (int) $a['idcompagnie'],
        'nouvelle_compagnie' => $nouvelleCompagnie ? $a['nouvelle_compagnie'] : '',
        'numero'             => $a['numero'],
        'classe'             => $a['classe'],
        'place'              => (int) $a['place'],
        'statut'             => $a['statut'],
        'prix'               => (float) $a['prix'],
        'iddestination'      => $a['iddestination'],
        'date_depart'        => $a['date_depart'],
        'heure_depart'       => $a['heure_depart'],
        'date_arrivee'       => $a['date_arrivee'],
        'heure_arrivee'      => $a['heure_arrivee'],
        'idville_depart'     => $a['idville_depart'],
        'idville_arrivee'    => $a['idville_arrivee'],
    ];

    if ($action === 'ajouter') {
        ajouterVol($pdo, $donnees);
        rediriger('ajout');
    }
    modifierVol($pdo, $a['idprestation'], $donnees);
    rediriger('modif');
}

// ===== Fonctions utilitaires =====
function echapper(string $valeur): string
{
    return htmlspecialchars($valeur, ENT_QUOTES, 'UTF-8');
}

function dateValide(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function heureValide(string $heure): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $heure);
}

function dateCourte(string $date): string
{
    $ts = strtotime($date);
    if (!$ts) {
        return '';
    }
    $mois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin',
             'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    return date('j', $ts) . ' ' . $mois[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

// ===== Affichage =====
function rendervolsCards(array $vols): void
{
    foreach ($vols as $vol) {
        $id           = echapper((string) ($vol['idprestation'] ?? ''));
        $numero       = echapper((string) ($vol['numero'] ?? ''));
        $compagnie    = echapper((string) ($vol['compagnie'] ?? ''));
        $classe       = echapper((string) ($vol['classe'] ?? ''));
        $depart       = echapper((string) ($vol['depart'] ?? ''));
        $arrivee      = echapper((string) ($vol['arrivee'] ?? ''));
        $place        = (int) ($vol['place'] ?? 0);
        $statutBrut   = (string) ($vol['statut'] ?? '');

        $dateDepart   = (string) ($vol['date_depart'] ?? '');
        $dateArrivee  = (string) ($vol['date_arrivee'] ?? '');
        $heureDepart  = substr((string) ($vol['heure_depart'] ?? ''), 0, 5);
        $heureArrivee = substr((string) ($vol['heure_arrivee'] ?? ''), 0, 5);

        $actif        = mb_strtolower(trim($statutBrut), 'UTF-8') === 'disponible';
        $dataStatut   = $actif ? 'active' : 'cancelled';
        $classeStatut = $actif ? 'status--confirmed' : 'status--cancelled';

        $recherche = echapper(mb_strtolower(
            preg_replace('/\s+/', '', (string) ($vol['numero'] ?? '')) . ' ' .
            ($vol['numero'] ?? '') . ' ' . ($vol['depart'] ?? '') . ' ' .
            ($vol['arrivee'] ?? '') . ' ' . ($vol['compagnie'] ?? ''),
            'UTF-8'
        ));

        // Les data-* servent à pré-remplir la modale de modification
        echo '<tr data-search="' . $recherche . '" data-status="' . $dataStatut . '"'
           . ' data-id="' . $id . '" data-compagnie-id="' . (int) ($vol['idcompagnie'] ?? 0) . '"'
           . ' data-numero="' . $numero . '" data-classe="' . $classe . '"'
           . ' data-ville-depart="' . (int) ($vol['idville_depart'] ?? 0) . '"'
           . ' data-ville-arrivee="' . (int) ($vol['idville_arrivee'] ?? 0) . '"'
           . ' data-date-depart="' . echapper($dateDepart) . '" data-heure-depart="' . echapper($heureDepart) . '"'
           . ' data-date-arrivee="' . echapper($dateArrivee) . '" data-heure-arrivee="' . echapper($heureArrivee) . '"'
           . ' data-prix="' . echapper((string) ($vol['prix'] ?? '0')) . '"'
           . ' data-destination="' . echapper((string) ($vol['iddestination'] ?? '')) . '"'
           . ' data-place="' . $place . '" data-statut="' . echapper($statutBrut) . '">';

        echo '<td><strong>' . $numero . '</strong><small>' . $compagnie
           . ($classe !== '' ? ' · ' . $classe : '') . '</small></td>';
        echo '<td>' . $depart . ' → ' . $arrivee . '</td>';
        echo '<td><strong>' . echapper($heureDepart) . '</strong><small>' . dateCourte($dateDepart) . '</small></td>';
        echo '<td><strong>' . echapper($heureArrivee) . '</strong><small>' . dateCourte($dateArrivee) . '</small></td>';
        echo '<td>' . $place . '</td>';
        echo '<td>' . number_format((float) ($vol['prix'] ?? 0), 2, ',', ' ') . ' €</td>';
        echo '<td><span class="status ' . $classeStatut . '">' . echapper($statutBrut) . '</span></td>';

        echo '<td><div class="row-actions">';
        echo '<button type="button" class="row-menu edit-item" aria-label="Modifier le vol ' . $numero . '">';
        echo '<i class="fa-solid fa-pen"></i></button>';
        echo '<form method="post" class="delete-form" data-nom="' . $numero . '">';
        echo '<input type="hidden" name="action" value="supprimer">';
        echo '<input type="hidden" name="idprestation" value="' . $id . '">';
        echo '<button type="submit" class="row-menu" aria-label="Supprimer le vol ' . $numero . '">';
        echo '<i class="fa-solid fa-trash-can"></i></button></form>';
        echo '</div></td>';
        echo '</tr>';
    }
}

// Liste de villes regroupées par pays
function optionsVilles(array $villes, int $selection = 0): void
{
    echo '<option value="">Choisissez une ville</option>';
    $paysCourant = null;
    foreach ($villes as $v) {
        if ($v['nompays'] !== $paysCourant) {
            if ($paysCourant !== null) {
                echo '</optgroup>';
            }
            $paysCourant = $v['nompays'];
            echo '<optgroup label="' . echapper($paysCourant) . '">';
        }
        $id = (int) $v['idville'];
        echo '<option value="' . $id . '"' . ($id === $selection ? ' selected' : '') . '>'
           . echapper($v['nomville']) . '</option>';
    }
    if ($paysCourant !== null) {
        echo '</optgroup>';
    }
}

// Liste des destinations auxquelles un vol peut être rattaché
function optionsDestinations(array $destinations, string $selection = ''): void
{
    echo '<option value="">Choisissez une destination</option>';
    foreach ($destinations as $d) {
        $id = (string) $d['iddestination'];
        echo '<option value="' . echapper($id) . '"' . ($id === $selection ? ' selected' : '') . '>'
           . echapper((string) $d['nomdestination']) . '</option>';
    }
}

// Liste des compagnies, avec l'option pour en créer une nouvelle
function optionsCompagnies(array $compagnies, string $selection = ''): void
{
    echo '<option value="">Choisissez une compagnie</option>';
    foreach ($compagnies as $c) {
        $id = (string) $c['idcompagnie'];
        echo '<option value="' . echapper($id) . '"' . ($id === $selection ? ' selected' : '') . '>'
           . echapper((string) $c['nomcompagnie']) . '</option>';
    }
    echo '<option value="nouvelle"' . ($selection === 'nouvelle' ? ' selected' : '') . '>+ Nouvelle compagnie…</option>';
}