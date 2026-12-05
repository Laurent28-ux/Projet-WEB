<?php
// Gestion des fichiers médias (images et vidéos) pour les pages admin

const DOSSIER_IMAGES = __DIR__ . '/../../public/img/';
const DOSSIER_VIDEOS = __DIR__ . '/../../public/video/';
const URL_IMAGES     = '../../../public/img/';
const URL_VIDEOS     = '../../../public/video/';

const TYPES_IMAGES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
const TYPES_VIDEOS = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];
const TAILLE_MAX_IMAGE = 5 * 1024 * 1024;   // 5 Mo
const TAILLE_MAX_VIDEO = 50 * 1024 * 1024;  // 50 Mo

// Copie les fichiers envoyés sur le disque. Retourne [['chemin' => ..., 'type' => 'image'|'video'], ...]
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
    // jamais les fichiers d'origine du site (h1.jpg, paris.jpg...)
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

// Anciennes lignes : seul le nom du fichier est enregistré
function cheminMedia(string $chemin): string
{
    $chemin = trim($chemin);
    return ($chemin !== '' && strpos($chemin, '/') === false) ? URL_IMAGES . $chemin : $chemin;
}