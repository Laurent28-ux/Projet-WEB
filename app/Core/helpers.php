<?php
// Fonctions utilisables partout (contrôleurs, modèles et vues)

const MOIS  = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
const TYPES = ['vols' => 'Vol', 'hebergements' => 'Hebergement', 'voyages' => 'Voyage', 'activites' => 'Activite'];

// Photos hébergées en ligne (par ville). Vos propres photos dans public/img/destinations/ passent avant.
const IMAGES = [
    'Syros'            => 'https://images.unsplash.com/photo-1791188213460-321332b70cab?w=800',
    'Menton'           => 'https://images.unsplash.com/photo-1791802100926-b8aee871c486?w=800',
    'Côte Amalfitaine' => 'https://images.unsplash.com/photo-1684852711123-53815b5ee4c9?w=800',
    'Barcelone'        => 'https://images.unsplash.com/photo-1596109898239-d8f0b19790a2?w=800',
];

/* ---------- Adresses ---------- */
function base_path(): string
{
    $s = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    return basename($s) === 'index.php' ? rtrim(dirname($s), '/') : '';
}
function url(string $chemin = ''): string { return str_replace(' ', '%20', base_path()) . '/' . ltrim($chemin, '/'); }   // %20 : dossier « Click and Go »
function asset(string $chemin): string    { return url($chemin); }
/** Chemin demandé, sans le dossier du site ni les « / » (ex. « offres/P010 »). */
function current_path(): string
{
    $p = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');   // « Click%20and%20Go » => « Click and Go »
    $b = base_path();
    if ($b !== '' && strpos($p, $b) === 0) { $p = substr($p, strlen($b)); }
    $p = trim($p, '/');
    return $p === 'index.php' ? '' : $p;   // /public/index.php = accueil
}
function page_url(int $page): string { return url('offres') . '?' . http_build_query(array_merge($_GET, ['page' => $page])); }

/* ---------- Affichage ---------- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function eur($n): string { $n = (float)$n; return number_format($n, fmod($n, 1) ? 2 : 0, ',', "\u{202F}") . ' €'; }
function dfr($ts): string { return date('j', $ts) . ' ' . MOIS[date('n', $ts) - 1] . ' ' . date('Y', $ts); }
function typeKey($t): string { return str_replace(['é', 'è', 'ê'], 'e', strtolower(trim((string)$t))); }
function nbJours($dep, $ret): int { return ($dep && $ret) ? (int)floor((strtotime(substr($ret, 0, 10)) - strtotime(substr($dep, 0, 10))) / 86400) + 1 : 0; }
function slug(string $s): string
{
    $s = strtr(mb_strtolower($s), ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ç' => 'c']);
    return trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
}
/** Statut d'une réservation : [libellé, classe CSS]. */
function statut_info($s): array
{
    $k = typeKey($s);
    if (strpos($k, 'confirm') === 0) return ['Confirmé', 'ok'];
    if (strpos($k, 'annul') === 0)   return ['Annulé', 'ko'];
    return ['En attente', 'wait'];
}
/** Zone image d'une offre : photo locale, photo en ligne, illustration, sinon dégradé avec le nom du lieu. */
function visuel($ville, $nom, $type): string
{
    $s = slug((string)$ville);
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        if (is_file(PUBLIC_PATH . "/img/destinations/$s.$ext")) { return '<img src="' . e(asset("img/destinations/$s.$ext")) . '" alt="' . e($nom) . '" loading="lazy">'; }
    }
    if (isset(IMAGES[$ville])) { return '<img src="' . e(IMAGES[$ville]) . '" alt="' . e($nom) . '" loading="lazy">'; }
    if (is_file(PUBLIC_PATH . "/img/destinations/$s.svg")) { return '<img src="' . e(asset("img/destinations/$s.svg")) . '" alt="' . e($nom) . '" loading="lazy">'; }
    $g = ['voyage' => '#1800ad,#80b1f2', 'vol' => '#0f172a,#3b82f6', 'hebergement' => '#6d28d9,#c4b5fd', 'activite' => '#0f766e,#5eead4'][typeKey($type)] ?? '#1800ad,#80b1f2';
    return '<div style="display:flex;align-items:center;justify-content:center;width:100%;height:100%;min-height:190px;padding:16px;text-align:center;color:#fff;font-weight:700;font-size:22px;background:linear-gradient(160deg,' . $g . ')">' . e($ville ?: $nom) . '</div>';
}
/** Ligne descriptive d'une prestation (dates, compagnie, lieu...). */
function quand_prestation(array $l, string $t): string
{
    if ($t === 'voyage')      return 'Du ' . dfr(strtotime($l['date_depart'])) . ' au ' . dfr(strtotime($l['date_retour']));
    if ($t === 'vol')         return dfr(strtotime($l['depart'])) . ' · ' . date('H\hi', strtotime($l['depart'])) . ' → ' . date('H\hi', strtotime($l['arrivee'])) . ' · ' . $l['compagnie'] . ' · ' . $l['classe'];
    if ($t === 'hebergement') return $l['nom_etablissement'] . ' · ' . rtrim(rtrim((string)$l['etoiles'], '0'), '.') . '★';
    return $l['lieu'] . ' · ' . dfr(strtotime($l['creneau'])) . ' à ' . date('H\hi', strtotime($l['creneau']));
}

/* ---------- Session, sécurité ---------- */
function csrf_token(): string { if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); } return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): bool   { return hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? '')); }
function flash(string $message): void { $_SESSION['flash'] = $message; }
function take_flash(): string { $m = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']); return $m; }
/** Utilisateur connecté (ou null) : id, nom, prénom, e-mail et rôle (client / admin). */
function auth_user(): ?array
{
    if (!isset($_SESSION['user_id'])) { return null; }
    return ['id' => $_SESSION['user_id'], 'nom' => $_SESSION['user_nom'] ?? '', 'prenom' => $_SESSION['user_prenom'] ?? '',
            'email' => $_SESSION['user_email'] ?? '', 'role' => $_SESSION['user_role'] ?? 'client'];
}