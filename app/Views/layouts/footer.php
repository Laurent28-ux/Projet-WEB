<?php if ($opts['footer']): ?>

  <!-- ===== PIED DE PAGE ===== -->
  <footer>
    <div class="colonnes">
      <div>
        <a href="<?= url('/') ?>"><img class="logo-image" src="<?= asset('img/logo.jpg') ?>" alt="Click &amp; Go"></a>
        <p>Le monde à portée de clic.</p>
      </div>
      <div>
        <h3>Réserver</h3>
        <a href="<?= url('offres') ?>?categorie=vols">Vols</a>
        <a href="<?= url('offres') ?>?categorie=hebergements">Hébergements</a>
        <a href="<?= url('offres') ?>?categorie=voyages">Voyages tout prêts</a>
        <a href="<?= url('offres') ?>?categorie=activites">Activités</a>
      </div>
      <div>
        <h3>Découvrir</h3>
        <a href="<?= url('destinations') ?>">Destinations</a>
        <a href="<?= url('guides.php') ?>">Guides et conseils</a>
        <a href="<?= url('a-propos.php') ?>">À propos et contact</a>
      </div>
    </div>
    <p class="copyright">© 2026 Click &amp; Go</p>
  </footer>
<?php endif; ?>
<?php foreach ($opts['scripts'] as $js): ?>
  <script src="<?= asset($js) ?>"></script>
<?php endforeach; ?>
<?php if ($opts['foot']) { require $dossier . $opts['foot'] . '.php'; } ?>
</body>
</html>
