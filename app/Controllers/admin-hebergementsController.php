<?php
require_once __DIR__ . "/../Models/admin-hebergements.php";
require_once __DIR__ . "/../Helpers/medias.php";

// Mettre false une fois la page terminée : affiche le vrai message MySQL en cas d'erreur
const MODE_DEBUG = true;

$erreurs = [];             // erreurs du formulaire (affichées dans la modale)
$erreurSuppression = null; // erreur de suppression (affichée en haut de page)
$ancien = [
    'action' => 'ajouter', 'idprestation' => '', 'nom' => '', 'etoiles' => '', 'prix' => '',
    'statut' => 'Disponible', 'description' => '', 'pays' => '', 'idville' => '', 'iddestination' => '',
];

$messages = [
    'ajout' => 'Hébergement ajouté avec succès.',
    'modif' => 'Hébergement modifié avec succès.',
    'suppr' => 'Hébergement supprimé.',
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
    $hebergement = trouverHebergement($pdo, $id);

    if (!$hebergement) {
        return 'Hébergement introuvable.';
    }

    try {
        $fichiers = supprimerHebergement($pdo, $id);
    } catch (PDOException $e) {
        // 1451 = référencé ailleurs (une réservation, une promotion...)
        if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
            return "Impossible de supprimer « {$hebergement['nom_etablissement']} » : il est utilisé "
                 . "ailleurs (réservation, promotion...). Passez-le plutôt en « Indisponible ».";
        }
        throw $e;
    }

    foreach ($fichiers as $chemin) {
        supprimerFichierMedia($chemin);
    }
    supprimerFichierMedia($hebergement['image'] ?? null);
    rediriger('suppr');
    return null;
}

