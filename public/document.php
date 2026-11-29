<?php
// Facture Click & Go et billets/vouchers d'une réservation confirmée (page imprimable : Ctrl+P > Enregistrer en PDF)
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit(); }
$id    = (string)($_GET['id'] ?? '');
$type  = ($_GET['type'] ?? '') === 'billet' ? 'billet' : 'facture';
$admin = ($_SESSION['user_role'] ?? '') === 'admin';

$r = null; $lignes = []; $msg = '';
try {
    $pdo = getPdo();
    $sql = "SELECT r.*, c.nom AS cnom, c.prenom AS cprenom, c.email AS cemail,
                   p.statut AS pstatut, p.date_paiement AS pdate, p.reference_paiement AS pref
            FROM reservation r JOIN client c ON c.idclient = r.idclient
            LEFT JOIN paiement p ON p.idpaiement = r.idpaiement
            WHERE r.idreservation = :id" . ($admin ? '' : ' AND r.idclient = :c');
    $st = $pdo->prepare($sql);
    $st->execute($admin ? ['id' => $id] : ['id' => $id, 'c' => $_SESSION['user_id']]);
    $r = $st->fetch() ?: null;
    if ($r) {
        $st = $pdo->prepare("SELECT pr.nom, pr.prix, pr.typeprestation AS type, de.ville, de.pays, v.compagnie, v.depart, v.arrivee, v.classe,
                vy.date_depart, vy.date_retour, h.nom_etablissement, h.etoiles, a.lieu, a.creneau
            FROM `concernée` c JOIN prestation pr ON pr.idprestation = c.idprestation
            LEFT JOIN destination de ON de.iddestination = pr.iddestination
            LEFT JOIN vol v ON v.idprestation = pr.idprestation LEFT JOIN voyage vy ON vy.idprestation = pr.idprestation
            LEFT JOIN hebergement h ON h.idprestation = pr.idprestation LEFT JOIN activite a ON a.idprestation = pr.idprestation
            WHERE c.idreservation = :id");
        $st->execute(['id' => $id]);
        $lignes = $st->fetchAll();
    }
} catch (PDOException $ex) {
    error_log('Document : ' . $ex->getMessage());
    $msg = "Document momentanément indisponible.";
}
if (!$r && !$msg) { http_response_code(404); $msg = "Document introuvable."; }
if ($r && strpos(typeKey($r['statut']), 'confirm') !== 0) { http_response_code(403); $msg = "Ce document est disponible après la confirmation de la réservation."; }

if (!$msg) {
    $ref  = 'CG-' . $r['idreservation'];
    $date = strtotime($r['pdate'] ?: $r['datereservation']);
    $paye = in_array(typeKey($r['pstatut']), ['paye', 'payee'], true);
    $seul = count($lignes) === 1;
    $somme = 0; $rows = [];
    foreach ($lignes as $l) {
        $t = typeKey($l['type']);
        $qte = $seul ? max(1, (int)($t === 'hebergement' ? ($r['nb_nuits'] ?? 1) : ($r['nb_voyageurs'] ?? 1))) : 1;
        $unite = $t === 'hebergement' ? 'nuit(s)' : ($seul ? 'voyageur(s)' : '');
        $somme += $l['prix'] * $qte;
        $rows[] = [$l, $t, $qte, $unite];
    }
    $ajust = (float)$r['montant_total'] - $somme;
}
function quand($l, $t) {
    if ($t === 'voyage')      return 'Du ' . dfr(strtotime($l['date_depart'])) . ' au ' . dfr(strtotime($l['date_retour']));
    if ($t === 'vol')         return dfr(strtotime($l['depart'])) . ' · ' . date('H\hi', strtotime($l['depart'])) . ' → ' . date('H\hi', strtotime($l['arrivee'])) . ' · ' . $l['compagnie'] . ' · ' . $l['classe'];
    if ($t === 'hebergement') return $l['nom_etablissement'] . ' · ' . rtrim(rtrim($l['etoiles'], '0'), '.') . '★';
    return $l['lieu'] . ' · ' . dfr(strtotime($l['creneau'])) . ' à ' . date('H\hi', strtotime($l['creneau']));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $msg ? 'Document' : ($type === 'facture' ? 'Facture ' : 'Billets ') . e($ref) ?> - Click &amp; Go</title>
<style>
  *{box-sizing:border-box;margin:0;padding:0;font-family:'DM Sans',Arial,sans-serif}
  body{background:#f4f6fc;color:#1e1b4b;padding:30px 16px}
  .page{max-width:820px;margin:0 auto;background:#fff;border-radius:18px;padding:44px;box-shadow:0 14px 40px rgba(24,0,173,.08)}
  .top{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;border-bottom:3px solid #1800ad;padding-bottom:22px;margin-bottom:26px}
  .logo{font-size:26px;font-weight:800;letter-spacing:1px;color:#1800ad}.logo span{color:#80b1f2}
  .top h1{font-size:22px;text-align:right}.top p{font-size:13px;color:#64748b;text-align:right;margin-top:4px}
  .cols{display:flex;justify-content:space-between;gap:20px;margin-bottom:26px;font-size:14px;line-height:1.6}.cols small{color:#64748b;display:block;font-size:12px}
  table{width:100%;border-collapse:collapse;font-size:14px}th{text-align:left;font-size:12px;color:#64748b;border-bottom:1px solid #e6e9f5;padding:10px 6px}
  td{padding:14px 6px;border-bottom:1px solid #eef0f8;vertical-align:top}td small{display:block;color:#64748b;margin-top:3px}.r{text-align:right}
  .tot{display:flex;justify-content:space-between;align-items:center;margin-top:22px;background:#f4f6fc;border-radius:14px;padding:18px 22px;font-size:18px;font-weight:700}
  .tot span:last-child{color:#1800ad;font-size:26px}
  .badge{display:inline-block;margin-top:16px;padding:6px 14px;border-radius:8px;font-size:13px;font-weight:700;background:#dcfce7;color:#166534}.badge.w{background:#fef3c7;color:#92400e}
  .ticket{border:2px dashed #c9d2ee;border-radius:16px;padding:20px 24px;margin-bottom:16px}.ticket small{color:#64748b;font-size:12px}.ticket h3{margin:4px 0 6px;font-size:18px}.ticket p{font-size:14px;color:#475569}
  .code{font-size:30px;font-weight:800;letter-spacing:3px;color:#1800ad;text-align:center;margin:26px 0 8px}
  .foot{margin-top:30px;font-size:12px;color:#64748b;text-align:center}
  .bar{max-width:820px;margin:0 auto 16px;display:flex;gap:10px;justify-content:space-between}
  .bar a,.bar button{background:#1800ad;color:#fff;border:0;border-radius:30px;padding:10px 20px;font-size:14px;font-weight:700;text-decoration:none;cursor:pointer}.bar a.l{background:#fff;color:#1800ad;border:1.5px solid #1800ad}
  @media print{body{background:#fff;padding:0}.page{box-shadow:none;padding:0}.bar{display:none}}
</style>
</head>
<body>
<div class="bar"><a class="l" href="espace_client.php#documents">← Mon espace</a><button onclick="window.print()">Imprimer / Enregistrer en PDF</button></div>
<div class="page">
<?php if ($msg): ?>
  <h1><?= e($msg) ?></h1><p style="margin-top:12px"><a href="espace_client.php#reservations">Retour à mon espace</a></p>
<?php else: ?>
  <div class="top">
    <div class="logo">CLICK <span>&amp;</span> GO</div>
    <div><h1><?= $type === 'facture' ? 'Facture' : 'Billets et vouchers' ?></h1><p>N° <?= $type === 'facture' ? 'F-' . e($r['idreservation']) : e($ref) ?> · <?= e(dfr($date)) ?></p></div>
  </div>
  <div class="cols">
    <div><small>Émetteur</small>Click &amp; Go<br>Le monde à portée de clic</div>
    <div><small>Titulaire</small><?= e($r['cprenom'] . ' ' . $r['cnom']) ?><br><?= e($r['cemail']) ?></div>
    <div><small>Réservation</small><?= e($ref) ?><br><?= (int)($r['nb_voyageurs'] ?? 1) ?> voyageur(s)</div>
  </div>

  <?php if ($type === 'facture'): ?>
    <table>
      <tr><th>Désignation</th><th class="r">Qté</th><th class="r">Prix unitaire</th><th class="r">Total</th></tr>
      <?php foreach ($rows as [$l, $t, $qte, $unite]): ?>
        <tr><td><?= e($l['nom']) ?><small><?= e(quand($l, $t)) ?></small></td><td class="r"><?= $qte ?> <?= e($unite) ?></td><td class="r"><?= e(eur($l['prix'])) ?></td><td class="r"><?= e(eur($l['prix'] * $qte)) ?></td></tr>
      <?php endforeach; ?>
      <?php if (abs($ajust) > 0.005): ?><tr><td>Remises et ajustements</td><td></td><td></td><td class="r"><?= e(($ajust < 0 ? '- ' : '+ ') . eur(abs($ajust))) ?></td></tr><?php endif; ?>
    </table>
    <div class="tot"><span>Total <?= $paye ? 'payé' : 'à payer' ?></span><span><?= e(eur($r['montant_total'])) ?></span></div>
    <span class="badge <?= $paye ? '' : 'w' ?>"><?= $paye ? 'Payé le ' . e(dfr($date)) . ' · Réf. ' . e($r['pref']) : 'Paiement en attente' ?></span>
  <?php else: ?>
    <?php foreach ($rows as [$l, $t]): ?>
      <div class="ticket"><small><?= e(strtoupper($t)) ?> · <?= e(trim($l['ville'] . ', ' . $l['pays'], ', ')) ?></small><h3><?= e($l['nom']) ?></h3><p><?= e(quand($l, $t)) ?></p></div>
    <?php endforeach; ?>
    <div class="code"><?= e($ref) ?></div>
    <p class="foot">Présentez ce code et une pièce d'identité à l'enregistrement.</p>
  <?php endif; ?>
  <p class="foot">Click &amp; Go · Document généré le <?= e(dfr(time())) ?></p>
<?php endif; ?>
</div>
</body>
</html>