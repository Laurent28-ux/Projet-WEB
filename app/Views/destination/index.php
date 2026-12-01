  <section class="section">
    <h2>Nos destinations</h2>
    <div class="grille">
      <?php foreach ($destinations as $d): ?>
      <a class="destination" href="<?= url('offres') ?>?destination=<?= urlencode($d['ville']) ?>">
        <?= visuel($d['ville'], $d['ville'], 'voyage') ?>
        <div>
          <h3><?= e($d['ville']) ?></h3>
          <p><?= e($d['pays']) ?> · <?= (int)$d['nb_offres'] > 0 ? 'dès ' . e(eur($d['prix_min'])) . ' · ' . (int)$d['nb_offres'] . ' offre' . ((int)$d['nb_offres'] > 1 ? 's' : '') : 'Bientôt disponible' ?></p>
        </div>
      </a>
      <?php endforeach; ?>
      <?php if (!$destinations): ?><p>Aucune destination pour le moment.</p><?php endif; ?>
    </div>
  </section>