function traiterFormulaire(PDO $pdo, string $action, array &$erreurs, array &$ancien): void
{
    $ancien = [
        'action'        => $action,
        'idprestation'  => trim($_POST['idprestation'] ?? ''),
        'nom'           => trim($_POST['nom'] ?? ''),
        'etoiles'       => trim($_POST['etoiles'] ?? ''),
        'prix'          => trim($_POST['prix'] ?? ''),
        'statut'        => $_POST['statut'] ?? 'Disponible',
        'description'   => trim($_POST['description'] ?? ''),
        'pays'          => trim($_POST['country'] ?? ''),
        'idville'       => (int) ($_POST['city'] ?? 0),
        'iddestination' => trim($_POST['iddestination'] ?? ''),
    ];
    $a = $ancien;

    if ($action === 'modifier' && !trouverHebergement($pdo, $a['idprestation'])) {
        $erreurs[] = 'Hébergement introuvable.';
        return;
    }

    if ($a['nom'] === '' || mb_strlen($a['nom']) > 100) {
        $erreurs[] = "Le nom de l'établissement est obligatoire (100 caractères maximum).";
    }
    if (!is_numeric($a['etoiles']) || $a['etoiles'] < 0 || $a['etoiles'] > 5) {
        $erreurs[] = 'La note doit être comprise entre 0 et 5.';
    }
    if (!is_numeric($a['prix']) || $a['prix'] < 0) {
        $erreurs[] = 'Le prix doit être un nombre positif.';
    }
    if (!in_array($a['statut'], ['Disponible', 'Indisponible'], true)) {
        $erreurs[] = 'Statut invalide.';
    }
    if ($a['idville'] <= 0 || !villeExiste($pdo, $a['idville'])) {
        $erreurs[] = 'Choisissez un pays et une ville valides.';
    }
    if ($a['iddestination'] === '' || !destinationExiste($pdo, $a['iddestination'])) {
        $erreurs[] = "Choisissez la destination associée à l'hébergement.";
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
        'etoiles'       => (float) $a['etoiles'],
        'prix'          => (float) $a['prix'],
        'statut'        => $a['statut'],
        'description'   => $a['description'],
        'idville'       => $a['idville'],
        'iddestination' => $a['iddestination'],
    ];
    $principale = trim($_POST['principale'] ?? '');

    try {
        if ($action === 'ajouter') {
            $index = preg_match('/^nouveau:(\d+)$/', $principale, $m) ? (int) $m[1] : 0;
            ajouterHebergement($pdo, $donnees, $nouveaux, $index);
            rediriger('ajout');
        }

        $idsSupprimes = array_map('intval', (array) ($_POST['supprimer'] ?? []));
        $fichiersSupprimes = modifierHebergement(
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

// ===== Affichage =====
function echapper(string $valeur): string
{
    return htmlspecialchars($valeur, ENT_QUOTES, 'UTF-8');
}

function renderHebergementCards(array $hebergements, array $mediasParPrestation = []): void
{
    foreach ($hebergements as $h) {
        $id          = echapper((string) ($h['idprestation'] ?? ''));
        $nom         = echapper((string) ($h['nom_etablissement'] ?? ''));
        $pays        = echapper((string) ($h['pays'] ?? ''));
        $ville       = echapper((string) ($h['ville'] ?? ''));
        $description = echapper((string) ($h['description'] ?? ''));
        $prix        = (float) ($h['prix'] ?? 0);
        $prixBrut    = echapper((string) ($h['prix'] ?? '0'));
        $etoiles     = (float) ($h['etoiles'] ?? 0);
        $etoilesBrut = echapper((string) ($h['etoiles'] ?? '0'));
        $idville     = (int) ($h['idville'] ?? 0);
        $iddest      = echapper((string) ($h['iddestination'] ?? ''));

        // Médias de l'hébergement
        $medias   = $mediasParPrestation[$h['idprestation'] ?? ''] ?? [];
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
            $image = trim((string) ($h['image'] ?? ''));
        }
        $image = echapper(cheminMedia($image));

        $disponible  = mb_strtolower(trim((string) ($h['statut'] ?? '')), 'UTF-8') === 'disponible';
        $statut      = $disponible ? 'Disponible' : 'Indisponible';
        $dataStatus  = $disponible ? 'active' : 'inactive';
        $statusClass = $disponible ? 'confirmed' : 'pending';

        $search = echapper(mb_strtolower(trim(
            ($h['nom_etablissement'] ?? '') . ' ' . ($h['pays'] ?? '') . ' ' . ($h['ville'] ?? '')
        ), 'UTF-8'));

        $resume = $nbImages . ' photo' . ($nbImages > 1 ? 's' : '');
        if ($nbVideos > 0) {
            $resume .= ' · ' . $nbVideos . ' vidéo' . ($nbVideos > 1 ? 's' : '');
        }
        $prixAffiche = number_format($prix, $prix == floor($prix) ? 0 : 2, ',', ' ');

        // Les data-* servent à pré-remplir la modale de modification
        echo '<article class="accommodation-card" data-search="' . $search . '" data-status="' . $dataStatus . '"'
           . ' data-id="' . $id . '" data-nom="' . $nom . '" data-etoiles="' . $etoilesBrut . '"'
           . ' data-prix="' . $prixBrut . '" data-statut="' . $statut . '" data-description="' . $description . '"'
           . ' data-pays="' . $pays . '" data-idville="' . $idville . '" data-destination="' . $iddest . '"'
           . ' data-medias="' . $json . '">';
        if ($image !== '') {
            echo '<img src="' . $image . '" alt="' . $nom . '">';
        }
        echo '<div class="accommodation-card__body"><div>';
        echo '<p class="eyebrow">' . $ville . ' · ' . $pays . '</p>';
        echo '<h2>' . $nom . '</h2></div>';
        echo '<div class="accommodation-meta"><span>' . number_format($etoiles, 1, ',', '')
           . ' <i class="fa-solid fa-star"></i></span>';
        echo '<span> À partir de ' . $prixAffiche . ' €</span></div>';
        echo '<p class="accommodation-card__media"><i class="fa-regular fa-images"></i> ' . $resume . '</p>';
        echo '<span class="status status--' . $statusClass . '">' . $statut . '</span>';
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

function listepays(array $villes): void
{
    $pays = array_unique(array_column($villes, 'nompays'));

    echo '<select name="country" id="select-pays" required>';
    echo '<option value="">Choisissez un pays</option>';
    foreach ($pays as $p) {
        $p = echapper((string) $p);
        echo "<option value=\"$p\">$p</option>";
    }
    echo '</select>';
}

function listevilles(array $villes): void
{
    echo '<select name="city" id="select-ville" required disabled>';
    echo '<option value="">Choisissez une ville</option>';
    foreach ($villes as $v) {
        $id    = (int) $v['idville'];
        $ville = echapper((string) ($v['nomville'] ?? ''));
        $pays  = echapper((string) ($v['nompays'] ?? ''));
        echo "<option value=\"$id\" data-pays=\"$pays\">$ville</option>";
    }
    echo '</select>';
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