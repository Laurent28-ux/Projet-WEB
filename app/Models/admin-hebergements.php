<?php
require_once __DIR__ . "/connexion.php";

// vue_hebergement + les infos nécessaires à la modification (ville, destination, description)
$hebergements = $pdo->query("
    SELECT vh.*, h.idville, p.iddestination, p.description
    FROM vue_hebergement vh
    JOIN HEBERGEMENT h ON h.idprestation = vh.idprestation
    LEFT JOIN PRESTATION p ON p.idprestation = vh.idprestation
    ORDER BY vh.pays, vh.ville, vh.nom_etablissement
")->fetchAll(PDO::FETCH_ASSOC);

$villes = $pdo->query("
    SELECT * FROM vue_villes ORDER BY nompays, nomville
")->fetchAll(PDO::FETCH_ASSOC);

$destinations = $pdo->query("
    SELECT iddestination, nomdestination FROM DESTINATION ORDER BY nomdestination
")->fetchAll(PDO::FETCH_ASSOC);

// Médias regroupés par prestation, l'image principale en premier
$mediasParPrestation = [];
$lignesMedias = $pdo->query("
    SELECT idmedia, idprestation, chemin, type, estprincipale
    FROM MEDIA_PRESTATION
    ORDER BY idprestation, estprincipale DESC, ordre, idmedia
")->fetchAll(PDO::FETCH_ASSOC);
foreach ($lignesMedias as $ligne) {
    $mediasParPrestation[$ligne['idprestation']][] = $ligne;
}

function villeExiste(PDO $pdo, int $idville): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM VILLE WHERE idville = ?");
    $stmt->execute([$idville]);
    return (bool) $stmt->fetchColumn();
}

function destinationExiste(PDO $pdo, string $id): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM DESTINATION WHERE iddestination = ?");
    $stmt->execute([$id]);
    return (bool) $stmt->fetchColumn();
}

function trouverHebergement(PDO $pdo, string $id): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM HEBERGEMENT WHERE idprestation = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

// Même valeur de typeprestation que les hébergements déjà existants
function typePrestationHebergement(PDO $pdo): string
{
    $type = $pdo->query("
        SELECT p.typeprestation FROM PRESTATION p
        JOIN HEBERGEMENT h ON h.idprestation = p.idprestation
        LIMIT 1
    ")->fetchColumn();
    return $type ?: 'Hébergement';
}

// Prochain identifiant : P009 -> P010 (partagé avec toutes les prestations)
function prochainIdPrestation(PDO $pdo): string
{
    $max = $pdo->query("
        SELECT MAX(CAST(SUBSTRING(idprestation, 2) AS UNSIGNED)) FROM PRESTATION FOR UPDATE
    ")->fetchColumn();
    return 'P' . str_pad((string) ((int) $max + 1), 3, '0', STR_PAD_LEFT);
}

/**
 * $nouveaux : liste de ['chemin' => ..., 'type' => 'image'|'video']
 * $indexPrincipal : position, dans $nouveaux, de l'image principale
 */
function ajouterHebergement(PDO $pdo, array $d, array $nouveaux, int $indexPrincipal): string
{
    // L'image principale doit être une image : sinon on prend la première image
    if (!isset($nouveaux[$indexPrincipal]) || $nouveaux[$indexPrincipal]['type'] !== 'image') {
        $indexPrincipal = null;
        foreach ($nouveaux as $i => $n) {
            if ($n['type'] === 'image') {
                $indexPrincipal = $i;
                break;
            }
        }
        if ($indexPrincipal === null) {
            throw new DomainException('Ajoutez au moins une image : une vidéo seule ne suffit pas.');
        }
    }

    $pdo->beginTransaction();
    try {
        $id = prochainIdPrestation($pdo);

        // 1. La prestation (table parente)
        $stmt = $pdo->prepare("
            INSERT INTO PRESTATION
                (idprestation, nom, description, prix, disponibilite, typeprestation, iddestination)
            VALUES
                (:id, :nom, :description, :prix, :dispo, :type, :iddestination)
        ");
        $stmt->execute([
            ':id'            => $id,
            ':nom'           => $d['nom'],
            ':description'   => $d['description'] !== '' ? $d['description'] : null,
            ':prix'          => $d['prix'],
            ':dispo'         => $d['statut'] === 'Disponible' ? 1 : 0,
            ':type'          => typePrestationHebergement($pdo),
            ':iddestination' => $d['iddestination'],
        ]);

        // 2. L'hébergement
        $stmt = $pdo->prepare("
            INSERT INTO HEBERGEMENT
                (idprestation, nom_etablissement, etoiles, statut, prix, idville, image)
            VALUES
                (:id, :nom, :etoiles, :statut, :prix, :idville, :image)
        ");
        $stmt->execute([
            ':id'      => $id,
            ':nom'     => $d['nom'],
            ':etoiles' => $d['etoiles'],
            ':statut'  => $d['statut'],
            ':prix'    => $d['prix'],
            ':idville' => $d['idville'],
            ':image'   => $nouveaux[$indexPrincipal]['chemin'], // copie de l'image principale
        ]);

        // 3. Les médias
        $ins = $pdo->prepare("
            INSERT INTO MEDIA_PRESTATION (idprestation, chemin, type, estprincipale, ordre)
            VALUES (?, ?, ?, ?, ?)
        ");
        foreach ($nouveaux as $i => $n) {
            $ins->execute([$id, $n['chemin'], $n['type'], $i === $indexPrincipal ? 1 : 0, $i]);
        }

        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Applique les changements de médias : suppressions, ajouts, nouvelle image principale.
 * $principale : "existant:ID" (un média déjà en base) ou "nouveau:INDEX" (un fichier qui vient d'être envoyé)
 * Retourne [fichiers supprimés (à effacer du disque), chemin de l'image principale]
 * À appeler à l'intérieur d'une transaction.
 */
function synchroniserMedias(PDO $pdo, string $id, array $nouveaux, array $idsSupprimes, string $principale): array
{
    $stmt = $pdo->prepare("SELECT * FROM MEDIA_PRESTATION WHERE idprestation = ? FOR UPDATE");
    $stmt->execute([$id]);
    $medias = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $m) {
        $medias[(int) $m['idmedia']] = $m;
    }

    // Suppressions (uniquement des médias de cette prestation)
    $fichiersSupprimes = [];
    $del = $pdo->prepare("DELETE FROM MEDIA_PRESTATION WHERE idmedia = ? AND idprestation = ?");
    foreach (array_intersect(array_map('intval', $idsSupprimes), array_keys($medias)) as $idm) {
        $del->execute([$idm, $id]);
        $fichiersSupprimes[] = $medias[$idm]['chemin'];
        unset($medias[$idm]);
    }

    // Ajouts
    $ordre = $medias ? max(array_column($medias, 'ordre')) + 1 : 0;
    $ins = $pdo->prepare("
        INSERT INTO MEDIA_PRESTATION (idprestation, chemin, type, estprincipale, ordre)
        VALUES (?, ?, ?, 0, ?)
    ");
    $idsNouveaux = [];
    foreach ($nouveaux as $i => $n) {
        $ins->execute([$id, $n['chemin'], $n['type'], $ordre]);
        $idm = (int) $pdo->lastInsertId();
        $idsNouveaux[$i] = $idm;
        $medias[$idm] = ['idmedia' => $idm, 'chemin' => $n['chemin'], 'type' => $n['type'],
                         'estprincipale' => 0, 'ordre' => $ordre];
        $ordre++;
    }

    // Image principale demandée
    $idPrincipal = null;
    if (preg_match('/^existant:(\d+)$/', $principale, $m)) {
        $idPrincipal = (int) $m[1];
    } elseif (preg_match('/^nouveau:(\d+)$/', $principale, $m)) {
        $idPrincipal = $idsNouveaux[(int) $m[1]] ?? null;
    }

    // Demande absente ou invalide : on garde l'ancienne principale, sinon la première image
    if ($idPrincipal === null || !isset($medias[$idPrincipal]) || $medias[$idPrincipal]['type'] !== 'image') {
        $idPrincipal = null;
        foreach ($medias as $idm => $med) {
            if ($med['estprincipale'] && $med['type'] === 'image') {
                $idPrincipal = $idm;
                break;
            }
        }
        if ($idPrincipal === null) {
            foreach ($medias as $idm => $med) {
                if ($med['type'] === 'image') {
                    $idPrincipal = $idm;
                    break;
                }
            }
        }
    }
    if ($idPrincipal === null) {
        throw new DomainException('Un hébergement doit avoir au moins une image.');
    }

    $pdo->prepare("UPDATE MEDIA_PRESTATION SET estprincipale = (idmedia = ?) WHERE idprestation = ?")
        ->execute([$idPrincipal, $id]);

    return [$fichiersSupprimes, $medias[$idPrincipal]['chemin']];
}

// Retourne les chemins des fichiers supprimés, à effacer du disque une fois la transaction validée
function modifierHebergement(
    PDO $pdo, string $id, array $d, array $nouveaux, array $idsSupprimes, string $principale
): array {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
            UPDATE PRESTATION SET
                nom           = :nom,
                description   = :description,
                prix          = :prix,
                disponibilite = :dispo,
                iddestination = :iddestination
            WHERE idprestation = :id
        ");
        $stmt->execute([
            ':id'            => $id,
            ':nom'           => $d['nom'],
            ':description'   => $d['description'] !== '' ? $d['description'] : null,
            ':prix'          => $d['prix'],
            ':dispo'         => $d['statut'] === 'Disponible' ? 1 : 0,
            ':iddestination' => $d['iddestination'],
        ]);

        [$fichiersSupprimes, $cheminPrincipal] = synchroniserMedias(
            $pdo, $id, $nouveaux, $idsSupprimes, $principale
        );

        $stmt = $pdo->prepare("
            UPDATE HEBERGEMENT SET
                nom_etablissement = :nom,
                etoiles           = :etoiles,
                statut            = :statut,
                prix              = :prix,
                idville           = :idville,
                image             = :image
            WHERE idprestation = :id
        ");
        $stmt->execute([
            ':id'      => $id,
            ':nom'     => $d['nom'],
            ':etoiles' => $d['etoiles'],
            ':statut'  => $d['statut'],
            ':prix'    => $d['prix'],
            ':idville' => $d['idville'],
            ':image'   => $cheminPrincipal,
        ]);

        $pdo->commit();
        return $fichiersSupprimes;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// On supprime l'hébergement, puis sa prestation (ses médias partent avec : ON DELETE CASCADE).
// Si une réservation, une promotion... l'utilise, MySQL refuse (erreur 1451) et tout est annulé.
// Retourne les chemins des fichiers à effacer du disque.
function supprimerHebergement(PDO $pdo, string $id): array
{
    $stmt = $pdo->prepare("SELECT chemin FROM MEDIA_PRESTATION WHERE idprestation = ?");
    $stmt->execute([$id]);
    $fichiers = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM HEBERGEMENT WHERE idprestation = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM PRESTATION WHERE idprestation = ?")->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $fichiers;
}