<?php
require_once __DIR__ . "/../Models/admin-voyages-prets.php";
require_once __DIR__ . "/../Helpers/medias.php";

// Mettre false une fois la page terminée : affiche le vrai message MySQL en cas d'erreur
const MODE_DEBUG = true;

$erreurs = [];             // erreurs du formulaire (affichées dans la modale)
$erreurSuppression = null; // erreur de suppression (affichée en haut de page)
$ancien = [
    'action' => 'ajouter', 'idprestation' => '', 'titre' => '', 'iddestination' => '', 'prix' => '',
    'date_depart' => '', 'date_retour' => '', 'nombre_voyageurs' => '', 'statut' => 'publie',
    'description' => '', 'programme' => '',
];

$messages = [
    'ajout' => 'Voyage ajouté avec succès.',
    'modif' => 'Voyage modifié avec succès.',
    'suppr' => 'Voyage supprimé.',
];
$messageSucces = $messages[$_GET['msg'] ?? ''] ?? null;

// ===== Aiguillage des actions =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    // Envoi trop gros : PHP vide $_POST et $_FILES sans prévenir
    $erreurs[] = 'Les fichiers envoyés dépassent la limite du serveur (post_max_size = '
               . ini_get('post_max_size') . '). Envoyez moins de fichiers ou des fichiers plus légers.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
    $voyage = trouverVoyage($pdo, $id);

    if (!$voyage) {
        return 'Voyage introuvable.';
    }

    try {
        $fichiers = supprimerVoyage($pdo, $id);
    } catch (PDOException $e) {
        // 1451 = référencé ailleurs (une réservation, une promotion...)
        if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
            return "Impossible de supprimer ce voyage : il est utilisé ailleurs (réservation, promotion...). "
                 . "Passez-le plutôt en brouillon.";
        }
        throw $e;
    }

    foreach ($fichiers as $chemin) {
        supprimerFichierMedia($chemin);
    }
    rediriger('suppr');
    return null;
}

