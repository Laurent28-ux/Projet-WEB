<div class="of">
  
    <p class="fil"><a href="<?= url('/') ?>">Accueil</a> / <a href="<?= url('offres') ?>">Explorer</a> / <?= e($o['nom']) ?></p>
    <div class="of-grid">
      <div>
        <div class="of-media"><?= visuel($o['ville'], $o['nom'], $o['type']) ?></div>
        <h1><?= e($o['nom']) ?></h1>
        <p class="lieu"><?= e($lieu) ?> · <?= e($o['categorie']) ?></p>
        <p><?= e($o['description']) ?></p>

        <h2>Les détails</h2>
        <div class="of-infos">
          <?php foreach ($infos as $i): if ($i[1] === '' || $i[1] === null) continue; ?>
            <div><span><?= e($i[0]) ?></span><b><?= e($i[1]) ?></b></div>
          <?php endforeach; ?>
        </div>
        <?php if ($t === 'voyage' && $o['programme']): ?>
          <h2>Le programme</h2><div class="of-prog"><?= nl2br(e($o['programme'])) ?></div>
        <?php endif; ?>

        <h2>Avis des voyageurs</h2>
        <?php foreach ($avis as $a): ?>
          <div class="of-avis"><b>★ <?= number_format($a['note'], 1, ',', '') ?></b> · <?= e($a['commentaire']) ?><br>
            <small><?= e($a['prenom']) ?> <?= e(mb_substr($a['nom'], 0, 1)) ?>. · <?= e(dfr(strtotime($a['dateavis']))) ?></small></div>
        <?php endforeach; ?>
        <?php if (!$avis): ?><p>Aucun avis pour le moment.</p><?php endif; ?>
      </div>

      <aside class="of-card">
        <?php if ($red > 0): ?><span class="of-promo">-<?= $red ?> %</span><?php endif; ?>
        <div class="of-prix"><?php if ($red > 0): ?><s><?= e(eur($o['prix'])) ?></s><?php endif; ?><?= e(eur($prixFinal)) ?> <small>/ <?= $t === 'hebergement' ? 'nuit' : 'pers.' ?></small></div>
        <p class="of-note"><?= $stats['nb'] ? '★ ' . number_format($stats['moy'], 1, ',', '') . ' (' . (int)$stats['nb'] . ' avis)' : 'Nouveau sur Click &amp; Go' ?></p>
        <a class="of-btn" href="<?= url('reserver/' . urlencode($o['idprestation'])) ?>">Réserver</a>
        <a class="of-btn l" href="<?= url('a-propos.php') ?>">Contacter un conseiller</a>
        <a class="of-btn l" href="<?= url('offres') ?>">← Retour aux offres</a>
      </aside>
    </div>

    <?php if ($similaires): ?>
      <h2>Ces offres pourraient vous plaire</h2>
      <div class="of-sim">
        <?php foreach ($similaires as $s): ?>
          <a href="<?= url('offres/' . urlencode($s['idprestation'])) ?>"><b><?= e($s['nom']) ?></b><span><?= e($s['ville']) ?> · dès <?= e(eur($s['prix_final'])) ?></span></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  
  </div>

  