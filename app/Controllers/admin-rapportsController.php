<?php
date_default_timezone_set('Europe/Paris');
require_once __DIR__ . "/../Models/admin-rapports.php";

const PERIODES = [
    '7j'    => '7 derniers jours',
    '30j'   => '30 derniers jours',
    '12m'   => '12 derniers mois',
    'perso' => 'Période personnalisée',
];
const JOURS_COURTS = ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'];
const MOIS_COURTS  = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin',
                      'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
const NB_JOURS_MAX_PERSO = 730; // 2 ans

// ===== Période demandée =====
$aujourdhui = new DateTimeImmutable('today');
$erreurPeriode = null;

[$debut, $fin, $periode] = calculerPeriode(
    (string) ($_GET['periode'] ?? '30j'),
    trim((string) ($_GET['du'] ?? '')),
    trim((string) ($_GET['au'] ?? '')),
    $aujourdhui,
    $erreurPeriode
);

$nbJours = $debut->diff($fin)->days + 1;
$parMois = $nbJours > 45; // courtes périodes : un point par jour ; longues : un point par mois

// Période précédente de même durée, juste avant celle-ci
$finPrecedente = $debut->modify('-1 day');
$debutPrecedente = $finPrecedente->modify('-' . ($nbJours - 1) . ' days');

$d  = $debut->format('Y-m-d');
$f  = $fin->format('Y-m-d');
$dp = $debutPrecedente->format('Y-m-d');
$fp = $finPrecedente->format('Y-m-d');

// ===== Export CSV =====
if (($_GET['export'] ?? '') === 'csv') {
    exporterCsv($pdo, $debut, $fin);
}

// Lien d'export : mêmes paramètres que la page
$urlExport = '?' . http_build_query(array_filter([
    'periode' => $periode,
    'du'      => $periode === 'perso' ? $d : null,
    'au'      => $periode === 'perso' ? $f : null,
    'export'  => 'csv',
]));

// ===== Données =====
$stats     = statsPeriode($pdo, $d, $f);
$statsPrec = statsPeriode($pdo, $dp, $fp);

$serie = construireSerie($debut, $fin, $parMois, serieRevenus($pdo, $d, $f, $parMois));
$maxSerie = $serie ? max(array_column($serie, 'ca')) : 0.0;
$plafond = plafondGraphique($maxSerie);
foreach ($serie as &$point) {
    $point['hauteur'] = number_format($point['ca'] / $plafond * 100, 1, '.', ''); // point décimal pour le CSS
}
unset($point);
$graduations = array_map(fn($part) => formaterEuros($plafond * $part, 0), [1, 0.75, 0.5, 0.25, 0]);

$topDestinations = topDestinations($pdo, $d, $f);
$categories      = repartitionCategories($pdo, $d, $f);
$maxCategorie    = $categories ? max(array_map(fn($c) => (float) $c['ca'], $categories)) : 0.0;
$topClients      = topClients($pdo, $d, $f);

// Indicateurs en haut de page
$attente = $stats['statuts']['attente'];
$kpis = [
    [
        'libelle'   => "Chiffre d'affaires",
        'valeur'    => formaterEuros($stats['ca']),
        'detail'    => $attente['nb'] > 0
            ? '+ ' . formaterEuros($attente['montant']) . ' en attente de confirmation'
            : 'Réservations confirmées',
        'variation' => afficherVariation(variation($stats['ca'], $statsPrec['ca'])),
    ],
    [
        'libelle'   => 'Réservations',
        'valeur'    => (string) $stats['nb_total'],
        'detail'    => $stats['statuts']['confirmee']['nb'] . ' confirmée(s)',
        'variation' => afficherVariation(variation($stats['nb_total'], $statsPrec['nb_total'])),
    ],
    [
        'libelle'   => 'Panier moyen',
        'valeur'    => formaterEuros($stats['panier_moyen']),
        'detail'    => 'Par réservation confirmée',
        'variation' => afficherVariation(variation($stats['panier_moyen'], $statsPrec['panier_moyen'])),
    ],
    [
        'libelle'   => "Taux d'annulation",
        'valeur'    => number_format($stats['taux_annulation'], 1, ',', '') . ' %',
        'detail'    => $stats['statuts']['annulee']['nb'] . ' annulée(s)',
        'variation' => afficherVariation(
            $statsPrec['nb_total'] > 0 ? $stats['taux_annulation'] - $statsPrec['taux_annulation'] : null,
            ' pt',
            true // une hausse des annulations est une mauvaise nouvelle
        ),
    ],
];

