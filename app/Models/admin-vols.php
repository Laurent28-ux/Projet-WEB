<?php
require_once __DIR__ . "/connexion.php";

$vols = $pdo->query("
    SELECT vv.*, p.prix, p.iddestination
    FROM vue_vol vv
    JOIN PRESTATION p ON p.idprestation = vv.idprestation
    ORDER BY vv.date_depart, vv.heure_depart
")->fetchAll(PDO::FETCH_ASSOC);

$villes = $pdo->query("
    SELECT * FROM vue_villes ORDER BY nompays, nomville
")->fetchAll(PDO::FETCH_ASSOC);

$destinations = $pdo->query("
    SELECT iddestination, nomdestination FROM DESTINATION ORDER BY nomdestination
")->fetchAll(PDO::FETCH_ASSOC);

$compagnies = $pdo->query("
    SELECT idcompagnie, nomcompagnie FROM COMPAGNIE ORDER BY nomcompagnie
")->fetchAll(PDO::FETCH_ASSOC);

$classes = $pdo->query("
    SELECT DISTINCT classe FROM VOL
    WHERE classe IS NOT NULL AND classe <> ''
    ORDER BY classe
")->fetchAll(PDO::FETCH_COLUMN);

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

function compagnieExiste(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM COMPAGNIE WHERE idcompagnie = ?");
    $stmt->execute([$id]);
    return (bool) $stmt->fetchColumn();
}

function trouverVol(PDO $pdo, string $id): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM VOL WHERE idprestation = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

// Même valeur de typeprestation que les vols déjà existants
function typePrestationVol(PDO $pdo): string
{
    $type = $pdo->query("
        SELECT p.typeprestation FROM PRESTATION p
        JOIN VOL v ON v.idprestation = p.idprestation
        LIMIT 1
    ")->fetchColumn();
    return $type ?: 'Vol';
}

// Prochain identifiant : P009 -> P010 (les ids sont partagés avec les autres prestations)
function prochainIdPrestation(PDO $pdo): string
{
    $max = $pdo->query("
        SELECT MAX(CAST(SUBSTRING(idprestation, 2) AS UNSIGNED)) FROM PRESTATION FOR UPDATE
    ")->fetchColumn();
    return 'P' . str_pad((string) ((int) $max + 1), 3, '0', STR_PAD_LEFT);
}

// Retourne l'id de la compagnie choisie, ou crée la nouvelle compagnie saisie
function resoudreCompagnie(PDO $pdo, array $v): int
{
    $nouvelle = trim((string) ($v['nouvelle_compagnie'] ?? ''));
    if ($nouvelle === '') {
        return (int) $v['idcompagnie'];
    }

    // IGNORE : si la compagnie existe déjà (même en minuscules), on la réutilise
    $pdo->prepare("INSERT IGNORE INTO COMPAGNIE (nomcompagnie) VALUES (?)")->execute([$nouvelle]);
    $stmt = $pdo->prepare("SELECT idcompagnie FROM COMPAGNIE WHERE nomcompagnie = ?");
    $stmt->execute([$nouvelle]);
    return (int) $stmt->fetchColumn();
}

function ajouterVol(PDO $pdo, array $v): string
{
    $pdo->beginTransaction();
    try {
        $id = prochainIdPrestation($pdo);
        $idcompagnie = resoudreCompagnie($pdo, $v);

        // 1. La prestation (table parente)
        $stmt = $pdo->prepare("
            INSERT INTO PRESTATION
                (idprestation, nom, description, prix, disponibilite, typeprestation, iddestination)
            VALUES
                (:id, :nom, NULL, :prix, :dispo, :type, :iddestination)
        ");
        $stmt->execute([
            ':id'            => $id,
            ':nom'           => 'Vol ' . $v['numero'],
            ':prix'          => $v['prix'],
            ':dispo'         => $v['statut'] === 'Disponible' ? 1 : 0,
            ':type'          => typePrestationVol($pdo),
            ':iddestination' => $v['iddestination'],
        ]);

        // 2. Le vol
        $stmt = $pdo->prepare("
            INSERT INTO VOL
                (idprestation, idcompagnie, classe, numero, place, statut,
                 date_depart, heure_depart, date_arrivee, heure_arrivee,
                 idville_depart, idville_arrivee)
            VALUES
                (:id, :idcompagnie, :classe, :numero, :place, :statut,
                 :date_depart, :heure_depart, :date_arrivee, :heure_arrivee,
                 :ville_depart, :ville_arrivee)
        ");
        $stmt->execute([
            ':id'            => $id,
            ':idcompagnie'   => $idcompagnie,
            ':classe'        => $v['classe'],
            ':numero'        => $v['numero'],
            ':place'         => $v['place'],
            ':statut'        => $v['statut'],
            ':date_depart'   => $v['date_depart'],
            ':heure_depart'  => $v['heure_depart'],
            ':date_arrivee'  => $v['date_arrivee'],
            ':heure_arrivee' => $v['heure_arrivee'],
            ':ville_depart'  => $v['idville_depart'],
            ':ville_arrivee' => $v['idville_arrivee'],
        ]);

        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function modifierVol(PDO $pdo, string $id, array $v): void
{
    $pdo->beginTransaction();
    try {
        $idcompagnie = resoudreCompagnie($pdo, $v);

        $stmt = $pdo->prepare("
            UPDATE PRESTATION SET
                prix           = :prix,
                disponibilite  = :dispo,
                iddestination  = :iddestination
            WHERE idprestation = :id
        ");
        $stmt->execute([
            ':id'            => $id,
            ':prix'          => $v['prix'],
            ':dispo'         => $v['statut'] === 'Disponible' ? 1 : 0,
            ':iddestination' => $v['iddestination'],
        ]);

        $stmt = $pdo->prepare("
            UPDATE VOL SET
                idcompagnie     = :idcompagnie,
                classe          = :classe,
                numero          = :numero,
                place           = :place,
                statut          = :statut,
                date_depart     = :date_depart,
                heure_depart    = :heure_depart,
                date_arrivee    = :date_arrivee,
                heure_arrivee   = :heure_arrivee,
                idville_depart  = :ville_depart,
                idville_arrivee = :ville_arrivee
            WHERE idprestation = :id
        ");
        $stmt->execute([
            ':id'            => $id,
            ':idcompagnie'   => $idcompagnie,
            ':classe'        => $v['classe'],
            ':numero'        => $v['numero'],
            ':place'         => $v['place'],
            ':statut'        => $v['statut'],
            ':date_depart'   => $v['date_depart'],
            ':heure_depart'  => $v['heure_depart'],
            ':date_arrivee'  => $v['date_arrivee'],
            ':heure_arrivee' => $v['heure_arrivee'],
            ':ville_depart'  => $v['idville_depart'],
            ':ville_arrivee' => $v['idville_arrivee'],
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// On supprime le vol, puis sa prestation (sinon elle resterait orpheline).
// Si une réservation utilise ce vol, MySQL refuse (erreur 1451) et tout est annulé.
function supprimerVol(PDO $pdo, string $id): void
{
    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM VOL WHERE idprestation = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM PRESTATION WHERE idprestation = ?")->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}