function traiterFormulaire(PDO $pdo, string $action, array &$erreurs, array &$ancien): void
{
    $ancien = [
        'action'           => $action,
        'idprestation'     => trim($_POST['idprestation'] ?? ''),
        'titre'            => trim($_POST['titre'] ?? ''),
        'iddestination'    => trim($_POST['iddestination'] ?? ''),
        'prix'             => trim($_POST['prix'] ?? ''),
        'date_depart'      => trim($_POST['date_depart'] ?? ''),
        'date_retour'      => trim($_POST['date_retour'] ?? ''),
        'nombre_voyageurs' => trim($_POST['nombre_voyageurs'] ?? ''),
        'statut'           => $_POST['statut'] ?? 'publie',
        'description'      => trim($_POST['description'] ?? ''),
        'programme'        => trim($_POST['programme'] ?? ''),
    ];
    $a = $ancien;

    if ($action === 'modifier' && !trouverVoyage($pdo, $a['idprestation'])) {
        $erreurs[] = 'Voyage introuvable.';
        return;
    }

    if ($a['titre'] === '' || mb_strlen($a['titre']) > 100) {
        $erreurs[] = 'Le titre est obligatoire (100 caractères maximum).';
    }
    if ($a['iddestination'] === '' || !destinationExiste($pdo, $a['iddestination'])) {
        $erreurs[] = 'Choisissez la destination du voyage.';
    }
    if (!is_numeric($a['prix']) || $a['prix'] < 0) {
        $erreurs[] = 'Le prix doit être un nombre positif.';
    }
    if (!ctype_digit($a['nombre_voyageurs']) || (int) $a['nombre_voyageurs'] < 1) {
        $erreurs[] = 'Le nombre de voyageurs doit être un entier supérieur ou égal à 1.';
    }
    if (!in_array($a['statut'], ['publie', 'brouillon'], true)) {
        $erreurs[] = 'Statut invalide.';
    }
    if (mb_strlen($a['description']) > 1000) {
        $erreurs[] = 'La description est limitée à 1000 caractères.';
    }
    if (mb_strlen($a['programme']) > 5000) {
        $erreurs[] = 'Le programme est limité à 5000 caractères.';
    }

    if (!dateValide($a['date_depart']) || !dateValide($a['date_retour'])) {
        $erreurs[] = 'Les dates de départ et de retour sont obligatoires.';
    } elseif ($a['date_retour'] < $a['date_depart']) {
        $erreurs[] = 'La date de retour doit être égale ou postérieure à la date de départ.';
    }
    if ($erreurs) {
        return;
    }

    // Fichiers envoyés (copiés sur le disque, puis enregistrés en base)
    $nouveaux = enregistrerMedias($_FILES['medias'] ?? null, $erreurs);
    if ($erreurs) {
        return;
    }

    $donnees = [
        'titre'            => $a['titre'],
        'iddestination'    => $a['iddestination'],
        'prix'             => (float) $a['prix'],
        'date_depart'      => $a['date_depart'],
        'date_retour'      => $a['date_retour'],
        'nombre_voyageurs' => (int) $a['nombre_voyageurs'],
        'statut'           => $a['statut'],
        'description'      => $a['description'],
        'programme'        => $a['programme'],
    ];
    $principale = trim($_POST['principale'] ?? '');

    try {
        if ($action === 'ajouter') {
            $index = preg_match('/^nouveau:(\d+)$/', $principale, $m) ? (int) $m[1] : 0;
            ajouterVoyage($pdo, $donnees, $nouveaux, $index);
            rediriger('ajout');
        }

        $idsSupprimes = array_map('intval', (array) ($_POST['supprimer'] ?? []));
        $fichiersSupprimes = modifierVoyage(
            $pdo, $a['idprestation'], $donnees, $nouveaux, $idsSupprimes, $principale
        );
        foreach ($fichiersSupprimes as $chemin) {
            supprimerFichierMedia($chemin);
        }
        rediriger('modif');
    } catch (DomainException $e) {
        supprimerFichiers($nouveaux);
        $erreurs[] = $e->getMessage();
    } catch (PDOException $e) {
        supprimerFichiers($nouveaux);
        throw $e;
    }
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
function renderVoyageCards(array $voyages, array $mediasParPrestation = []): void
{
    foreach ($voyages as $v) {
        $id          = echapper((string) ($v['idprestation'] ?? ''));
        $titre       = echapper((string) ($v['titre'] ?? ''));
        $pays        = echapper((string) ($v['nompays'] ?? ''));
        $ville       = echapper((string) ($v['nomville'] ?? ''));
        $description = echapper((string) ($v['description'] ?? ''));
        $programme   = echapper((string) ($v['programme'] ?? ''));
        $iddest      = echapper((string) ($v['iddestination'] ?? ''));
        $prix        = (float) ($v['prix'] ?? 0);
        $prixBrut    = echapper((string) ($v['prix'] ?? '0'));
        $voyageurs   = (int) ($v['nombre_voyageurs'] ?? 0);
        $duree       = (int) ($v['duree'] ?? 0);
        $dateDepart  = (string) ($v['date_depart'] ?? '');
        $dateRetour  = (string) ($v['date_retour'] ?? '');

        // Médias du voyage
        $medias   = $mediasParPrestation[$v['idprestation'] ?? ''] ?? [];
        $nbImages = count(array_filter($medias, fn($m) => $m['type'] === 'image'));
        $nbVideos = count($medias) - $nbImages;
        $liste    = array_map(fn($m) => [
            'id'         => (int) $m['idmedia'],
            'chemin'     => cheminMedia((string) $m['chemin']),
            'type'       => $m['type'],
            'principale' => (bool) $m['estprincipale'],
        ], $medias);
        $json = echapper(json_encode($liste, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        // Image de la carte : l'image principale
        $image = '';
        foreach ($medias as $m) {
            if ($m['estprincipale'] && $m['type'] === 'image') {
                $image = echapper(cheminMedia((string) $m['chemin']));
                break;
            }
        }

        $publie      = (int) ($v['disponibilite'] ?? 0) === 1;
        $statut      = $publie ? 'publie' : 'brouillon';
        $dataStatus  = $publie ? 'active' : 'draft';
        $statusLabel = $publie ? 'Publié' : 'Brouillon';
        $statusClass = $publie ? 'confirmed' : 'pending';

        $libelleDuree = $duree . ' jour' . ($duree > 1 ? 's' : '');
        $search = echapper(mb_strtolower(trim(
            ($v['titre'] ?? '') . ' ' . ($v['nompays'] ?? '') . ' ' . ($v['nomville'] ?? '') . ' ' .
            ($v['nomdestination'] ?? '') . ' ' . $libelleDuree
        ), 'UTF-8'));

        $resume = $nbImages . ' photo' . ($nbImages > 1 ? 's' : '');
        if ($nbVideos > 0) {
            $resume .= ' · ' . $nbVideos . ' vidéo' . ($nbVideos > 1 ? 's' : '');
        }
        $prixAffiche = number_format($prix, $prix == floor($prix) ? 0 : 2, ',', ' ');

        // Les data-* servent à pré-remplir la modale de modification
        echo '<article class="package-card" data-search="' . $search . '" data-status="' . $dataStatus . '"'
           . ' data-id="' . $id . '" data-titre="' . $titre . '" data-destination="' . $iddest . '"'
           . ' data-prix="' . $prixBrut . '" data-depart="' . echapper($dateDepart) . '"'
           . ' data-retour="' . echapper($dateRetour) . '" data-voyageurs="' . $voyageurs . '"'
           . ' data-statut="' . $statut . '" data-description="' . $description . '"'
           . ' data-programme="' . $programme . '" data-medias="' . $json . '">';
        echo '<div class="package-card__image">';
        if ($image !== '') {
            echo '<img src="' . $image . '" alt="' . $titre . '">';
        }
        echo '<span class="status status--' . $statusClass . '">' . $statusLabel . '</span></div>';
        echo '<div class="package-card__body">';
        echo '<p class="eyebrow">' . mb_strtoupper($pays) . ' · ' . mb_strtoupper($libelleDuree) . '</p>';
        echo '<h2>' . $titre . '</h2>';
        echo '<p>' . $ville . ' · ' . dateCourte($dateDepart) . ' → ' . dateCourte($dateRetour) . '</p>';
        echo '<div class="package-meta"><strong>' . $prixAffiche . ' € <small>/ pers.</small></strong>';
        echo '<span><i class="fa-solid fa-users"></i> ' . $voyageurs . '</span></div>';
        echo '<p class="package-card__media"><i class="fa-regular fa-images"></i> ' . $resume . '</p>';
        echo '<div class="card-actions">';
        echo '<button type="button" class="button button--outline button--small edit-item">Modifier</button>';
        echo '<form method="post" class="delete-form" data-nom="' . $titre . '">';
        echo '<input type="hidden" name="action" value="supprimer">';
        echo '<input type="hidden" name="idprestation" value="' . $id . '">';
        echo '<button type="submit" class="row-menu" aria-label="Supprimer ' . $titre . '">';
        echo '<i class="fa-solid fa-trash-can"></i></button></form>';
        echo '</div></div></article>';
    }
}

function optionsDestinations(array $destinations, string $selection = ''): void
{
    echo '<option value="">Choisissez une destination</option>';
    foreach ($destinations as $d) {
        $id = (string) $d['iddestination'];
        echo '<option value="' . echapper($id) . '"' . ($id === $selection ? ' selected' : '') . '>'
           . echapper((string) $d['nomdestination']) . '</option>';
    }
}