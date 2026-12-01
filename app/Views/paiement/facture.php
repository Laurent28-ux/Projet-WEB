<?php require __DIR__ . '/../reservation/_doc_entete.php'; ?>
    <table>
      <tr><th>Désignation</th><th class="r">Qté</th><th class="r">Prix unitaire</th><th class="r">Total</th></tr>
      <?php foreach ($rows as [$l, $t, $qte, $unite]): ?>
        <tr><td><?= e($l['nom']) ?><small><?= e(quand_prestation($l, $t)) ?></small></td><td class="r"><?= $qte ?> <?= e($unite) ?></td><td class="r"><?= e(eur($l['prix'])) ?></td><td class="r"><?= e(eur($l['prix'] * $qte)) ?></td></tr>
      <?php endforeach; ?>
      <?php if (abs($ajust) > 0.005): ?><tr><td>Remises et ajustements</td><td></td><td></td><td class="r"><?= e(($ajust < 0 ? '- ' : '+ ') . eur(abs($ajust))) ?></td></tr><?php endif; ?>
    </table>
    <div class="tot"><span>Total <?= $paye ? 'payé' : 'à payer' ?></span><span><?= e(eur($r['montant_total'])) ?></span></div>
    <span class="badge <?= $paye ? '' : 'w' ?>"><?= $paye ? 'Payé le ' . e(dfr($date)) . ' · Réf. ' . e($r['pref']) : 'Paiement en attente' ?></span>
  <p class="foot">Click &amp; Go · Document généré le <?= e(dfr(time())) ?></p>
</div>
