  <div class="progression" aria-hidden="true"><span id="barre"></span></div>

  <!-- ===== TITRE DE L'ARTICLE ===== -->
  <section class="entete-article">
    <a class="retour" href="<?= url('guides') ?>">← Tous les guides</a>
    <span class="etiquette"><?= e($guide['categorie']) ?></span>
    <h1><?= e($guide['titre']) ?></h1>
    <p class="chapeau"><?= e($guide['chapeau']) ?></p>
    <p class="infos-lecture"><?= e($guide['duree']) ?> de lecture</p>
  </section>

  <div class="couverture">
    <img src="<?= e($guide['image']) ?>" alt="<?= e($guide['alt']) ?>">
  </div>

  <!-- ===== CONTENU ===== -->
  <article class="article" id="article">
<?php foreach ($guide['sections'] as $section): ?>
    <h2><?= e($section['titre']) ?></h2>
<?php foreach (($section['texte'] ?? []) as $paragraphe): ?>
    <p><?= e($paragraphe) ?></p>
<?php endforeach; ?>
<?php if (!empty($section['liste'])): ?>
    <ul>
<?php foreach ($section['liste'] as $point): ?>
      <li><?= e($point) ?></li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php endforeach; ?>

    <div class="conseil">
      <strong>Le conseil Click &amp; Go</strong>
      <p><?= e($guide['conseil']) ?></p>
    </div>
  </article>

  <!-- ===== À LIRE AUSSI ===== -->
  <section class="section fond-clair">
    <h2>À lire aussi</h2>
    <div class="grille">
<?php foreach ($suggestions as $g): ?>
      <a class="carte" href="<?= url('guides/' . $g['id']) ?>">
        <img src="<?= e($g['image']) ?>" alt="<?= e($g['alt']) ?>">
        <span class="etiquette"><?= e($g['categorie']) ?></span>
        <h3><?= e($g['titre']) ?></h3>
        <p><?= e($g['resume']) ?></p>
        <p class="duree"><?= e($g['duree']) ?> de lecture</p>
      </a>
<?php endforeach; ?>
    </div>
  </section>

  <!-- ===== APPEL À L'ACTION ===== -->
  <section class="section appel">
    <h2>Prêt à partir ?</h2>
    <p>Trouve ton vol, ton hébergement ou ton voyage tout prêt en quelques clics.</p>
    <a class="bouton bouton-plein" href="<?= url('offres') ?>">Explorer les offres</a>
  </section>

<?php require $dossier . 'layouts/newsletter.php'; ?>
