<?php
require_once __DIR__ . "/../Models/admin-activites.php";
require_once __DIR__ . "/../Helpers/medias.php";

// Mettre false une fois la page terminée : affiche le vrai message MySQL en cas d'erreur
const MODE_DEBUG = true;

$erreurs = [];             // erreurs du formulaire (affichées dans la modale)
$erreurSuppression = null; // erreur de suppression (affichée en haut de page)
$ancien = [
    'action' => 'ajouter', 'idprestation' => '', 'nom' => '', 'lieu' => '', 'categorie' => '',
    'iddestination' => '', 'prix' => '', 'duree' => '', 'creneau' => '', 'statut' => 'publie',
    'description' => '',
];

$messages = [
    'ajout' => 'Activité ajoutée avec succès.',
    'modif' => 'Activité modifiée avec succès.',
    'suppr' => 'Activité supprimée.',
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
    $activite = trouverActivite($pdo, $id);

    if (!$activite) {
        return 'Activité introuvable.';
    }

    try {
        $fichiers = supprimerActivite($pdo, $id);
    } catch (PDOException $e) {
        // 1451 = référencée ailleurs (une réservation, une promotion...)
        if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
            return "Impossible de supprimer cette activité : elle est utilisée ailleurs "
                 . "(réservation, promotion...). Passez-la plutôt en brouillon.";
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
        'action'        => $action,
        'idprestation'  => trim($_POST['idprestation'] ?? ''),
        'nom'           => trim($_POST['nom'] ?? ''),
        'lieu'          => trim($_POST['lieu'] ?? ''),
        'categorie'     => trim($_POST['categorie'] ?? ''),
        'iddestination' => trim($_POST['iddestination'] ?? ''),
        'prix'          => trim($_POST['prix'] ?? ''),
        'duree'         => trim($_POST['duree'] ?? ''),
        'creneau'       => trim($_POST['creneau'] ?? ''),
        'statut'        => $_POST['statut'] ?? 'publie',
        'description'   => trim($_POST['description'] ?? ''),
    ];
    $a = $ancien;

    if ($action === 'modifier' && !trouverActivite($pdo, $a['idprestation'])) {
        $erreurs[] = 'Activité introuvable.';
        return;
    }

    if ($a['nom'] === '' || mb_strlen($a['nom']) > 100) {
        $erreurs[] = "Le nom de l'activité est obligatoire (100 caractères maximum).";
    }
    if ($a['lieu'] === '' || mb_strlen($a['lieu']) > 100) {
        $erreurs[] = 'Le lieu est obligatoire (100 caractères maximum).';
    }
    if ($a['categorie'] === '' || mb_strlen($a['categorie']) > 50) {
        $erreurs[] = 'La catégorie est obligatoire (50 caractères maximum).';
    }
    if ($a['iddestination'] === '' || !destinationExiste($pdo, $a['iddestination'])) {
        $erreurs[] = "Choisissez la destination de l'activité.";
    }
    if (!is_numeric($a['prix']) || $a['prix'] < 0) {
        $erreurs[] = 'Le prix doit être un nombre positif.';
    }
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $a['duree']) || $a['duree'] === '00:00') {
        $erreurs[] = 'La durée doit être comprise entre 00:01 et 23:59 (format hh:mm).';
    }

    $creneau = DateTime::createFromFormat('Y-m-d\TH:i', $a['creneau']);
    if (!$creneau || $creneau->format('Y-m-d\TH:i') !== $a['creneau']) {
        $erreurs[] = 'Le créneau (date et heure) est obligatoire.';
    }

    if (!in_array($a['statut'], ['publie', 'brouillon'], true)) {
        $erreurs[] = 'Statut invalide.';
    }
    if (mb_strlen($a['description']) > 1000) {
        $erreurs[] = 'La description est limitée à 1000 caractères.';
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
        'nom'           => $a['nom'],
        'lieu'          => $a['lieu'],
        'categorie'     => $a['categorie'],
        'iddestination' => $a['iddestination'],
        'prix'          => (float) $a['prix'],
        'duree'         => $a['duree'] . ':00',
        'creneau'       => $creneau->format('Y-m-d H:i:00'),
        'statut'        => $a['statut'],
        'description'   => $a['description'],
    ];
    $principale = trim($_POST['principale'] ?? '');

    try {
        if ($action === 'ajouter') {
            $index = preg_match('/^nouveau:(\d+)$/', $principale, $m) ? (int) $m[1] : 0;
            ajouterActivite($pdo, $donnees, $nouveaux, $index);
            rediriger('ajout');
        }

        $idsSupprimes = array_map('intval', (array) ($_POST['supprimer'] ?? []));
        $fichiersSupprimes = modifierActivite(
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

// "02:30" -> "2 h 30", "00:45" -> "45 min"
function formatDuree(string $duree): string
{
    if (!preg_match('/^(\d{1,2}):(\d{2})/', $duree, $m)) {
        return '';
    }
    $heures = (int) $m[1];
    $minutes = (int) $m[2];
    if ($heures === 0) {
        return $minutes . ' min';
    }
    return $heures . ' h' . ($minutes > 0 ? ' ' . str_pad((string) $minutes, 2, '0', STR_PAD_LEFT) : '');
}

// Icône et couleur affichées quand l'activité n'a pas encore d'image
function iconeCategorie(string $categorie): array
{
    return match (mb_strtolower($categorie, 'UTF-8')) {
        'culture' => ['fa-landmark', 'violet'],
        'nature'  => ['fa-tree', 'green'],
        'sport'   => ['fa-person-running', 'blue'],
        default   => ['fa-star', 'violet'],
    };
}

// ===== Affichage =====
function renderActiviteCards(array $activites, array $mediasParPrestation = []): void
{
    foreach ($activites as $a) {
        $id          = echapper((string) ($a['idprestation'] ?? ''));
        $nom         = echapper((string) ($a['nom'] ?? ''));
        $lieu        = echapper((string) ($a['lieu'] ?? ''));
        $categorie   = echapper((string) ($a['categorie'] ?? ''));
        $categorieMin = echapper(mb_strtolower((string) ($a['categorie'] ?? ''), 'UTF-8'));
        $description = echapper((string) ($a['description'] ?? ''));
        $iddest      = echapper((string) ($a['iddestination'] ?? ''));
        $prix        = (float) ($a['prix'] ?? 0);
        $prixBrut    = echapper((string) ($a['prix'] ?? '0'));
        $duree       = substr((string) ($a['duree'] ?? ''), 0, 5);

        $creneauBrut    = (string) ($a['creneau'] ?? '');
        $tsCreneau      = $creneauBrut !== '' ? strtotime($creneauBrut) : false;
        $creneauInput   = $tsCreneau ? date('Y-m-d\TH:i', $tsCreneau) : '';
        $creneauAffiche = $tsCreneau ? dateCourte($creneauBrut) . ' · ' . date('H:i', $tsCreneau) : 'Créneau à définir';

        // Médias de l'activité
        $medias   = $mediasParPrestation[$a['idprestation'] ?? ''] ?? [];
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
        [$icone, $couleur] = iconeCategorie((string) ($a['categorie'] ?? ''));

        $publie      = (int) ($a['disponibilite'] ?? 0) === 1;
        $statut      = $publie ? 'publie' : 'brouillon';
        $dataStatus  = $publie ? 'active' : 'draft';
        $statusLabel = $publie ? 'Publiée' : 'Brouillon';
        $statusClass = $publie ? 'confirmed' : 'pending';

        $search = echapper(mb_strtolower(trim(
            ($a['nom'] ?? '') . ' ' . ($a['lieu'] ?? '') . ' ' . ($a['categorie'] ?? '') . ' ' .
            ($a['nomdestination'] ?? '')
        ), 'UTF-8'));

        $resume = $nbImages . ' photo' . ($nbImages > 1 ? 's' : '');
        if ($nbVideos > 0) {
            $resume .= ' · ' . $nbVideos . ' vidéo' . ($nbVideos > 1 ? 's' : '');
        }
        $prixAffiche = number_format($prix, $prix == floor($prix) ? 0 : 2, ',', ' ');

        // Les data-* servent à pré-remplir la modale de modification
        echo '<article class="activity-card" data-search="' . $search . '" data-category="' . $categorieMin . '"'
           . ' data-status="' . $dataStatus . '" data-id="' . $id . '" data-nom="' . $nom . '"'
           . ' data-lieu="' . $lieu . '" data-categorie="' . $categorie . '" data-destination="' . $iddest . '"'
           . ' data-prix="' . $prixBrut . '" data-duree="' . echapper($duree) . '"'
           . ' data-creneau="' . echapper($creneauInput) . '" data-statut="' . $statut . '"'
           . ' data-description="' . $description . '" data-medias="' . $json . '">';

        if ($image !== '') {
            echo '<div class="activity-card__icon activity-card__icon--photo">'
               . '<img src="' . $image . '" alt="' . $nom . '"></div>';
        } else {
            echo '<div class="activity-card__icon activity-card__icon--' . $couleur . '">'
               . '<i class="fa-solid ' . $icone . '"></i></div>';
        }

        echo '<div class="activity-card__body">';
        echo '<p class="eyebrow">' . echapper(mb_strtoupper((string) ($a['lieu'] ?? ''), 'UTF-8')) . ' · '
           . echapper(mb_strtoupper((string) ($a['categorie'] ?? ''), 'UTF-8')) . '</p>';
        echo '<h2>' . $nom . '</h2>';
        echo '<p>' . echapper(formatDuree($duree)) . ' · ' . echapper($creneauAffiche) . '</p>';
        echo '<p class="activity-card__media"><i class="fa-regular fa-images"></i> ' . $resume . '</p>';
        echo '<div class="activity-meta"><strong>' . $prixAffiche . ' € <small>/ pers.</small></strong>';
        echo '<span class="status status--' . $statusClass . '">' . $statusLabel . '</span></div>';
        echo '<div class="card-actions">';
        echo '<button type="button" class="button button--outline button--small edit-item">Modifier</button>';
        echo '<form method="post" class="delete-form" data-nom="' . $nom . '">';
        echo '<input type="hidden" name="action" value="supprimer">';
        echo '<input type="hidden" name="idprestation" value="' . $id . '">';
        echo '<button type="submit" class="row-menu" aria-label="Supprimer ' . $nom . '">';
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