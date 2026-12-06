<?php
require_once __DIR__ . "/connexion.php";

const STATUTS_AVIS = ['en_attente' => 'À modérer', 'publie' => 'Publié', 'masque' => 'Masqué'];
const AVIS_PAR_PAGE = 10;

// Chiffres des cartes en haut de page (la moyenne et la répartition ne comptent que les avis publiés)
function statsAvis(PDO $pdo): array
{
    $stats = $pdo->query("
        SELECT COUNT(*) AS total,
               COALESCE(SUM(statut = 'publie'), 0)     AS publies,
               COALESCE(SUM(statut = 'en_attente'), 0) AS en_attente,
               COALESCE(SUM(statut = 'masque'), 0)     AS masques,
               AVG(CASE WHEN statut = 'publie' THEN note END) AS moyenne
        FROM AVIS
    ")->fetch(PDO::FETCH_ASSOC);

    $repartition = array_fill(1, 5, 0);
    $lignes = $pdo->query("SELECT note, COUNT(*) AS nb FROM AVIS WHERE statut = 'publie' GROUP BY note");
    foreach ($lignes->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
        if (isset($repartition[(int) $ligne['note']])) {
            $repartition[(int) $ligne['note']] = (int) $ligne['nb'];
        }
    }
    $stats['repartition'] = $repartition;
    return $stats;
}

// Liste filtrée et paginée : les avis à modérer d'abord, puis les plus récents
function listerAvis(PDO $pdo, string $q, string $note, string $statut, int $page): array
{
    $conditions = ['1 = 1'];
    $params = [];

    if ($q !== '') {
        $conditions[] = "CONCAT_WS(' ', prenom, nom, email, nomdestination, nomprestation, titre, commentaire) LIKE :q";
        $params[':q'] = '%' . addcslashes($q, '%_\\') . '%';
    }
    if ($note !== '') {
        $conditions[] = 'note = :note';
        $params[':note'] = (int) $note;
    }
    if ($statut !== '') {
        $conditions[] = 'statut = :statut';
        $params[':statut'] = $statut;
    }
    $where = implode(' AND ', $conditions);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM vue_avis WHERE $where");
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $nbPages = max(1, (int) ceil($total / AVIS_PAR_PAGE));
    $page = min(max(1, $page), $nbPages);
    $offset = ($page - 1) * AVIS_PAR_PAGE;

    $stmt = $pdo->prepare("
        SELECT * FROM vue_avis
        WHERE $where
        ORDER BY (statut = 'en_attente') DESC, date_avis DESC, idavis DESC
        LIMIT " . AVIS_PAR_PAGE . " OFFSET $offset
    ");
    $stmt->execute($params);

    return [
        'lignes'   => $stmt->fetchAll(PDO::FETCH_ASSOC),
        'total'    => $total,
        'page'     => $page,
        'nb_pages' => $nbPages,
    ];
}

function trouverAvis(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT idavis, statut FROM AVIS WHERE idavis = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function changerStatutAvis(PDO $pdo, int $id, string $statut): void
{
    $pdo->prepare("UPDATE AVIS SET statut = ? WHERE idavis = ?")->execute([$statut, $id]);
}

// Une réponse vide supprime la réponse existante
function repondreAvis(PDO $pdo, int $id, string $reponse): void
{
    if ($reponse === '') {
        $pdo->prepare("UPDATE AVIS SET reponse = NULL, date_reponse = NULL WHERE idavis = ?")->execute([$id]);
        return;
    }
    $pdo->prepare("UPDATE AVIS SET reponse = ?, date_reponse = NOW() WHERE idavis = ?")->execute([$reponse, $id]);
}

function supprimerAvis(PDO $pdo, int $id): void
{
    $pdo->prepare("DELETE FROM AVIS WHERE idavis = ?")->execute([$id]);
}