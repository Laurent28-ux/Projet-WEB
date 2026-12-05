<?php
require_once __DIR__ . "/../Models/admin-destinations.php";

const DOSSIER_IMAGES = __DIR__ . '/../../public/img/';
const DOSSIER_VIDEOS = __DIR__ . '/../../public/video/';
const URL_IMAGES     = '../../../public/img/';
const URL_VIDEOS     = '../../../public/video/';

const TYPES_IMAGES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
const TYPES_VIDEOS = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];
const TAILLE_MAX_IMAGE = 5 * 1024 * 1024;   // 5 Mo
const TAILLE_MAX_VIDEO = 50 * 1024 * 1024;  // 50 Mo

$erreurs = [];             // erreurs du formulaire (affichées dans la modale)
$erreurSuppression = null; // erreur de suppression (affichée en haut de page)
$ancien = [
    'action' => 'ajouter', 'iddestination' => '', 'nom' => '', 'prix' => '',
    'description' => '', 'categorie' => '', 'statut' => 'active',
    'pays' => '', 'idville' => '',
];

$messages = [
    'ajout' => 'Destination ajoutée avec succès.',
    'modif' => 'Destination modifiée avec succès.',
    'suppr' => 'Destination supprimée.',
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
        if ($action === 'supprimer') {
            $erreurSuppression = 'Erreur lors de la suppression. Réessayez.';
        } else {
            $erreurs[] = "Erreur lors de l'enregistrement. Réessayez.";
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
    $id = trim($_POST['iddestination'] ?? '');
    $destination = trouverDestination($pdo, $id);

    if (!$destination) {
        return 'Destination introuvable.';
    }

    $nb = compterReservations($pdo, $id);
    if ($nb > 0) {
        return "Impossible de supprimer « {$destination['nomdestination']} » : elle a $nb réservation(s). "
             . "Passez-la plutôt en brouillon.";
    }

    try {
        $fichiers = supprimerDestination($pdo, $id);
    } catch (PDOException $e) {
        // 1451 = encore référencée ailleurs (des vols rattachés, par exemple)
        if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
            return "Impossible de supprimer « {$destination['nomdestination']} » : des vols ou d'autres "
                 . "prestations lui sont rattachés. Passez-la plutôt en brouillon.";
        }
        throw $e;
    }

    foreach ($fichiers as $chemin) {
        supprimerFichierMedia($chemin);
    }
    supprimerFichierMedia($destination['image'] ?? null);
    rediriger('suppr');
    return null;
}

