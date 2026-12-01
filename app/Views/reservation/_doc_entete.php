<div class="bar"><a class="l" href="<?= url('espace') ?>#documents">← Mon espace</a><button onclick="window.print()">Imprimer / Enregistrer en PDF</button></div>
<div class="page">
  <div class="top">
    <div class="logo">CLICK <span>&amp;</span> GO</div>
    <div><h1><?= $type === 'facture' ? 'Facture' : 'Billets et vouchers' ?></h1><p>N° <?= $type === 'facture' ? 'F-' . e($r['idreservation']) : e($ref) ?> · <?= e(dfr($date)) ?></p></div>
  </div>
  <div class="cols">
    <div><small>Émetteur</small>Click &amp; Go<br>Le monde à portée de clic</div>
    <div><small>Titulaire</small><?= e($r['cprenom'] . ' ' . $r['cnom']) ?><br><?= e($r['cemail']) ?></div>
    <div><small>Réservation</small><?= e($ref) ?><br><?= (int)($r['nb_voyageurs'] ?? 1) ?> voyageur(s)</div>
  </div>

