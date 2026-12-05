<?php
require_once __DIR__ . "/connexion.php";
require_once __DIR__ . "/prestation.php";

$activites = $pdo->query("
    SELECT * FROM vue_activite ORDER BY creneau, nom
")->fetchAll(PDO::FETCH_ASSOC);

$destinations = $pdo->query("
    SELECT iddestination, nomdestination FROM DESTINATION ORDER BY nomdestination
")->fetchAll(PDO::FETCH_ASSOC);

// Catégories proposées : les trois habituelles + celles déjà en base (sans doublon)
$categories = [];
$categoriesEnBase = $pdo->query("
    SELECT DISTINCT categorie FROM ACTIVITE
    WHERE categorie IS NOT NULL AND categorie <> ''
    ORDER BY categorie
")->fetchAll(PDO::FETCH_COLUMN);
foreach (array_merge(['Culture', 'Nature', 'Sport'], $categoriesEnBase) as $c) {
    $categories[mb_strtolower($c, 'UTF-8')] ??= $c;
}
$categories = array_values($categories);

$mediasParPrestation = mediasParPrestation($pdo);

function trouverActivite(PDO $pdo, string $id): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM ACTIVITE WHERE idprestation = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

// Même valeur de typeprestation que les activités déjà existantes
function typePrestationActivite(PDO $pdo): string
{
    $type = $pdo->query("
        SELECT p.typeprestation FROM PRESTATION p
        JOIN ACTIVITE a ON a.idprestation = p.idprestation
        LIMIT 1
    ")->fetchColumn();
    return $type ?: 'Activité';
}

/**
 * $nouveaux : liste de ['chemin' => ..., 'type' => 'image'|'video']
 * $indexPrincipal : position, dans $nouveaux, de l'image principale
 */
function ajouterActivite(PDO $pdo, array $d, array $nouveaux, int $indexPrincipal): string
{
    $indexPrincipal = indexImagePrincipale($nouveaux, $indexPrincipal);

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
            ':dispo'         => $d['statut'] === 'publie' ? 1 : 0,
            ':type'          => typePrestationActivite($pdo),
            ':iddestination' => $d['iddestination'],
        ]);

        // 2. L'activité
        $stmt = $pdo->prepare("
            INSERT INTO ACTIVITE (idprestation, categorie, lieu, duree, creneau)
            VALUES (:id, :categorie, :lieu, :duree, :creneau)
        ");
        $stmt->execute([
            ':id'        => $id,
            ':categorie' => $d['categorie'],
            ':lieu'      => $d['lieu'],
            ':duree'     => $d['duree'],
            ':creneau'   => $d['creneau'],
        ]);

        // 3. Les médias
        insererMedias($pdo, $id, $nouveaux, $indexPrincipal);

        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Retourne les chemins des fichiers supprimés, à effacer du disque une fois la transaction validée
function modifierActivite(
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
            ':dispo'         => $d['statut'] === 'publie' ? 1 : 0,
            ':iddestination' => $d['iddestination'],
        ]);

        $stmt = $pdo->prepare("
            UPDATE ACTIVITE SET
                categorie = :categorie,
                lieu      = :lieu,
                duree     = :duree,
                creneau   = :creneau
            WHERE idprestation = :id
        ");
        $stmt->execute([
            ':id'        => $id,
            ':categorie' => $d['categorie'],
            ':lieu'      => $d['lieu'],
            ':duree'     => $d['duree'],
            ':creneau'   => $d['creneau'],
        ]);

        [$fichiersSupprimes] = synchroniserMedias($pdo, $id, $nouveaux, $idsSupprimes, $principale);

        $pdo->commit();
        return $fichiersSupprimes;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// On supprime l'activité, puis sa prestation (ses médias partent avec : ON DELETE CASCADE).
// Si une réservation, une promotion... l'utilise, MySQL refuse (erreur 1451) et tout est annulé.
// Retourne les chemins des fichiers à effacer du disque.
function supprimerActivite(PDO $pdo, string $id): array
{
    $stmt = $pdo->prepare("SELECT chemin FROM MEDIA_PRESTATION WHERE idprestation = ?");
    $stmt->execute([$id]);
    $fichiers = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM ACTIVITE WHERE idprestation = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM PRESTATION WHERE idprestation = ?")->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $fichiers;
}