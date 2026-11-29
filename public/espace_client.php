<?php
session_start();

// Accès réservé aux clients connectés
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }
if (($_SESSION['user_role'] ?? '') === 'admin') { header('Location: accueil_admin.php'); exit(); }

/* ---------- CONFIGURATION (comme login.php) ---------- */
$db_host = 'localhost'; $db_port = '3306'; $db_name = 'clickgo'; $db_user = 'root'; $db_pass = '';

const MOIS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function eur($n) { $n = (float)$n; return number_format($n, fmod($n, 1) ? 2 : 0, ',', "\u{202F}") . ' €'; }
function dfr($ts) { return date('j', $ts) . ' ' . MOIS[date('n', $ts) - 1] . ' ' . date('Y', $ts); }
function norm($s) { return str_replace(['é', 'è', 'ê'], 'e', strtolower(trim((string)$s))); }
function statut($s) {
    $k = norm($s);
    if (strpos($k, 'confirm') === 0) return ['Confirmé', 'ok'];
    if (strpos($k, 'annul') === 0)   return ['Annulé', 'ko'];
    return ['En attente', 'wait'];
}

$idc    = $_SESSION['user_id'];
$prenom = $_SESSION['user_prenom'] ?? '';
$nomCli = $_SESSION['user_nom'] ?? '';
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);

$resas = []; $profil = []; $voyageurs = []; $erreurDb = '';
$now = time(); $today = strtotime('today');

