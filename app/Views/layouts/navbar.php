<?php $u = auth_user(); $actif = $opts['active'] ?? ''; ?>
  <!-- ===== EN-TÊTE ===== -->
  <header>
    <a href="<?= url('/') ?>"><img class="logo-image" src="<?= asset('img/logo.jpg') ?>" alt="Click &amp; Go"></a>
    <nav>
      <a <?= $actif === 'accueil' ? 'class="actif" ' : '' ?>href="<?= url('/') ?>">Accueil</a>
      <a <?= $actif === 'offres' ? 'class="actif" ' : '' ?>href="<?= url('offres') ?>">Explorer</a>
      <a <?= $actif === 'guides' ? 'class="actif" ' : '' ?>href="<?= url('guides') ?>">Guides</a>
      <a <?= $actif === 'apropos' ? 'class="actif" ' : '' ?>href="<?= url('a-propos') ?>">À propos</a>
    </nav>
    <div class="compte">
<?php if ($u): ?>
      <a class="bouton bouton-plein" href="<?= url($u['role'] === 'admin' ? 'admin' : 'espace') ?>"><?= e($u['prenom'] !== '' ? $u['prenom'] : ($u['nom'] ?: 'Mon espace')) ?></a>
      <a class="bouton bouton-contour" href="<?= url('deconnexion') ?>">Déconnexion</a>
<?php else: ?>
      <a class="bouton bouton-contour" href="<?= url('login') ?>">Se connecter</a>
      <a class="bouton bouton-plein" href="<?= url('inscription') ?>">S'inscrire</a>
<?php endif; ?>
    </div>
  </header>

