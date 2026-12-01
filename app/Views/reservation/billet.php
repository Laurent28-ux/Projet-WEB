<?php require __DIR__ . '/_doc_entete.php'; ?>
    <?php foreach ($rows as [$l, $t]): ?>
      <div class="ticket"><small><?= e(strtoupper($t)) ?> · <?= e(trim($l['ville'] . ', ' . $l['pays'], ', ')) ?></small><h3><?= e($l['nom']) ?></h3><p><?= e(quand_prestation($l, $t)) ?></p></div>
    <?php endforeach; ?>
    <div class="code"><?= e($ref) ?></div>
    <p class="foot">Présentez ce code et une pièce d'identité à l'enregistrement.</p>
  <p class="foot">Click &amp; Go · Document généré le <?= e(dfr(time())) ?></p>
</div>
