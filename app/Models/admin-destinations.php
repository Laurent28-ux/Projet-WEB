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

function ajouterDestination(PDO $pdo, array $d): string
{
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
            ':image'       => $d['image'],
            ':idville'     => $d['idville'],
        ]);

        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function modifierDestination(PDO $pdo, string $id, array $d): void
{
    $stmt = $pdo->prepare("
        UPDATE DESTINATION SET
            nomdestination = :nom,
            description    = :description,
            categorie      = :categorie,
            prix           = :prix,
            statut         = :statut,
            image          = :image,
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
        ':image'       => $d['image'],
        ':idville'     => $d['idville'],
    ]);
}

function supprimerDestination(PDO $pdo, string $id): void
{
    $stmt = $pdo->prepare("DELETE FROM DESTINATION WHERE iddestination = ?");
    $stmt->execute([$id]);
}