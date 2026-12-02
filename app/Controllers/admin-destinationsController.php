<?php
require_once __DIR__ . "/../Models/admin-destinations.php";

const DOSSIER_IMAGES = __DIR__ . '/../../public/img/';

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

    supprimerDestination($pdo, $id);
    supprimerImage($destination['image'] ?? null);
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

    $existante = null;
    if ($action === 'modifier') {
        $existante = trouverDestination($pdo, $ancien['iddestination']);
        if (!$existante) {
            $erreurs[] = 'Destination introuvable.';
            return;
        }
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

    // Image : obligatoire à l'ajout, facultative à la modification
    $fichier = $_FILES['chemin_image'] ?? null;
    $imageEnvoyee = $fichier && $fichier['error'] !== UPLOAD_ERR_NO_FILE;
    $nouvelleImage = null;

    if ($action === 'ajouter' || $imageEnvoyee) {
        $nouvelleImage = enregistrerImage($fichier, $erreurs);
        if ($erreurs) {
            return;
        }
    }

    $donnees = [
        'nom'         => $ancien['nom'],
        'description' => $ancien['description'],
        'categorie'   => $ancien['categorie'],
        'prix'        => (float) $ancien['prix'],
        'statut'      => $ancien['statut'],
        'image'       => $nouvelleImage ?? ($existante['image'] ?? null),
        'idville'     => $ancien['idville'],
    ];

    try {
        if ($action === 'ajouter') {
            ajouterDestination($pdo, $donnees);
            rediriger('ajout');
        }
        modifierDestination($pdo, $ancien['iddestination'], $donnees);
    } catch (PDOException $e) {
        supprimerImage($nouvelleImage);
        throw $e;
    }

    // Nouvelle image enregistrée : on supprime l'ancienne
    if ($nouvelleImage) {
        supprimerImage($existante['image'] ?? null);
    }
    rediriger('modif');
}

// ===== Fonctions utilitaires =====
function echapper(string $valeur): string
{
    return htmlspecialchars($valeur, ENT_QUOTES, 'UTF-8');
}

function enregistrerImage(?array $fichier, array &$erreurs): ?string
{
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    if (!$fichier || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
        $erreurs[] = 'Ajoutez une image.';
        return null;
    }
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        $erreurs[] = "Échec de l'envoi de l'image.";
        return null;
    }
    if ($fichier['size'] > 5 * 1024 * 1024) {
        $erreurs[] = "L'image dépasse 5 Mo.";
        return null;
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
    if (!isset($extensions[$mime])) {
        $erreurs[] = "Le fichier n'est pas une image autorisée (JPG, PNG, WEBP ou GIF).";
        return null;
    }

    $nom = bin2hex(random_bytes(8)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($fichier['tmp_name'], DOSSIER_IMAGES . $nom)) {
        $erreurs[] = "Impossible d'enregistrer l'image.";
        return null;
    }

    return '../../../public/img/' . $nom;
}

function supprimerImage(?string $chemin): void
{
    if (!$chemin) {
        return;
    }
    $nom = basename($chemin);
    // On ne supprime que les images envoyées par l'admin (nom aléatoire),
    // jamais les images d'origine du site (paris.jpg, tokyo.jpg...)
    if (preg_match('/^[a-f0-9]{16}\.(jpg|png|webp|gif)$/', $nom)) {
        @unlink(DOSSIER_IMAGES . $nom);
    }
}

// ===== Affichage =====
function renderDestinationCards(array $destinations): void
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

        $image = trim($destination['image'] ?? '');
        if ($image !== '' && strpos($image, '/') === false) {
            $image = '../../../public/img/' . $image;
        }
        $image = echapper($image);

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

        // Les data-* servent à pré-remplir la modale de modification
        echo '<article class="destination-card" data-search="' . $search . '" data-status="' . $dataStatus . '"'
           . ' data-id="' . $id . '" data-nom="' . $nomdestination . '" data-prix="' . $prixBrut . '"'
           . ' data-categorie="' . $categorie . '" data-description="' . $description . '"'
           . ' data-statut="' . $statut . '" data-pays="' . $nompays . '" data-idville="' . $idville . '"'
           . ' data-image="' . $image . '">';
        echo '<img src="' . $image . '" alt="' . $nomdestination . '">';
        echo '<div class="destination-card__body"><div class="destination-card__heading"><div>';
        echo '<p class="eyebrow">' . mb_strtoupper($nomville) . ' · ' . mb_strtoupper($nompays) . '</p>';
        echo '<h2>' . $nomdestination . '</h2></div>';
        echo '<span class="status status--' . $statusClass . '">' . $statusLabel . '</span></div>';
        echo '<p>' . $categorie . ' · ' . $bookings . ' réservation' . ($bookings > 1 ? 's' : '') . ' · ' . $prix . ' £</p>';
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