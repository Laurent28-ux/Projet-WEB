<?php
require_once __DIR__ . "/connexion.php";

const ROLES   = ['client' => 'Client', 'admin' => 'Administrateur'];
const STATUTS = ['actif' => 'Actif', 'en_attente' => 'En attente', 'suspendu' => 'Suspendu'];
const UTILISATEURS_PAR_PAGE = 10;

// Chiffres des cartes en haut de page
function statsUtilisateurs(PDO $pdo): array
{
    return $pdo->query("
        SELECT COUNT(*) AS total,
               COALESCE(SUM(statut = 'actif'), 0)      AS actifs,
               COALESCE(SUM(statut = 'en_attente'), 0) AS en_attente,
               COALESCE(SUM(statut = 'suspendu'), 0)   AS suspendus,
               COALESCE(SUM(role = 'admin'), 0)        AS admins,
               COALESCE(SUM(date_inscription >= (NOW() - INTERVAL 30 DAY)), 0) AS nouveaux
        FROM UTILISATEUR
    ")->fetch(PDO::FETCH_ASSOC);
}

// Liste filtrée et paginée (le mot de passe n'est jamais lu ici)
function listerUtilisateurs(PDO $pdo, string $q, string $role, string $statut, int $page): array
{
    $conditions = ['1 = 1'];
    $params = [];

    if ($q !== '') {
        $motif = '%' . addcslashes($q, '%_\\') . '%';
        $conditions[] = "(CONCAT_WS(' ', prenom, nom) LIKE :q1
                          OR CONCAT_WS(' ', nom, prenom) LIKE :q2
                          OR email LIKE :q3)";
        $params[':q1'] = $params[':q2'] = $params[':q3'] = $motif;
    }
    if ($role !== '') {
        $conditions[] = 'role = :role';
        $params[':role'] = $role;
    }
    if ($statut !== '') {
        $conditions[] = 'statut = :statut';
        $params[':statut'] = $statut;
    }
    $where = implode(' AND ', $conditions);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM UTILISATEUR WHERE $where");
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $nbPages = max(1, (int) ceil($total / UTILISATEURS_PAR_PAGE));
    $page = min(max(1, $page), $nbPages);
    $offset = ($page - 1) * UTILISATEURS_PAR_PAGE;

    $stmt = $pdo->prepare("
        SELECT idutilisateur, nom, prenom, email, telephone, role, statut, preferences,
               date_inscription, derniere_connexion
        FROM UTILISATEUR
        WHERE $where
        ORDER BY date_inscription DESC, nom, prenom
        LIMIT " . UTILISATEURS_PAR_PAGE . " OFFSET $offset
    ");
    $stmt->execute($params);

    return [
        'lignes'   => $stmt->fetchAll(PDO::FETCH_ASSOC),
        'total'    => $total,
        'page'     => $page,
        'nb_pages' => $nbPages,
    ];
}

function trouverUtilisateur(PDO $pdo, string $id): ?array
{
    $stmt = $pdo->prepare("SELECT idutilisateur, nom, prenom, role, statut FROM UTILISATEUR WHERE idutilisateur = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function emailPris(PDO $pdo, string $email, string $sauf = ''): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM UTILISATEUR WHERE email = ? AND idutilisateur <> ?");
    $stmt->execute([$email, $sauf]);
    return (bool) $stmt->fetchColumn();
}

function compterAdminsActifs(PDO $pdo, string $sauf = ''): int
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM UTILISATEUR
        WHERE role = 'admin' AND statut = 'actif' AND idutilisateur <> ?
    ");
    $stmt->execute([$sauf]);
    return (int) $stmt->fetchColumn();
}

function compterReservationsUtilisateur(PDO $pdo, string $id): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM RESERVATION WHERE idclient = ?");
    $stmt->execute([$id]);
    return (int) $stmt->fetchColumn();
}

// Nouveaux comptes : U001, U002... (les clients migrés gardent leur identifiant C001...)
function prochainIdUtilisateur(PDO $pdo): string
{
    $max = $pdo->query("
        SELECT MAX(CAST(SUBSTRING(idutilisateur, 2) AS UNSIGNED))
        FROM UTILISATEUR WHERE idutilisateur LIKE 'U%' FOR UPDATE
    ")->fetchColumn();
    return 'U' . str_pad((string) ((int) $max + 1), 3, '0', STR_PAD_LEFT);
}

function ajouterUtilisateur(PDO $pdo, array $d): string
{
    $pdo->beginTransaction();
    try {
        $id = prochainIdUtilisateur($pdo);

        $stmt = $pdo->prepare("
            INSERT INTO UTILISATEUR
                (idutilisateur, nom, prenom, email, telephone, motdepasse, role, statut, preferences)
            VALUES
                (:id, :nom, :prenom, :email, :telephone, :hash, :role, :statut, :preferences)
        ");
        $stmt->execute([
            ':id'          => $id,
            ':nom'         => $d['nom'],
            ':prenom'      => $d['prenom'],
            ':email'       => $d['email'],
            ':telephone'   => $d['telephone'],
            ':hash'        => $d['hash'],
            ':role'        => $d['role'],
            ':statut'      => $d['statut'],
            ':preferences' => $d['preferences'],
        ]);

        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// $d['hash'] = null : le mot de passe actuel est conservé
function modifierUtilisateur(PDO $pdo, string $id, array $d): void
{
    $params = [
        ':id'          => $id,
        ':nom'         => $d['nom'],
        ':prenom'      => $d['prenom'],
        ':email'       => $d['email'],
        ':telephone'   => $d['telephone'],
        ':role'        => $d['role'],
        ':statut'      => $d['statut'],
        ':preferences' => $d['preferences'],
    ];
    $motDePasse = '';
    if ($d['hash'] !== null) {
        $motDePasse = ', motdepasse = :hash';
        $params[':hash'] = $d['hash'];
    }

    $pdo->prepare("
        UPDATE UTILISATEUR SET
            nom = :nom, prenom = :prenom, email = :email, telephone = :telephone,
            role = :role, statut = :statut, preferences = :preferences
            $motDePasse
        WHERE idutilisateur = :id
    ")->execute($params);
}

function supprimerUtilisateur(PDO $pdo, string $id): void
{
    $pdo->prepare("DELETE FROM UTILISATEUR WHERE idutilisateur = ?")->execute([$id]);
}