// ===== Calcul de la période =====
function calculerPeriode(
    string $periode, string $du, string $au, DateTimeImmutable $aujourdhui, ?string &$erreur
): array {
    if ($periode === 'perso') {
        $debut = dateDepuisTexte($du);
        $fin = dateDepuisTexte($au);
        if (!$debut || !$fin) {
            $erreur = 'Choisissez une date de début et une date de fin.';
        } elseif ($fin < $debut) {
            $erreur = 'La date de fin doit être postérieure à la date de début.';
        } elseif ($debut->diff($fin)->days > NB_JOURS_MAX_PERSO) {
            $erreur = 'La période personnalisée est limitée à 2 ans.';
        } else {
            return [$debut, $fin, 'perso'];
        }
        $periode = '30j'; // période invalide : retour à la valeur par défaut
    }

    return match ($periode) {
        '7j'    => [$aujourdhui->modify('-6 days'), $aujourdhui, '7j'],
        '12m'   => [$aujourdhui->modify('first day of this month')->modify('-11 months'), $aujourdhui, '12m'],
        default => [$aujourdhui->modify('-29 days'), $aujourdhui, '30j'],
    };
}

function dateDepuisTexte(string $texte): ?DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $texte);
    return ($date && $date->format('Y-m-d') === $texte) ? $date : null;
}

// ===== Graphique =====
// Une barre par jour (ou par mois), y compris celles sans réservation
function construireSerie(DateTimeImmutable $debut, DateTimeImmutable $fin, bool $parMois, array $donnees): array
{
    $points = [];
    $nbJours = $debut->diff($fin)->days + 1;
    $courant = $parMois ? $debut->modify('first day of this month') : $debut;
    $derniere = $parMois ? $fin->modify('first day of this month') : $fin;
    $index = 0;

    while ($courant <= $derniere) {
        $cle = $courant->format($parMois ? 'Y-m' : 'Y-m-d');
        $ca = (float) ($donnees[$cle]['ca'] ?? 0);
        $nb = (int) ($donnees[$cle]['nb'] ?? 0);

        if ($parMois) {
            $label = MOIS_COURTS[(int) $courant->format('n') - 1];
            $quand = $label . ' ' . $courant->format('Y');
        } else {
            $nomJour = JOURS_COURTS[(int) $courant->format('w')];
            $quand = $nomJour . ' ' . dateCourte($courant->format('Y-m-d'));
            if ($nbJours <= 10) {
                $label = $nomJour;
            } else {
                // Sur 30 barres, on n'affiche qu'une date sur cinq pour rester lisible
                $label = ($index % 5 === 0 || $courant == $fin) ? $courant->format('j') : '';
            }
        }

        $points[] = [
            'label' => $label,
            'titre' => $quand . ' : ' . formaterEuros($ca, 0) . ' · ' . $nb . ' réservation' . ($nb > 1 ? 's' : ''),
            'ca'    => $ca,
        ];
        $courant = $courant->modify($parMois ? '+1 month' : '+1 day');
        $index++;
    }
    return $points;
}

