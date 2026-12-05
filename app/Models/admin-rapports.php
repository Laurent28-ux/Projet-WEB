<?php
require_once __DIR__ . "/connexion.php";

// Dates au format Y-m-d, bornes incluses

// Réservations et montants par statut, avec les indicateurs qui en découlent
function statsPeriode(PDO $pdo, string $debut, string $fin): array
{
    $stmt = $pdo->prepare("
        SELECT statut_normalise, COUNT(*) AS nb, COALESCE(SUM(montant_total), 0) AS montant
        FROM vue_rapport_reservations
        WHERE jour BETWEEN :debut AND :fin
        GROUP BY statut_normalise
    ");
    $stmt->execute([':debut' => $debut, ':fin' => $fin]);

    $statuts = [
        'confirmee' => ['nb' => 0, 'montant' => 0.0],
        'attente'   => ['nb' => 0, 'montant' => 0.0],
        'annulee'   => ['nb' => 0, 'montant' => 0.0],
    ];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
        $statuts[$ligne['statut_normalise']] = [
            'nb'      => (int) $ligne['nb'],
            'montant' => (float) $ligne['montant'],
        ];
    }

    $nbTotal = $statuts['confirmee']['nb'] + $statuts['attente']['nb'] + $statuts['annulee']['nb'];
    $ca = $statuts['confirmee']['montant'];

    return [
        'statuts'         => $statuts,
        'nb_total'        => $nbTotal,
        'ca'              => $ca,
        'panier_moyen'    => $statuts['confirmee']['nb'] > 0 ? $ca / $statuts['confirmee']['nb'] : 0.0,
        'taux_annulation' => $nbTotal > 0 ? $statuts['annulee']['nb'] / $nbTotal * 100 : 0.0,
    ];
}

// Chiffre d'affaires confirmé et nombre de réservations, par jour ou par mois
// Retourne [ '2026-12-05' => ['ca' => ..., 'nb' => ...], ... ]
function serieRevenus(PDO $pdo, string $debut, string $fin, bool $parMois): array
{
    $format = $parMois ? '%Y-%m' : '%Y-%m-%d'; // valeurs fixes, jamais saisies par l'utilisateur
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(jour, '$format') AS cle,
               COALESCE(SUM(CASE WHEN statut_normalise COLLATE utf8mb4_unicode_ci = 'confirmee' COLLATE utf8mb4_unicode_ci THEN montant_total END), 0) AS ca,
               COUNT(*) AS nb
        FROM vue_rapport_reservations
        WHERE jour BETWEEN :debut AND :fin
        GROUP BY cle
    ");
    $stmt->execute([':debut' => $debut, ':fin' => $fin]);

    $serie = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
        $serie[$ligne['cle']] = ['ca' => (float) $ligne['ca'], 'nb' => (int) $ligne['nb']];
    }
    return $serie;
}

function topDestinations(PDO $pdo, string $debut, string $fin, int $limite = 5): array
{
    $stmt = $pdo->prepare("
        SELECT iddestination, nomdestination, categorie, nomville, nompays,
               COUNT(*) AS nb, SUM(montant_total) AS ca
        FROM vue_rapport_reservations
        WHERE jour BETWEEN :debut AND :fin
          AND statut_normalise COLLATE utf8mb4_unicode_ci = 'confirmee' COLLATE utf8mb4_unicode_ci
          AND iddestination IS NOT NULL
        GROUP BY iddestination, nomdestination, categorie, nomville, nompays
        ORDER BY ca DESC
        LIMIT " . (int) $limite);
    $stmt->execute([':debut' => $debut, ':fin' => $fin]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function repartitionCategories(PDO $pdo, string $debut, string $fin): array
{
    $stmt = $pdo->prepare("
        SELECT categorie, COUNT(*) AS nb, SUM(montant_total) AS ca
        FROM vue_rapport_reservations
                WHERE jour BETWEEN :debut AND :fin
                    AND statut_normalise COLLATE utf8mb4_unicode_ci = 'confirmee' COLLATE utf8mb4_unicode_ci
        GROUP BY categorie
        ORDER BY ca DESC
    ");
    $stmt->execute([':debut' => $debut, ':fin' => $fin]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function topClients(PDO $pdo, string $debut, string $fin, int $limite = 5): array
{
    $stmt = $pdo->prepare("
        SELECT idclient, nom, prenom, email, COUNT(*) AS nb, SUM(montant_total) AS ca
        FROM vue_rapport_reservations
        WHERE jour BETWEEN :debut AND :fin
          AND statut_normalise COLLATE utf8mb4_unicode_ci = 'confirmee' COLLATE utf8mb4_unicode_ci
          AND idclient IS NOT NULL
        GROUP BY idclient, nom, prenom, email
        ORDER BY ca DESC
        LIMIT " . (int) $limite);
    $stmt->execute([':debut' => $debut, ':fin' => $fin]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Toutes les réservations de la période (pour l'export CSV)
function reservationsPeriode(PDO $pdo, string $debut, string $fin): array
{
    $stmt = $pdo->prepare("
        SELECT * FROM vue_rapport_reservations
        WHERE jour BETWEEN :debut AND :fin
        ORDER BY datereservation DESC
    ");
    $stmt->execute([':debut' => $debut, ':fin' => $fin]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}