try {
    $pdo = new PDO("mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

    // Annulation d'une réservation (POST + jeton CSRF, uniquement ses propres réservations)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'annuler') {
        if (hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            $st = $pdo->prepare("UPDATE reservation SET statut = 'Annulee' WHERE idreservation = :r AND idclient = :c AND statut <> 'Annulee'");
            $st->execute(['r' => $_POST['idreservation'] ?? '', 'c' => $idc]);
            $_SESSION['flash'] = $st->rowCount() ? "Votre réservation a bien été annulée." : "Annulation impossible.";
        }
        header('Location: espace_client.php#reservations'); exit();
    }

    // Confirmation d'une réservation, ajout / suppression d'un voyageur
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['confirmer', 'ajouter_voyageur', 'supprimer_voyageur'], true)) {
        $act = $_POST['action']; $retour = 'reservations';
        if (hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            if ($act === 'confirmer') {
                $pdo->beginTransaction();
                $st = $pdo->prepare("UPDATE paiement p JOIN reservation r ON r.idpaiement = p.idpaiement
                    SET p.statut = 'Paye', p.date_paiement = NOW()
                    WHERE r.idreservation = :r AND r.idclient = :c AND r.statut = 'En attente'");
                $st->execute(['r' => $_POST['idreservation'] ?? '', 'c' => $idc]);
                $st = $pdo->prepare("UPDATE reservation SET statut = 'Confirmee' WHERE idreservation = :r AND idclient = :c AND statut = 'En attente'");
                $st->execute(['r' => $_POST['idreservation'] ?? '', 'c' => $idc]);
                $pdo->commit();
                if ($st->rowCount()) { $_SESSION['flash'] = "Réservation confirmée : vos documents de voyage et votre facture sont disponibles."; $retour = 'documents'; }
                else { $_SESSION['flash'] = "Confirmation impossible."; }
            } elseif ($act === 'ajouter_voyageur') {
                $vp = trim((string)($_POST['prenom'] ?? '')); $vn = trim((string)($_POST['nom'] ?? '')); $vd = (string)($_POST['naissance'] ?? '');
                $dOk = preg_match('/^\d{4}-\d{2}-\d{2}$/', $vd) && strtotime($vd) && $vd <= date('Y-m-d');
                $nb = $pdo->prepare("SELECT COUNT(*) FROM voyageur WHERE idclient = :c"); $nb->execute(['c' => $idc]);
                if ($vp === '' || $vn === '' || mb_strlen($vp) > 50 || mb_strlen($vn) > 50 || !$dOk) { $_SESSION['flash'] = "Veuillez renseigner un prénom, un nom et une date de naissance valides."; }
                elseif ((int)$nb->fetchColumn() >= 20) { $_SESSION['flash'] = "Vous avez atteint la limite de 20 voyageurs."; }
                else {
                    $nid = 'V' . str_pad((string)((int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(idvoyageur, 2) AS UNSIGNED)), 0) FROM voyageur")->fetchColumn() + 1), 3, '0', STR_PAD_LEFT);
                    $pdo->prepare("INSERT INTO voyageur (idvoyageur, idclient, prenom, nom, date_naissance) VALUES (?, ?, ?, ?, ?)")->execute([$nid, $idc, $vp, $vn, $vd]);
                    $_SESSION['flash'] = "Voyageur enregistré.";
                }
                $retour = 'voyageurs';
            } else {
                $pdo->prepare("DELETE FROM voyageur WHERE idvoyageur = ? AND idclient = ?")->execute([$_POST['idvoyageur'] ?? '', $idc]);
                $_SESSION['flash'] = "Voyageur supprimé."; $retour = 'voyageurs';
            }
        }
        header('Location: espace_client.php#' . $retour); exit();
    }

    $st = $pdo->prepare("SELECT nom, prenom, email, telephone, preferences FROM client WHERE idclient = :id");
    $st->execute(['id' => $idc]);
    $profil = $st->fetch() ?: [];

    $st = $pdo->prepare("SELECT r.*,
            p.statut AS pstatut, p.reference_paiement AS pref, p.date_paiement AS pdate,
            d.typedocument, d.dategeneration, d.fichier
        FROM reservation r
        LEFT JOIN paiement p ON p.idpaiement = r.idpaiement
        LEFT JOIN document d ON d.iddocument = r.iddocument
        WHERE r.idclient = :id ORDER BY r.datereservation DESC");
    $st->execute(['id' => $idc]);
    foreach ($st->fetchAll() as $row) { $resas[(string)$row['idreservation']] = $row + ['pres' => []]; }

    try {
        $st = $pdo->prepare("SELECT idvoyageur, prenom, nom, date_naissance FROM voyageur WHERE idclient = :id ORDER BY nom, prenom");
        $st->execute(['id' => $idc]);
        $voyageurs = $st->fetchAll();
    } catch (PDOException $ex) { error_log('Voyageurs : ' . $ex->getMessage()); }

    if ($resas) {
        $ids = array_map('strval', array_keys($resas));
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT c.idreservation, pr.nom, pr.typeprestation AS type, de.ville, de.pays,
                v.compagnie, v.depart, v.arrivee, v.classe,
                vy.date_depart, vy.date_retour, vy.nombre_voyageurs, vy.programme,
                a.lieu, a.creneau, h.nom_etablissement
            FROM `concernée` c
            JOIN prestation pr ON pr.idprestation = c.idprestation
            LEFT JOIN destination de ON de.iddestination = pr.iddestination
            LEFT JOIN vol v ON v.idprestation = pr.idprestation
            LEFT JOIN voyage vy ON vy.idprestation = pr.idprestation
            LEFT JOIN activite a ON a.idprestation = pr.idprestation
            LEFT JOIN hebergement h ON h.idprestation = pr.idprestation
            WHERE c.idreservation IN ($in)");
        $st->execute($ids);
        foreach ($st->fetchAll() as $p) { $resas[(string)$p['idreservation']]['pres'][] = $p; }
    }
} catch (PDOException $ex) {
    error_log('Espace client : ' . $ex->getMessage());
    $erreurDb = "Impossible de charger vos données pour le moment.";
}

/* ---------- Calculs d'affichage ---------- */
$prio   = ['voyage' => 4, 'vol' => 3, 'hebergement' => 2, 'activite' => 1];
$labels = ['voyage' => 'Voyage tout prêt', 'vol' => 'Vol', 'hebergement' => 'Hébergement', 'activite' => 'Activité'];
$icons  = ['voyage' => 'fa-umbrella-beach', 'vol' => 'fa-plane-departure', 'hebergement' => 'fa-hotel', 'activite' => 'fa-ticket'];
$carnets = []; $docs = []; $enAttente = [];
$nextId = null; $nextStart = null;
$nbAvenir = 0; $totalSolde = 0;

foreach ($resas as $id => &$r) {
    $main = null; $starts = []; $ends = []; $types = []; $steps = []; $pills = []; $nbAct = 0; $voy = 0; $prog = '';
    foreach ($r['pres'] as $p) {
        $t = norm($p['type']);
        $types[$t] = true;
        if (!$main || ($prio[$t] ?? 0) > ($prio[$main['t']] ?? 0)) { $main = $p + ['t' => $t]; }
        $s = $p['date_depart'] ?: ($p['depart'] ?: $p['creneau']);
        $f = $p['date_retour'] ?: ($p['arrivee'] ?: $p['creneau']);
        if ($s) $starts[] = strtotime($s);
        if ($f) $ends[] = strtotime($f);
        if ($t === 'activite') $nbAct++;
        if ($t === 'voyage')   { $voy = (int)$p['nombre_voyageurs']; $prog = (string)$p['programme']; }
        if ($t === 'vol')         $pills[] = 'Vol · ' . $p['compagnie'] . ' · ' . $p['classe'];
        if ($t === 'hebergement') $pills[] = $p['nom_etablissement'] ?: $p['nom'];
        $detail = $t === 'vol' ? $p['compagnie'] . ' · ' . $p['classe']
                : ($t === 'activite' ? $p['lieu']
                : ($t === 'hebergement' ? $p['nom_etablissement']
                : ($voy ? $voy . ' voyageurs' : '')));
        $steps[] = ['ts' => $s ? strtotime($s) : 0, 't' => $t, 'nom' => $p['nom'], 'detail' => (string)$detail,
                    'quand' => $s ? dfr(strtotime($s)) . ' · ' . date('H\hi', strtotime($s)) : 'Date à confirmer'];
    }
    usort($steps, function ($a, $b) { return $a['ts'] <=> $b['ts']; });

    $start = $starts ? min($starts) : null;
    $end   = $ends ? max($ends) : $start;
    $mt    = $main['t'] ?? 'voyage';
    if (isset($types['voyage'])) {
        $kind = 'Voyage tout prêt';
    } else {
        $kind = implode(' + ', array_map(function ($t) use ($labels) { return $labels[$t] ?? ucfirst($t); }, array_keys($types))) ?: 'Réservation';
    }
    if (count($types) === 1 && isset($types['vol'])) $kind = 'Vol seul';
    if ($nbAct) $pills[] = $nbAct . ' activité' . ($nbAct > 1 ? 's' : '');
    $nbv = (int)($r['nb_voyageurs'] ?? 0) ?: $voy;
    if ($nbv)   array_unshift($pills, $nbv . ' voyageur' . ($nbv > 1 ? 's' : ''));
    if (!empty($r['nb_nuits'])) $pills[] = (int)$r['nb_nuits'] . ' nuit' . ($r['nb_nuits'] > 1 ? 's' : '');

    [$sl, $sc] = statut($r['statut']);
    $paye  = in_array(norm($r['pstatut']), ['paye', 'payee'], true);
    $solde = ($sc === 'ko' || $paye) ? 0 : (float)$r['montant_total'];
    $upcoming = $sc !== 'ko' && ($end === null || $end >= $today);

    $jours = ($start && $start > $now) ? (int)ceil(($start - $now) / 86400) : 0;
    if (!$start)                  $badge = '';
    elseif ($start > $now)        $badge = $jours <= 1 ? 'Départ demain' : "Départ dans $jours jours";
    elseif ($end && $end >= $now) $badge = 'Voyage en cours';
    else                          $badge = 'Voyage terminé';

    $quand = $start ? ($end && $end != $start ? 'Du ' . dfr($start) . ' au ' . dfr($end) : 'Le ' . dfr($start))
                    : 'Réservé le ' . dfr(strtotime($r['datereservation']));
    $dest  = $main ? trim(($main['ville'] ?? '') . (!empty($main['pays']) ? ', ' . $main['pays'] : ''), ', ') : '';
    $title = $main ? $main['nom'] : 'Réservation ' . $id;

    $r += ['ref' => 'CG-' . $id, 'kind' => $kind, 'title' => $title, 'dest' => $dest, 'quand' => $quand, 'badge' => $badge,
           'pills' => $pills, 'theme' => $mt, 'icon' => $icons[$mt] ?? 'fa-suitcase-rolling', 'sl' => $sl, 'sc' => $sc,
           'solde' => $solde, 'paye' => $paye, 'upcoming' => $upcoming, 'start' => $start, 'types' => $types,
           'jours' => $jours, 'dres' => strtotime($r['datereservation'])];
    $carnets[$id] = ['titre' => $title, 'ref' => 'CG-' . $id, 'dest' => $dest, 'quand' => $quand, 'steps' => $steps, 'programme' => $prog];

    if ($sc === 'ok') {
        $dd = strtotime($r['pdate'] ?: $r['datereservation']);
        $docs[] = ['type' => 'Facture Click & Go', 'ref' => 'CG-' . $id, 'url' => 'document.php?id=' . urlencode($id) . '&type=facture', 'date' => $dd];
        $docs[] = ['type' => 'Billets et vouchers', 'ref' => 'CG-' . $id, 'url' => 'document.php?id=' . urlencode($id) . '&type=billet', 'date' => $dd];
    } elseif ($sc === 'wait') { $enAttente[] = 'CG-' . $id; }
    if ($upcoming) {
        $nbAvenir++;
        $totalSolde += $solde;
        if ($start && $end >= $now && ($nextId === null || $start < $nextStart)) { $nextId = $id; $nextStart = $start; }
    }
}
unset($r);
$next = $nextId !== null ? $resas[$nextId] : null;

usort($docs, function ($a, $b) { return $b['date'] <=> $a['date']; });
uasort($resas, function ($a, $b) {
    if ($a['upcoming'] !== $b['upcoming']) return $b['upcoming'] <=> $a['upcoming'];
    if ($a['upcoming'] && $a['sc'] !== $b['sc']) return $a['sc'] === 'wait' ? -1 : ($b['sc'] === 'wait' ? 1 : 0);
    return $a['upcoming'] ? (($a['start'] ?? PHP_INT_MAX) <=> ($b['start'] ?? PHP_INT_MAX)) : ($b['dres'] <=> $a['dres']);
});
$initiales = mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nomCli, 0, 1));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Click &amp; Go - Mon espace</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
<style>
:root{--b:#1800ad;--bc:#80b1f2;--ink:#1e1b4b;--mut:#64748b;--bg:#f4f6fc;--line:#e6e9f5;--card:#fff}
*{margin:0;padding:0;box-sizing:border-box;font-family:'DM Sans',sans-serif}
[hidden]{display:none!important}
body{background:var(--bg);color:var(--ink);min-height:100vh}
a{color:inherit}
.top{position:sticky;top:0;z-index:20;background:rgba(255,255,255,.85);backdrop-filter:blur(12px);border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;gap:20px;padding:12px 4vw}
.top img{height:38px;display:block}
.top nav{display:flex;gap:26px;font-size:14px;font-weight:500}
.top nav a{text-decoration:none;color:var(--ink);opacity:.8;transition:.2s}.top nav a:hover{opacity:1;color:var(--b)}
.me{display:flex;align-items:center;gap:10px;font-weight:700;font-size:14px}
.av{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--b),var(--bc));color:#fff;display:grid;place-items:center;font-size:13px}
.layout{display:grid;grid-template-columns:250px 1fr;gap:28px;max-width:1240px;margin:28px auto;padding:0 4vw}
.side{position:sticky;top:84px;align-self:start;background:var(--card);border:1px solid var(--line);border-radius:20px;padding:10px;display:flex;flex-direction:column;gap:2px}
.side button,.side a{display:flex;align-items:center;gap:12px;width:100%;padding:12px 14px;border:0;background:none;border-radius:12px;font-size:14px;font-weight:500;color:var(--ink);cursor:pointer;text-decoration:none;text-align:left;transition:.2s}
.side button:hover,.side a:hover{background:#eef2ff}
.side button.on{background:#dfe8fb;font-weight:700;color:var(--b)}
.side i{width:18px;text-align:center;color:var(--b)}
.side .out{color:var(--mut);margin-top:6px}
h1{font-family:'Playfair Display',serif;font-weight:600}
.hero{position:relative;overflow:hidden;border-radius:26px;padding:34px;color:#fff;background:linear-gradient(135deg,#1800ad 0%,#4b2fe0 55%,#80b1f2 120%);box-shadow:0 24px 50px rgba(24,0,173,.25);display:grid;grid-template-columns:1.4fr 1fr;gap:26px;align-items:center}
.hero:before,.hero:after{content:"";position:absolute;border-radius:50%;background:rgba(255,255,255,.08)}
.hero:before{width:320px;height:320px;right:-80px;top:-120px}.hero:after{width:200px;height:200px;left:38%;bottom:-110px}
.hero>*{position:relative;z-index:1}
.hero small{opacity:.8;font-size:13px;letter-spacing:.4px}
.hero h1{font-size:34px;margin:6px 0 4px;line-height:1.15}
.hero p{opacity:.85;font-size:14px}
.route{display:flex;align-items:center;gap:10px;margin:20px 0 14px;font-size:13px;font-weight:700}
.route .ln{flex:1;border-top:2px dashed rgba(255,255,255,.5);position:relative;height:0}
.route .ln i{position:absolute;top:-10px;left:0;font-size:18px;animation:fly 4.5s ease-in-out infinite}
@keyframes fly{0%{left:0;opacity:0}12%{opacity:1}88%{opacity:1}100%{left:calc(100% - 18px);opacity:0}}
.bar{height:8px;background:rgba(255,255,255,.22);border-radius:8px;overflow:hidden}.bar i{display:block;height:100%;background:#fff;border-radius:8px;width:0;transition:width 1.4s cubic-bezier(.2,.8,.2,1)}
.cd{background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.25);backdrop-filter:blur(8px);border-radius:22px;padding:22px;text-align:center}
.cd b{display:block;font-size:64px;line-height:1;font-weight:700}.cd span{font-size:13px;opacity:.85}
.btnw{display:inline-block;margin-top:14px;background:#fff;color:var(--b);font-weight:700;font-size:13px;padding:10px 18px;border-radius:30px;border:0;cursor:pointer;text-decoration:none;transition:.2s}.btnw:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,0,0,.2)}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin:18px 0 8px}
.stat{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:18px 20px;display:flex;align-items:center;gap:14px}
.stat .ic{width:44px;height:44px;border-radius:14px;display:grid;place-items:center;background:#eaf0ff;color:var(--b);font-size:18px}
.stat b{font-size:24px;display:block;line-height:1.1}.stat span{font-size:12px;color:var(--mut)}
.panel{margin-top:24px}
.phead{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:18px}
.phead h2{font-family:'Playfair Display',serif;font-size:30px;font-weight:600}
.tabs{display:flex;gap:8px}.tabs button{padding:9px 18px;border-radius:10px;border:1px solid var(--line);background:#fff;font-weight:500;font-size:13px;cursor:pointer;transition:.2s}
.tabs button.on{background:#12104a;color:#fff;border-color:#12104a}
.resa{display:grid;grid-template-columns:230px 1fr;background:var(--card);border:1px solid var(--line);border-radius:22px;overflow:hidden;margin-bottom:18px;transition:transform .25s,box-shadow .25s}
.resa:hover{transform:translateY(-4px);box-shadow:0 18px 40px rgba(24,0,173,.12)}
.photo{position:relative;min-height:190px;color:#fff;padding:14px;display:flex;align-items:flex-end;font-size:13px;font-weight:700;overflow:hidden}
.photo .big{position:absolute;right:-14px;top:14px;font-size:96px;opacity:.22;transform:rotate(-12deg);transition:transform .5s}
.resa:hover .photo .big{transform:rotate(0) scale(1.1)}
.th-voyage{background:linear-gradient(160deg,#1800ad,#80b1f2)}.th-vol{background:linear-gradient(160deg,#0f172a,#3b82f6)}
.th-hebergement{background:linear-gradient(160deg,#6d28d9,#c4b5fd)}.th-activite{background:linear-gradient(160deg,#0f766e,#5eead4)}
.body{padding:20px 24px}.row1{display:flex;justify-content:space-between;align-items:center;gap:10px}
.kind{font-size:12px;font-weight:700;color:var(--b)}
.chip{font-size:12px;font-weight:700;padding:5px 12px;border-radius:8px}.chip.ok{background:#dcfce7;color:#166534}.chip.wait{background:#fef3c7;color:#92400e}.chip.ko{background:#fee2e2;color:#991b1b}
.body h3{font-size:20px;margin:8px 0 4px}.meta{color:var(--mut);font-size:13.5px}.meta b{color:var(--ink)}
.pills{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0 16px}.pill{background:#eef2ff;padding:6px 12px;border-radius:8px;font-size:12.5px}.pill.due{background:#ffedd5;color:#9a3412;font-weight:700}
.acts{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.b{padding:10px 16px;border-radius:10px;font-size:13px;font-weight:500;cursor:pointer;border:1px solid #cfd6ea;background:#fff;color:var(--ink);transition:.2s;text-decoration:none;display:inline-block}.b:hover{border-color:var(--b);color:var(--b)}
.b.p{background:var(--b);border-color:var(--b);color:#fff;font-weight:700}.b.p:hover{background:#2a14d4;color:#fff}
.b.l{border:0;background:none;color:#9a3412;text-decoration:underline}
.box{background:var(--card);border:1px solid var(--line);border-radius:20px;padding:6px 24px}
.li{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:16px 0;border-bottom:1px solid var(--line);font-size:14px}.li:last-child{border:0}
.li a{color:var(--b);font-weight:500}.li small{color:var(--mut);display:block;font-size:12px;margin-top:2px}
.empty{text-align:center;padding:46px 20px;background:var(--card);border:1px dashed #c9d2ee;border-radius:22px;color:var(--mut)}
.empty i{font-size:38px;color:var(--bc);display:block;margin-bottom:12px}.empty h3{color:var(--ink);margin-bottom:10px}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:16px}.kv{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:16px 18px}.kv span{font-size:12px;color:var(--mut)}.kv b{display:block;margin-top:3px}
details{border-bottom:1px solid var(--line);padding:14px 0}details:last-child{border:0}summary{cursor:pointer;font-weight:700;font-size:14px}details p{color:var(--mut);font-size:13.5px;margin-top:8px;line-height:1.6}
dialog{border:0;border-radius:24px;padding:0;width:min(560px,92vw);box-shadow:0 30px 80px rgba(18,16,74,.35)}dialog::backdrop{background:rgba(18,16,74,.5);backdrop-filter:blur(3px)}
.dh{background:linear-gradient(135deg,#1800ad,#4b2fe0);color:#fff;padding:24px 26px}.dh h3{font-size:21px}.dh p{opacity:.85;font-size:13px;margin-top:4px}
.dbody{padding:22px 26px;max-height:55vh;overflow:auto;font-size:14px}.dfoot{padding:0 26px 24px;display:flex;gap:10px;justify-content:flex-end}
.tl{position:relative;padding-left:26px}.tl:before{content:"";position:absolute;left:8px;top:6px;bottom:6px;border-left:2px dashed #c9d2ee}
.st{position:relative;margin-bottom:18px}.st:before{content:"";position:absolute;left:-24px;top:4px;width:12px;height:12px;border-radius:50%;background:var(--b);box-shadow:0 0 0 4px #dfe8fb}
.st b{font-size:14px}.st small{display:block;color:var(--mut);font-size:12.5px;margin-top:2px}
.prog{background:#f4f6fc;border-radius:14px;padding:14px 16px;font-size:13px;color:var(--mut);line-height:1.6;margin-top:6px}
#toast{position:fixed;left:50%;bottom:28px;transform:translate(-50%,30px);background:#12104a;color:#fff;padding:13px 22px;border-radius:30px;font-size:14px;opacity:0;pointer-events:none;transition:.35s;z-index:50;box-shadow:0 14px 30px rgba(0,0,0,.25);max-width:90vw;text-align:center}#toast.on{opacity:1;transform:translate(-50%,0)}
.rv{opacity:0;transform:translateY(16px);transition:opacity .5s ease var(--d,0ms),transform .5s ease var(--d,0ms)}.rv.in{opacity:1;transform:none}
.fv{display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:10px;margin-bottom:18px}.fv input{padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:12px;font-size:14px;background:#fff;width:100%}.lock{color:var(--mut)}.lock i{color:#b45309}
@media(max-width:900px){.fv{grid-template-columns:1fr}.layout{grid-template-columns:1fr}.side{position:static;flex-direction:row;overflow-x:auto}.side button,.side a{white-space:nowrap;width:auto}.side .out{margin:0}.top nav{display:none}.hero{grid-template-columns:1fr}.stats{grid-template-columns:1fr}.resa{grid-template-columns:1fr}.photo{min-height:120px}.grid2{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}.rv{opacity:1;transform:none}}
</style>
</head>
<body>

<header class="top">
  <a href="index.php"><img src="img/logo.jpg" alt="Click &amp; Go"></a>
  <nav>
    <a href="offres.php?categorie=vols">Vols</a><a href="offres.php?categorie=hebergements">Hébergements</a>
    <a href="offres.php?categorie=voyages">Voyages tout prêts</a><a href="offres.php?categorie=activites">Activités</a>
  </nav>
  <div class="me"><span>Bonjour <?= e($prenom) ?></span><span class="av"><?= e($initiales) ?></span></div>
</header>

<div class="layout">
  <aside class="side">
    <button data-go="reservations" class="on"><i class="fa-solid fa-suitcase-rolling"></i>Mes réservations</button>
    <button data-go="documents"><i class="fa-solid fa-file-lines"></i>Documents de voyage</button>
    <button data-go="voyageurs"><i class="fa-solid fa-users"></i>Voyageurs enregistrés</button>
    <button data-go="paiements"><i class="fa-solid fa-credit-card"></i>Paiements et factures</button>
    <button data-go="profil"><i class="fa-solid fa-user"></i>Mon profil</button>
    <button data-go="aide"><i class="fa-solid fa-headset"></i>Aide et contact</button>
    <a class="out" href="deconnexion.php"><i class="fa-solid fa-right-from-bracket"></i>Se déconnecter</a>
  </aside>

  <main>
    <?php if ($erreurDb): ?><div class="empty"><i class="fa-solid fa-triangle-exclamation"></i><h3><?= e($erreurDb) ?></h3>Réessayez dans un instant.</div><?php endif; ?>

    <section class="hero rv">
      <div>
        <?php if ($next): ?>
          <small>VOTRE PROCHAIN VOYAGE</small>
          <h1><?= e($next['title']) ?></h1>
          <p><?= e($next['dest']) ?> · <?= e($next['quand']) ?></p>
          <div class="route"><span>Paris</span><div class="ln"><i class="fa-solid fa-plane"></i></div><span><?= e(explode(',', $next['dest'])[0] ?: 'Destination') ?></span></div>
          <?php $pct = $next['start'] > $next['dres'] ? max(4, min(100, round(($now - $next['dres']) / ($next['start'] - $next['dres']) * 100))) : 100; ?>
          <div class="bar"><i data-w="<?= (int)$pct ?>"></i></div>
          <button class="btnw" data-carnet="<?= e($nextId) ?>">Ouvrir le carnet de voyage</button>
        <?php else: ?>
          <small>BIENVENUE</small>
          <h1>Prêt pour votre prochaine aventure, <?= e($prenom) ?> ?</h1>
          <p>Vols, hébergements et activités : tout se réserve en un clic.</p>
          <a class="btnw" href="offres.php">Explorer les offres</a>
        <?php endif; ?>
      </div>
      <div class="cd">
        <?php if ($next && $next['jours'] > 0): ?><b data-count="<?= (int)$next['jours'] ?>">0</b><span>jour<?= $next['jours'] > 1 ? 's' : '' ?> avant le départ</span>
        <?php elseif ($next): ?><b><i class="fa-solid fa-earth-europe"></i></b><span>Voyage en cours, bon séjour !</span>
        <?php else: ?><b><i class="fa-solid fa-compass"></i></b><span>Aucun départ prévu</span><?php endif; ?>
      </div>
    </section>

    <div class="stats">
      <div class="stat rv"><div class="ic"><i class="fa-solid fa-plane-up"></i></div><div><b data-count="<?= $nbAvenir ?>">0</b><span>voyage<?= $nbAvenir > 1 ? 's' : '' ?> à venir</span></div></div>
      <div class="stat rv"><div class="ic"><i class="fa-solid fa-file-circle-check"></i></div><div><b data-count="<?= count($docs) ?>">0</b><span>document<?= count($docs) > 1 ? 's' : '' ?> disponible<?= count($docs) > 1 ? 's' : '' ?></span></div></div>
      <div class="stat rv"><div class="ic"><i class="fa-solid fa-wallet"></i></div><div><b><?= e(eur($totalSolde)) ?></b><span>solde restant à payer</span></div></div>
    </div>

    <section class="panel" id="p-reservations">
      <div class="phead"><h2>Mes réservations</h2>
        <div class="tabs"><button data-tab="avenir" class="on">À venir</button><button data-tab="passe">Passées</button></div></div>
      <?php foreach ($resas as $id => $r): ?>
      <article class="resa rv" data-when="<?= $r['upcoming'] ? 'avenir' : 'passe' ?>">
        <div class="photo th-<?= e($r['theme']) ?>"><i class="fa-solid <?= e($r['icon']) ?> big"></i><span><i class="fa-solid fa-location-dot"></i> <?= e($r['dest'] ?: 'Destination à confirmer') ?></span></div>
        <div class="body">
          <div class="row1"><span class="kind"><?= e($r['kind']) ?> · <?= e($r['ref']) ?></span><span class="chip <?= e($r['sc']) ?>"><?= e($r['sl']) ?></span></div>
          <h3><?= e($r['title']) ?></h3>
          <p class="meta"><?= e($r['quand']) ?><?= $r['badge'] && $r['sc'] !== 'ko' ? ' · <b>' . e($r['badge']) . '</b>' : '' ?></p>
          <div class="pills">
            <?php foreach ($r['pills'] as $pl): ?><span class="pill"><?= e($pl) ?></span><?php endforeach; ?>
            <?php if ($r['solde'] > 0): ?><span class="pill due">Solde à payer : <?= e(eur($r['solde'])) ?></span><?php elseif ($r['paye'] && $r['sc'] !== 'ko'): ?><span class="pill">Payé · <?= e(eur($r['montant_total'])) ?></span><?php endif; ?>
          </div>
          <div class="acts">
            <?php if ($r['sc'] === 'wait'): ?><button class="b p" data-confirmer="<?= e($id) ?>" data-ref="<?= e($r['ref']) ?>" data-montant="<?= e(eur($r['montant_total'])) ?>">Confirmer ma réservation</button><?php endif; ?>
            <button class="b<?= $r['sc'] === 'wait' ? '' : ' p' ?>" data-carnet="<?= e($id) ?>">Carnet de voyage</button>
            <?php if ($r['sc'] === 'ok'): ?><button class="b" data-go="documents">Documents et facture</button><?php endif; ?>
            <?php if ($r['upcoming']): ?>
              <?php if (isset($r['types']['voyage'])): ?><button class="b" data-soon>Ajouter une activité</button><?php endif; ?>
              <button class="b" data-soon>Modifier</button>
              <button class="b l" data-annuler="<?= e($id) ?>" data-ref="<?= e($r['ref']) ?>">Annuler</button>
            <?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
      <div class="empty" id="vide" hidden><i class="fa-solid fa-suitcase-rolling"></i><h3>Rien à afficher ici pour le moment</h3><a class="b p" href="offres.php">Réserver un voyage</a></div>

      <div class="phead" style="margin-top:30px"><h2 style="font-size:22px">Documents récents</h2></div>
      <div class="box rv">
        <?php foreach (array_slice($docs, 0, 3) as $d): ?>
          <div class="li"><span><?= e($d['type']) ?> – <?= e($d['ref']) ?></span><a href="<?= e($d['url']) ?>" target="_blank">Ouvrir</a></div>
        <?php endforeach; ?>
        <?php if (!$docs): ?><div class="li"><span>Aucun document pour le moment.</span></div><?php endif; ?>
      </div>
    </section>

    <section class="panel" id="p-documents" hidden>
      <div class="phead"><h2>Documents de voyage</h2></div>
      <div class="box">
        <?php foreach ($docs as $d): ?>
          <div class="li"><span><i class="fa-solid fa-file-pdf" style="color:var(--b)"></i> <?= e($d['type']) ?> – <?= e($d['ref']) ?><small>Disponible depuis le <?= e(dfr($d['date'])) ?> · à imprimer ou enregistrer en PDF</small></span><a href="<?= e($d['url']) ?>" target="_blank">Ouvrir</a></div>
        <?php endforeach; ?>
        <?php foreach ($enAttente as $ref): ?><div class="li lock"><span><i class="fa-solid fa-lock"></i> Billets, vouchers et facture – <?= e($ref) ?><small>Disponibles après la confirmation de la réservation</small></span></div><?php endforeach; ?>
        <?php if (!$docs && !$enAttente): ?><div class="li"><span>Vos billets, vouchers et factures apparaîtront ici.</span></div><?php endif; ?>
      </div>
    </section>

    <section class="panel" id="p-voyageurs" hidden>
      <div class="phead"><h2>Voyageurs enregistrés</h2></div>
      <form method="POST" action="espace_client.php" class="fv">
        <input type="hidden" name="action" value="ajouter_voyageur"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <input name="prenom" placeholder="Prénom" maxlength="50" required><input name="nom" placeholder="Nom" maxlength="50" required>
        <input type="date" name="naissance" max="<?= date('Y-m-d') ?>" required><button class="b p" type="submit">Ajouter</button>
      </form>
      <div class="box">
        <?php foreach ($voyageurs as $vo): $age = (int)date_diff(date_create($vo['date_naissance']), date_create('today'))->y; ?>
          <div class="li"><span><i class="fa-solid fa-user" style="color:var(--b)"></i> <b><?= e($vo['prenom'] . ' ' . $vo['nom']) ?></b><small>Né(e) le <?= e(dfr(strtotime($vo['date_naissance']))) ?> · <?= $age ?> ans · <?= $age < 12 ? 'enfant' : 'adulte' ?></small></span>
            <form method="POST" action="espace_client.php"><input type="hidden" name="action" value="supprimer_voyageur"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="idvoyageur" value="<?= e($vo['idvoyageur']) ?>"><button class="b l" type="submit">Supprimer</button></form></div>
        <?php endforeach; ?>
        <?php if (!$voyageurs): ?><div class="li"><span>Aucun voyageur enregistré. Ajoutez vos proches pour préparer vos voyages.</span></div><?php endif; ?>
      </div>
    </section>

    <section class="panel" id="p-paiements" hidden>
      <div class="phead"><h2>Paiements et factures</h2></div>
      <div class="box">
        <?php foreach ($resas as $id => $r): if ($r['sc'] === 'ko') continue; ?>
          <div class="li"><span><b><?= e($r['ref']) ?></b> · <?= e($r['title']) ?><small>Réf. <?= e($r['pref'] ?: '—') ?><?= $r['pdate'] ? ' · ' . e(dfr(strtotime($r['pdate']))) : '' ?></small></span>
            <span><b><?= e(eur($r['montant_total'])) ?></b> <span class="chip <?= $r['paye'] ? 'ok' : 'wait' ?>"><?= $r['paye'] ? 'Payé' : 'À régler' ?></span></span></div>
        <?php endforeach; ?>
        <?php if (!$resas): ?><div class="li"><span>Aucun paiement pour le moment.</span></div><?php endif; ?>
      </div>
    </section>

    <section class="panel" id="p-profil" hidden>
      <div class="phead"><h2>Mon profil</h2></div>
      <div class="grid2">
        <div class="kv"><span>Prénom</span><b><?= e($profil['prenom'] ?? $prenom) ?></b></div>
        <div class="kv"><span>Nom</span><b><?= e($profil['nom'] ?? $nomCli) ?></b></div>
        <div class="kv"><span>E-mail</span><b><?= e($profil['email'] ?? ($_SESSION['user_email'] ?? '')) ?></b></div>
        <div class="kv"><span>Téléphone</span><b><?= e(($profil['telephone'] ?? '') ?: '—') ?></b></div>
        <div class="kv"><span>Préférences de voyage</span><b><?= e(($profil['preferences'] ?? '') ?: '—') ?></b></div>
        <div class="kv"><span>Identifiant client</span><b><?= e($idc) ?></b></div>
      </div>
    </section>

    <section class="panel" id="p-aide" hidden>
      <div class="phead"><h2>Aide et contact</h2><a class="b p" href="a-propos.php">Contacter l'agence</a></div>
      <div class="box">
        <details><summary>Où trouver mes billets et ma facture ?</summary><p>Dans « Documents de voyage » : chaque document est téléchargeable dès sa génération.</p></details>
        <details><summary>Comment modifier ou ajouter une activité à mon voyage ?</summary><p>Contactez un conseiller depuis la page « À propos et contact » en indiquant votre référence de réservation (CG-…).</p></details>
        <details><summary>Comment annuler une réservation ?</summary><p>Dans « Mes réservations », cliquez sur « Annuler » sous la réservation concernée et confirmez.</p></details>
      </div>
    </section>
  </main>
</div>

<dialog id="carnet">
  <div class="dh"><h3 id="c-titre"></h3><p id="c-sous"></p></div>
  <div class="dbody"><div class="tl" id="c-steps"></div><div class="prog" id="c-prog" hidden></div></div>
  <div class="dfoot"><button class="b p" data-close>Fermer</button></div>
</dialog>

<dialog id="annul">
  <form method="POST" action="espace_client.php">
    <div class="dh"><h3>Annuler cette réservation ?</h3><p id="a-ref"></p></div>
    <div class="dbody">Cette action est définitive. Votre réservation passera au statut « Annulé ».</div>
    <input type="hidden" name="action" value="annuler"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="idreservation" id="a-id">
    <div class="dfoot"><button type="button" class="b" data-close>Garder ma réservation</button><button type="submit" class="b p" style="background:#b91c1c;border-color:#b91c1c">Oui, annuler</button></div>
  </form>
</dialog>

<dialog id="confirm">
  <form method="POST" action="espace_client.php">
    <div class="dh"><h3>Confirmer cette réservation ?</h3><p id="cf-ref"></p></div>
    <div class="dbody">Montant : <b id="cf-montant"></b>. Une fois confirmée, votre facture, vos billets et vos vouchers sont disponibles dans « Documents de voyage ».<br><small style="color:var(--mut)">Démonstration : le paiement est enregistré sans prélèvement réel.</small></div>
    <input type="hidden" name="action" value="confirmer"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="idreservation" id="cf-id">
    <div class="dfoot"><button type="button" class="b" data-close>Plus tard</button><button type="submit" class="b p">Confirmer</button></div>
  </form>
</dialog>

<div id="toast" data-flash="<?= e($flash) ?>"></div>

<script>
const CARNETS = <?= json_encode($carnets, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const calme = matchMedia('(prefers-reduced-motion: reduce)').matches;
const PANELS = ['reservations', 'documents', 'voyageurs', 'paiements', 'profil', 'aide'];

function toast(msg) { const t = $('#toast'); t.textContent = msg; t.classList.add('on'); clearTimeout(t._t); t._t = setTimeout(() => t.classList.remove('on'), 3200); }

function show(id) {
  if (!PANELS.includes(id)) id = 'reservations';
  $$('.panel').forEach(p => p.hidden = p.id !== 'p-' + id);
  $$('.side button[data-go]').forEach(b => b.classList.toggle('on', b.dataset.go === id));
  history.replaceState(null, '', '#' + id);
  if (scrollY > 200) scrollTo({ top: 0, behavior: calme ? 'auto' : 'smooth' });
}
$$('[data-go]').forEach(b => b.addEventListener('click', () => show(b.dataset.go)));
show(location.hash.slice(1));

function onglet(w) {
  let n = 0;
  $$('.resa').forEach(c => { const ok = c.dataset.when === w; c.hidden = !ok; if (ok) n++; });
  $$('[data-tab]').forEach(b => b.classList.toggle('on', b.dataset.tab === w));
  $('#vide').hidden = n > 0;
}
$$('[data-tab]').forEach(b => b.addEventListener('click', () => onglet(b.dataset.tab)));
onglet('avenir');

function carnet(id) {
  const c = CARNETS[id]; if (!c) return;
  $('#c-titre').textContent = c.titre;
  $('#c-sous').textContent = c.ref + (c.dest ? ' · ' + c.dest : '') + ' · ' + c.quand;
  const tl = $('#c-steps'); tl.replaceChildren();
  if (!c.steps.length) { tl.textContent = 'Le programme détaillé sera disponible prochainement.'; }
  c.steps.forEach(s => {
    const d = document.createElement('div'); d.className = 'st';
    const b = document.createElement('b'); b.textContent = s.nom;
    const q = document.createElement('small'); q.textContent = s.quand + (s.detail ? ' · ' + s.detail : '');
    d.append(b, q); tl.append(d);
  });
  const p = $('#c-prog'); p.hidden = !c.programme; p.textContent = c.programme;
  $('#carnet').showModal();
}
$$('[data-carnet]').forEach(b => b.addEventListener('click', () => carnet(b.dataset.carnet)));
$$('[data-annuler]').forEach(b => b.addEventListener('click', () => { $('#a-id').value = b.dataset.annuler; $('#a-ref').textContent = b.dataset.ref; $('#annul').showModal(); }));
$$('[data-confirmer]').forEach(b => b.addEventListener('click', () => { $('#cf-id').value = b.dataset.confirmer; $('#cf-ref').textContent = b.dataset.ref; $('#cf-montant').textContent = b.dataset.montant; $('#confirm').showModal(); }));
$$('[data-soon]').forEach(b => b.addEventListener('click', () => { toast('Pour modifier ce voyage, contactez un conseiller via « Aide et contact ».'); show('aide'); }));
$$('dialog').forEach(d => {
  d.addEventListener('click', e => { if (e.target === d) d.close(); });
  $$('[data-close]', d).forEach(b => b.addEventListener('click', () => d.close()));
});

$$('[data-count]').forEach(el => {
  const to = +el.dataset.count;
  if (calme || !to) { el.textContent = to; return; }
  const t0 = performance.now();
  (function step(t) { const k = Math.min(1, (t - t0) / 1100); el.textContent = Math.round(to * (1 - Math.pow(1 - k, 3))); if (k < 1) requestAnimationFrame(step); })(t0);
});
$$('.bar i').forEach(i => setTimeout(() => i.style.width = i.dataset.w + '%', 250));

const io = new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } }), { threshold: .12 });
$$('.rv').forEach((el, i) => { el.style.setProperty('--d', Math.min(i, 6) * 70 + 'ms'); io.observe(el); });

if ($('#toast').dataset.flash) toast($('#toast').dataset.flash);
</script>
</body>
</html>