// Plafond « rond » du graphique, divisible par 4 pour des graduations propres (1 000, 2 000, 4 000...)
function plafondGraphique(float $max): float
{
    if ($max <= 0) {
        return 1000.0;
    }
    $puissance = 10 ** floor(log10($max));
    foreach ([1, 2, 4, 6, 8, 10] as $multiple) {
        if ($multiple * $puissance >= $max) {
            return (float) ($multiple * $puissance);
        }
    }
    return (float) (10 * $puissance);
}

// ===== Export CSV =====
function exporterCsv(PDO $pdo, DateTimeImmutable $debut, DateTimeImmutable $fin): void
{
    $lignes = reservationsPeriode($pdo, $debut->format('Y-m-d'), $fin->format('Y-m-d'));
    $nomFichier = 'reservations_' . $debut->format('Ymd') . '_' . $fin->format('Ymd') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nomFichier . '"');

    $sortie = fopen('php://output', 'w');
    fwrite($sortie, "\xEF\xBB\xBF"); // BOM : Excel affiche correctement les accents
    fputcsv($sortie, ['Reference', 'Date', 'Statut', 'Client', 'Email', 'Destination',
                      'Ville', 'Pays', 'Montant (EUR)'], ';', '"', '');

    foreach ($lignes as $l) {
        fputcsv($sortie, [
            $l['idreservation'],
            $l['datereservation'],
            csvSur((string) $l['statut_brut']),
            csvSur(trim(($l['prenom'] ?? '') . ' ' . ($l['nom'] ?? ''))),
            csvSur((string) ($l['email'] ?? '')),
            csvSur((string) ($l['nomdestination'] ?? '')),
            csvSur((string) ($l['nomville'] ?? '')),
            csvSur((string) ($l['nompays'] ?? '')),
            number_format((float) $l['montant_total'], 2, ',', ''),
        ], ';', '"', '');
    }
    fclose($sortie);
    exit;
}

// Un texte qui commence par = + - @ serait exécuté comme une formule par Excel
function csvSur(string $valeur): string
{
    return preg_match('/^[=+\-@\t\r]/', $valeur) ? "'" . $valeur : $valeur;
}

// ===== Affichage =====
function echapper(string $valeur): string
{
    return htmlspecialchars($valeur, ENT_QUOTES, 'UTF-8');
}

function formaterEuros(float $montant, int $decimales = -1): string
{
    if ($decimales < 0) {
        $decimales = $montant == floor($montant) ? 0 : 2;
    }
    return number_format($montant, $decimales, ',', "\u{00A0}") . "\u{00A0}€";
}

function dateCourte(string $date): string
{
    $ts = strtotime($date);
    if (!$ts) {
        return '';
    }
    return date('j', $ts) . ' ' . MOIS_COURTS[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

// Évolution en % entre deux périodes (null si la période précédente est vide)
function variation(float $actuel, float $precedent): ?float
{
    return $precedent == 0.0 ? null : ($actuel - $precedent) / abs($precedent) * 100;
}

// Pastille « ▲ 12,8 % » : verte si c'est une bonne nouvelle, rouge sinon
function afficherVariation(?float $valeur, string $unite = ' %', bool $inverse = false): string
{
    if ($valeur === null) {
        return '<span class="rapport-variation rapport-variation--neutre">Pas de comparaison</span>';
    }
    if (abs($valeur) < 0.05) {
        return '<span class="rapport-variation rapport-variation--neutre">Stable</span>';
    }

    $bonneNouvelle = $inverse ? $valeur < 0 : $valeur > 0;
    $classe = $bonneNouvelle ? 'positive' : 'negative';
    $fleche = $valeur > 0 ? 'fa-arrow-up' : 'fa-arrow-down';
    $texte = ($valeur > 0 ? '+' : '−') . number_format(abs($valeur), 1, ',', '') . $unite;

    return '<span class="rapport-variation rapport-variation--' . $classe . '">'
         . '<i class="fa-solid ' . $fleche . '" aria-hidden="true"></i> ' . $texte . '</span>';
}