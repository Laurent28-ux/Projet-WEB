<?php
// Configuration et fonctions communes aux pages Click & Go (offres.php, offre.php...)
// Connexion XAMPP par défaut : port 3306, utilisateur root, mot de passe vide (MAMP Mac : 8889 / root)
const DB_HOST = 'localhost';
const DB_PORT = '3306';
const DB_NAME = 'clickgo';
const DB_USER = 'root';
const DB_PASS = '';

const MOIS  = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
const TYPES = ['vols' => 'Vol', 'hebergements' => 'Hebergement', 'voyages' => 'Voyage', 'activites' => 'Activite'];

// Photos disponibles, par ville (les autres destinations ont un dégradé en attendant)
const IMAGES = [
    'Syros'            => 'https://images.unsplash.com/photo-1791188213460-321332b70cab?w=800',
    'Menton'           => 'https://images.unsplash.com/photo-1791802100926-b8aee871c486?w=800',
    'Côte Amalfitaine' => 'https://images.unsplash.com/photo-1684852711123-53815b5ee4c9?w=800',
    'Barcelone'        => 'https://images.unsplash.com/photo-1596109898239-d8f0b19790a2?w=800',
];

function getPdo(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    }
    return $pdo;
}
if (!function_exists('e')) {
    function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
function eur($n) { return number_format((float)$n, fmod((float)$n, 1) ? 2 : 0, ',', "\u{202F}") . ' €'; }
function dfr($ts) { return date('j', $ts) . ' ' . MOIS[date('n', $ts) - 1] . ' ' . date('Y', $ts); }
function typeKey($t) { return str_replace(['é', 'è', 'ê'], 'e', strtolower(trim((string)$t))); }
function nbJours($dep, $ret) { return ($dep && $ret) ? (int)floor((strtotime(substr($ret, 0, 10)) - strtotime(substr($dep, 0, 10))) / 86400) + 1 : 0; }

// Contenu de la zone image d'une offre : photo si on en a une, sinon dégradé avec le nom du lieu
function visuel($ville, $nom, $type) {
    if (isset(IMAGES[$ville])) { return '<img src="' . e(IMAGES[$ville]) . '" alt="' . e($nom) . '">'; }
    $g = ['voyage' => '#1800ad,#80b1f2', 'vol' => '#0f172a,#3b82f6', 'hebergement' => '#6d28d9,#c4b5fd', 'activite' => '#0f766e,#5eead4'][typeKey($type)] ?? '#1800ad,#80b1f2';
    return '<div style="display:flex;align-items:center;justify-content:center;width:100%;height:100%;min-height:190px;padding:16px;text-align:center;color:#fff;font-weight:700;font-size:22px;background:linear-gradient(160deg,' . $g . ')">' . e($ville ?: $nom) . '</div>';
}

// Prochain identifiant d'une table : préfixe + numéro sur 3 chiffres (R004, PA004, DOC004...)
function prochainId(PDO $pdo, string $table, string $col, string $prefix): string {
    $st = $pdo->prepare("SELECT MAX(CAST(SUBSTRING(`$col`, " . (strlen($prefix) + 1) . ") AS UNSIGNED)) FROM `$table` WHERE `$col` LIKE :p");
    $st->execute(['p' => $prefix . '%']);
    return $prefix . str_pad((string)((int)$st->fetchColumn() + 1), 3, '0', STR_PAD_LEFT);
}

// Une offre (prestation) avec sa destination, ses détails et sa promotion en cours
function chargerOffre(PDO $pdo, string $id): ?array {
    $st = $pdo->prepare("SELECT pr.idprestation, pr.nom, pr.description, pr.prix, pr.typeprestation AS type,
            de.ville, de.pays, de.categorie, vy.date_depart, vy.date_retour, v.compagnie, v.depart, v.arrivee,
            h.nom_etablissement, h.etoiles, a.lieu, a.creneau, COALESCE(pm.red, 0) AS reduction
        FROM prestation pr
        LEFT JOIN destination de ON de.iddestination = pr.iddestination
        LEFT JOIN voyage vy ON vy.idprestation = pr.idprestation
        LEFT JOIN vol v ON v.idprestation = pr.idprestation
        LEFT JOIN hebergement h ON h.idprestation = pr.idprestation
        LEFT JOIN activite a ON a.idprestation = pr.idprestation
        LEFT JOIN (SELECT ap.idprestation, MAX(CAST(p.reduction AS DECIMAL(5,2))) AS red FROM appliquer ap
                   JOIN promotion p ON p.idpromotion = ap.idpromotion WHERE NOW() BETWEEN p.datedebut AND p.datefin
                   GROUP BY ap.idprestation) pm ON pm.idprestation = pr.idprestation
        WHERE pr.idprestation = :id AND pr.disponibilite = 1");
    $st->execute(['id' => $id]);
    return $st->fetch() ?: null;
}