function traiterFormulaire(PDO $pdo, string $action, array &$erreurs, array &$ancien): void
{
    $ancien = [
        'action'        => $action,
        'iddestination' => trim($_POST['iddestination'] ?? ''),
        'nom'           => trim($_POST['nomdestination'] ?? ''),
        'prix'          => trim($_POST['prix'] ?? ''),
        'description'   => trim($_POST['description'] ?? ''),
        'categorie'     => trim($_POST['categorie'] ?? ''),
        'statut'        => $_POST['statut'] ?? 'active',
        'pays'          => trim($_POST['country'] ?? ''),
        'idville'       => (int) ($_POST['city'] ?? 0),
    ];

    if ($action === 'modifier' && !trouverDestination($pdo, $ancien['iddestination'])) {
        $erreurs[] = 'Destination introuvable.';
        return;
    }

    if ($ancien['nom'] === '' || mb_strlen($ancien['nom']) > 100) {
        $erreurs[] = 'Le nom est obligatoire (100 caractères maximum).';
    }
    if (!is_numeric($ancien['prix']) || $ancien['prix'] < 0) {
        $erreurs[] = 'Le prix doit être un nombre positif.';
    }
    if ($ancien['categorie'] === '' || mb_strlen($ancien['categorie']) > 50) {
        $erreurs[] = 'La catégorie est obligatoire (50 caractères maximum).';
    }
    if (!in_array($ancien['statut'], ['active', 'brouillon'], true)) {
        $erreurs[] = 'Statut invalide.';
    }
    if ($ancien['idville'] <= 0 || !villeExiste($pdo, $ancien['idville'])) {
        $erreurs[] = 'Choisissez un pays et une ville valides.';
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
        'nom'         => $ancien['nom'],
        'description' => $ancien['description'],
        'categorie'   => $ancien['categorie'],
        'prix'        => (float) $ancien['prix'],
        'statut'      => $ancien['statut'],
        'idville'     => $ancien['idville'],
    ];
    $principale = trim($_POST['principale'] ?? '');

    try {
        if ($action === 'ajouter') {
            $index = preg_match('/^nouveau:(\d+)$/', $principale, $m) ? (int) $m[1] : 0;
            ajouterDestination($pdo, $donnees, $nouveaux, $index);
            rediriger('ajout');
        }

        $idsSupprimes = array_map('intval', (array) ($_POST['supprimer'] ?? []));
        $fichiersSupprimes = modifierDestination(
            $pdo, $ancien['iddestination'], $donnees, $nouveaux, $idsSupprimes, $principale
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

// ===== Fichiers =====
function enregistrerMedias(?array $fichiers, array &$erreurs): array
{
    $medias = [];
    if (!$fichiers || !is_array($fichiers['name'])) {
        return $medias;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    foreach ($fichiers['name'] as $i => $nomOriginal) {
        $code = $fichiers['error'][$i];
        if ($code === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
            $erreurs[] = "« $nomOriginal » dépasse la taille autorisée par le serveur "
                       . "(upload_max_filesize = " . ini_get('upload_max_filesize') . ").";
            continue;
        }
        if ($code !== UPLOAD_ERR_OK) {
            $erreurs[] = "Échec de l'envoi de « $nomOriginal ».";
            continue;
        }

        // On vérifie le vrai type du fichier, pas seulement son extension
        $mime = $finfo->file($fichiers['tmp_name'][$i]);
        if (isset(TYPES_IMAGES[$mime])) {
            $type = 'image';
            $extension = TYPES_IMAGES[$mime];
            $tailleMax = TAILLE_MAX_IMAGE;
            $dossier = DOSSIER_IMAGES;
            $url = URL_IMAGES;
            $limite = '5 Mo';
        } elseif (isset(TYPES_VIDEOS[$mime])) {
            $type = 'video';
            $extension = TYPES_VIDEOS[$mime];
            $tailleMax = TAILLE_MAX_VIDEO;
            $dossier = DOSSIER_VIDEOS;
            $url = URL_VIDEOS;
            $limite = '50 Mo';
        } else {
            $erreurs[] = "« $nomOriginal » n'est pas un format autorisé (images JPG, PNG, WEBP, GIF ; vidéos MP4, WEBM).";
            continue;
        }

        if ($fichiers['size'][$i] > $tailleMax) {
            $erreurs[] = "« $nomOriginal » dépasse $limite.";
            continue;
        }

        if (!is_dir($dossier)) {
            mkdir($dossier, 0775, true);
        }
        $nom = bin2hex(random_bytes(8)) . '.' . $extension;
        if (!move_uploaded_file($fichiers['tmp_name'][$i], $dossier . $nom)) {
            $erreurs[] = "Impossible d'enregistrer « $nomOriginal ».";
            continue;
        }

        $medias[] = ['chemin' => $url . $nom, 'type' => $type];
    }

    // Si un seul fichier pose problème, on n'en garde aucun
    if ($erreurs) {
        supprimerFichiers($medias);
        return [];
    }
    return $medias;
}

function supprimerFichierMedia(?string $chemin): void
{
    if (!$chemin) {
        return;
    }
    $nom = basename($chemin);
    // On ne supprime que les fichiers envoyés par l'admin (nom aléatoire),
    // jamais les fichiers d'origine du site (paris.jpg, tokyo.jpg...)
    if (!preg_match('/^[a-f0-9]{16}\.(jpg|png|webp|gif|mp4|webm)$/', $nom)) {
        return;
    }
    $dossier = preg_match('/\.(mp4|webm)$/', $nom) ? DOSSIER_VIDEOS : DOSSIER_IMAGES;
    @unlink($dossier . $nom);
}

function supprimerFichiers(array $medias): void
{
    foreach ($medias as $media) {
        supprimerFichierMedia($media['chemin']);
    }
}

// ===== Affichage =====
function echapper(string $valeur): string
{
    return htmlspecialchars($valeur, ENT_QUOTES, 'UTF-8');
}

// Anciennes lignes : seul le nom du fichier est enregistré
function cheminMedia(string $chemin): string
{
    $chemin = trim($chemin);
    return ($chemin !== '' && strpos($chemin, '/') === false) ? URL_IMAGES . $chemin : $chemin;
}

function renderDestinationCards(array $destinations, array $mediasParDestination = []): void
{
    foreach ($destinations as $destination) {
        $id             = echapper((string) ($destination['iddestination'] ?? ''));
        $nomdestination = echapper($destination['nomdestination'] ?? '');
        $nompays        = echapper($destination['nompays'] ?? '');
        $nomville       = echapper($destination['nomville'] ?? '');
        $categorie      = echapper($destination['categorie'] ?? '');
        $description    = echapper($destination['description'] ?? '');
        $prixBrut       = echapper((string) ($destination['prix'] ?? '0'));
        $prix           = (int) ($destination['prix'] ?? 0);
        $bookings       = (int) ($destination['nbreservations'] ?? 0);
        $idville        = (int) ($destination['idville'] ?? 0);

        // Médias de la destination
        $medias   = $mediasParDestination[$destination['iddestination'] ?? ''] ?? [];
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
                $image = (string) $m['chemin'];
                break;
            }
        }
        if ($image === '') {
            $image = trim($destination['image'] ?? '');
        }
        $image = echapper(cheminMedia($image));

        $estBrouillon = strtolower(trim($destination['statut'] ?? 'active')) === 'brouillon';
        $statut       = $estBrouillon ? 'brouillon' : 'active';
        $dataStatus   = $estBrouillon ? 'draft' : 'active';
        $statusLabel  = $estBrouillon ? 'Brouillon' : 'Active';
        $statusClass  = $estBrouillon ? 'pending' : 'confirmed';

        $search = echapper(mb_strtolower(trim(
            ($destination['nomdestination'] ?? '') . ' ' .
            ($destination['nompays'] ?? '') . ' ' .
            ($destination['nomville'] ?? '') . ' ' .
            ($destination['categorie'] ?? '')
        )));

        $resume = $nbImages . ' photo' . ($nbImages > 1 ? 's' : '');
        if ($nbVideos > 0) {
            $resume .= ' · ' . $nbVideos . ' vidéo' . ($nbVideos > 1 ? 's' : '');
        }

        // Les data-* servent à pré-remplir la modale de modification
        echo '<article class="destination-card" data-search="' . $search . '" data-status="' . $dataStatus . '"'
           . ' data-id="' . $id . '" data-nom="' . $nomdestination . '" data-prix="' . $prixBrut . '"'
           . ' data-categorie="' . $categorie . '" data-description="' . $description . '"'
           . ' data-statut="' . $statut . '" data-pays="' . $nompays . '" data-idville="' . $idville . '"'
           . ' data-medias="' . $json . '">';
        echo '<img src="' . $image . '" alt="' . $nomdestination . '">';
        echo '<div class="destination-card__body"><div class="destination-card__heading"><div>';
        echo '<p class="eyebrow">' . mb_strtoupper($nomville) . ' · ' . mb_strtoupper($nompays) . '</p>';
        echo '<h2>' . $nomdestination . '</h2></div>';
        echo '<span class="status status--' . $statusClass . '">' . $statusLabel . '</span></div>';
        echo '<p>' . $categorie . ' · ' . $bookings . ' réservation' . ($bookings > 1 ? 's' : '') . ' · ' . $prix . ' £</p>';
        echo '<p class="destination-card__media"><i class="fa-regular fa-images"></i> ' . $resume . '</p>';
        echo '<div class="card-actions">';
        echo '<button type="button" class="button button--outline button--small edit-item">Modifier</button>';
        echo '<form method="post" class="delete-form" data-nom="' . $nomdestination . '">';
        echo '<input type="hidden" name="action" value="supprimer">';
        echo '<input type="hidden" name="iddestination" value="' . $id . '">';
        echo '<button type="submit" class="row-menu" aria-label="Supprimer ' . $nomdestination . '">';
        echo '<i class="fa-solid fa-trash-can"></i></button></form>';
        echo '</div></div></article>';
    }
}

function listepays(array $villes): void
{
    $pays = array_unique(array_column($villes, 'nompays'));

    echo '<select name="country" id="destination-country" required>';
    echo '<option value="">Choisissez un pays</option>';
    foreach ($pays as $p) {
        $p = echapper($p);
        echo "<option value=\"$p\">$p</option>";
    }
    echo '</select>';
}

function listevilles(array $villes): void
{
    echo '<select name="city" id="destination-city" required disabled>';
    echo '<option value="">Choisissez une ville</option>';
    foreach ($villes as $v) {
        $id    = (int) $v['idville'];
        $ville = echapper($v['nomville']);
        $pays  = echapper($v['nompays']);
        echo "<option value=\"$id\" data-pays=\"$pays\">$ville</option>";
    }
    echo '</select>';
}