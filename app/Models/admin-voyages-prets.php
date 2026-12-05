<?php
require_once __DIR__ . "/connexion.php";
require_once __DIR__ . "/prestation.php";

// À adapter si tes autres types de prestation s'écrivent autrement (voir la vérification 3)
const TYPE_PRESTATION_VOYAGE = 'Voyage';

$voyages = $pdo->query("
    SELECT * FROM vue_voyage ORDER BY date_depart, titre
")->fetchAll(PDO::FETCH_ASSOC);

$destinations = $pdo->query("
    SELECT iddestination, nomdestination FROM DESTINATION ORDER BY nomdestination
")->fetchAll(PDO::FETCH_ASSOC);

$mediasParPrestation = mediasParPrestation($pdo);

function trouverVoyage(PDO $pdo, string $id): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM VOYAGE WHERE idprestation = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

/**
 * $nouveaux : liste de ['chemin' => ..., 'type' => 'image'|'video']
 * $indexPrincipal : position, dans $nouveaux, de l'image principale
 */
function ajouterVoyage(PDO $pdo, array $d, array $nouveaux, int $indexPrincipal): string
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
            ':nom'           => $d['titre'],
            ':description'   => $d['description'] !== '' ? $d['description'] : null,
            ':prix'          => $d['prix'],
            ':dispo'         => $d['statut'] === 'publie' ? 1 : 0,
            ':type'          => TYPE_PRESTATION_VOYAGE,
            ':iddestination' => $d['iddestination'],
        ]);

        // 2. Le voyage
        $stmt = $pdo->prepare("
            INSERT INTO VOYAGE (idprestation, date_depart, date_retour, nombre_voyageurs, programme)
            VALUES (:id, :depart, :retour, :voyageurs, :programme)
        ");
        $stmt->execute([
            ':id'        => $id,
            ':depart'    => $d['date_depart'],
            ':retour'    => $d['date_retour'],
            ':voyageurs' => $d['nombre_voyageurs'],
            ':programme' => $d['programme'],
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
function modifierVoyage(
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
            ':nom'           => $d['titre'],
            ':description'   => $d['description'] !== '' ? $d['description'] : null,
            ':prix'          => $d['prix'],
            ':dispo'         => $d['statut'] === 'publie' ? 1 : 0,
            ':iddestination' => $d['iddestination'],
        ]);

        $stmt = $pdo->prepare("
            UPDATE VOYAGE SET
                date_depart      = :depart,
                date_retour      = :retour,
                nombre_voyageurs = :voyageurs,
                programme        = :programme
            WHERE idprestation = :id
        ");
        $stmt->execute([
            ':id'        => $id,
            ':depart'    => $d['date_depart'],
            ':retour'    => $d['date_retour'],
            ':voyageurs' => $d['nombre_voyageurs'],
            ':programme' => $d['programme'],
        ]);

        [$fichiersSupprimes] = synchroniserMedias($pdo, $id, $nouveaux, $idsSupprimes, $principale);

        $pdo->commit();
        return $fichiersSupprimes;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// On supprime le voyage, puis sa prestation (ses médias partent avec : ON DELETE CASCADE).
// Si une réservation, une promotion... l'utilise, MySQL refuse (erreur 1451) et tout est annulé.
// Retourne les chemins des fichiers à effacer du disque.
function supprimerVoyage(PDO $pdo, string $id): array
{
    $stmt = $pdo->prepare("SELECT chemin FROM MEDIA_PRESTATION WHERE idprestation = ?");
    $stmt->execute([$id]);
    $fichiers = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM VOYAGE WHERE idprestation = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM PRESTATION WHERE idprestation = ?")->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $fichiers;
}