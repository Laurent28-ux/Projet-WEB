<?php
require_once __DIR__ . "/connexion.php";

$destinations = $pdo->query("
    SELECT * FROM vue_destinations ORDER BY nompays, nomville
")->fetchAll(PDO::FETCH_ASSOC);

$villes = $pdo->query("
    SELECT * FROM vue_villes ORDER BY nompays, nomville
")->fetchAll(PDO::FETCH_ASSOC);

$categories = $pdo->query("
    SELECT DISTINCT categorie FROM DESTINATION
    WHERE categorie IS NOT NULL AND categorie <> ''
    ORDER BY categorie
")->fetchAll(PDO::FETCH_COLUMN);

// Médias regroupés par destination, l'image principale en premier
$mediasParDestination = [];
$lignesMedias = $pdo->query("
    SELECT idmedia, iddestination, chemin, type, estprincipale
    FROM MEDIA_DESTINATION
    ORDER BY iddestination, estprincipale DESC, ordre, idmedia
")->fetchAll(PDO::FETCH_ASSOC);
foreach ($lignesMedias as $ligne) {
    $mediasParDestination[$ligne['iddestination']][] = $ligne;
}

function villeExiste(PDO $pdo, int $idville): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM VILLE WHERE idville = ?");
    $stmt->execute([$idville]);
    return (bool) $stmt->fetchColumn();
}

function trouverDestination(PDO $pdo, string $id): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM DESTINATION WHERE iddestination = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function compterReservations(PDO $pdo, string $id): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM RESERVATION WHERE iddestination = ?");
    $stmt->execute([$id]);
    return (int) $stmt->fetchColumn();
}

/**
 * $nouveaux : liste de ['chemin' => ..., 'type' => 'image'|'video']
 * $indexPrincipal : position, dans $nouveaux, de l'image principale
 */
function ajouterDestination(PDO $pdo, array $d, array $nouveaux, int $indexPrincipal): string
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
        $max = $pdo->query("
            SELECT MAX(CAST(SUBSTRING(iddestination, 2) AS UNSIGNED))
            FROM DESTINATION FOR UPDATE
        ")->fetchColumn();
        $id = 'D' . str_pad((string) ((int) $max + 1), 3, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare("
            INSERT INTO DESTINATION
                (iddestination, nomdestination, description, categorie, prix, statut, image, idville)
            VALUES
                (:id, :nom, :description, :categorie, :prix, :statut, :image, :idville)
        ");
        $stmt->execute([
            ':id'          => $id,
            ':nom'         => $d['nom'],
            ':description' => $d['description'],
            ':categorie'   => $d['categorie'],
            ':prix'        => $d['prix'],
            ':statut'      => $d['statut'],
            ':image'       => $nouveaux[$indexPrincipal]['chemin'], // copie de l'image principale
            ':idville'     => $d['idville'],
        ]);

        $ins = $pdo->prepare("
            INSERT INTO MEDIA_DESTINATION (iddestination, chemin, type, estprincipale, ordre)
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
 * $principale : "existant:ID" (un média déjà en base) ou "nouveau:INDEX" (un fichier qui vient d'être envoyé)
 * Retourne les chemins des fichiers supprimés, à effacer du disque une fois la transaction validée.
 */
function modifierDestination(
    PDO $pdo, string $id, array $d, array $nouveaux, array $idsSupprimes, string $principale
): array {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
            UPDATE DESTINATION SET
                nomdestination = :nom,
                description    = :description,
                categorie      = :categorie,
                prix           = :prix,
                statut         = :statut,
                idville        = :idville
            WHERE iddestination = :id
        ");
        $stmt->execute([
            ':id'          => $id,
            ':nom'         => $d['nom'],
            ':description' => $d['description'],
            ':categorie'   => $d['categorie'],
            ':prix'        => $d['prix'],
            ':statut'      => $d['statut'],
            ':idville'     => $d['idville'],
        ]);

        // Médias actuels
        $stmt = $pdo->prepare("SELECT * FROM MEDIA_DESTINATION WHERE iddestination = ? FOR UPDATE");
        $stmt->execute([$id]);
        $medias = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $m) {
            $medias[(int) $m['idmedia']] = $m;
        }

        // Suppressions (uniquement des médias de cette destination)
        $fichiersSupprimes = [];
        $del = $pdo->prepare("DELETE FROM MEDIA_DESTINATION WHERE idmedia = ? AND iddestination = ?");
        foreach (array_intersect(array_map('intval', $idsSupprimes), array_keys($medias)) as $idm) {
            $del->execute([$idm, $id]);
            $fichiersSupprimes[] = $medias[$idm]['chemin'];
            unset($medias[$idm]);
        }

        // Ajouts
        $ordre = $medias ? max(array_column($medias, 'ordre')) + 1 : 0;
        $ins = $pdo->prepare("
            INSERT INTO MEDIA_DESTINATION (iddestination, chemin, type, estprincipale, ordre)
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
            throw new DomainException('Une destination doit avoir au moins une image.');
        }

        $pdo->prepare("UPDATE MEDIA_DESTINATION SET estprincipale = (idmedia = ?) WHERE iddestination = ?")
            ->execute([$idPrincipal, $id]);
        $pdo->prepare("UPDATE DESTINATION SET image = ? WHERE iddestination = ?")
            ->execute([$medias[$idPrincipal]['chemin'], $id]);

        $pdo->commit();
        return $fichiersSupprimes;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Les lignes MEDIA_DESTINATION disparaissent avec la destination (ON DELETE CASCADE).
// Retourne les chemins des fichiers à effacer du disque.
function supprimerDestination(PDO $pdo, string $id): array
{
    $stmt = $pdo->prepare("SELECT chemin FROM MEDIA_DESTINATION WHERE iddestination = ?");
    $stmt->execute([$id]);
    $fichiers = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $pdo->prepare("DELETE FROM DESTINATION WHERE iddestination = ?")->execute([$id]);
    return $fichiers;
}