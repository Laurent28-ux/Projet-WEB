  <!-- ===== TITRE + RECHERCHE ===== -->
  <section class="intro-guides">
    <h1>Guides et conseils</h1>
    <p>Tout ce qu'il faut savoir avant de partir.</p>
    <input type="search" id="recherche-guide" placeholder="Rechercher un guide (ex. bagages, Grèce, budget)">
  </section>

<?php if ($guideUne): ?>
  <!-- ===== GUIDE À LA UNE ===== -->
  <section class="section">
    <div class="vedette">
      <img src="<?= e($guideUne['image']) ?>" alt="<?= e($guideUne['alt']) ?>">
      <div>
        <span class="etiquette">À la une</span>
        <h2><?= e($guideUne['titre']) ?></h2>
        <p><?= e($guideUne['chapeau']) ?></p>
        <a class="bouton bouton-plein" href="<?= url('guides/' . $guideUne['id']) ?>">Lire le guide</a>
      </div>
    </div>
  </section>
<?php endif; ?>

  <!-- ===== TOUS LES GUIDES ===== -->
  <section class="section fond-clair">
    <h2>Tous nos guides</h2>

    <div class="filtres">
<?php foreach ($categories as $slug => $libelle): ?>
      <button <?= $slug === 'tous' ? 'class="actif" ' : '' ?>data-filtre="<?= e($slug) ?>"><?= e($libelle) ?></button>
<?php endforeach; ?>
    </div>

    <div class="grille" id="liste-guides">
<?php foreach ($guides as $g): ?>
      <a class="carte" data-categorie="<?= e($g['slug']) ?>" href="<?= url('guides/' . $g['id']) ?>">
        <img src="<?= e($g['image']) ?>" alt="<?= e($g['alt']) ?>">
        <span class="etiquette"><?= e($g['categorie']) ?></span>
        <h3><?= e($g['titre']) ?></h3>
        <p><?= e($g['resume']) ?></p>
        <p class="duree"><?= e($g['duree']) ?> de lecture</p>
      </a>
<?php endforeach; ?>
    </div>

    <p class="aucun" id="aucun-guide">Aucun guide ne correspond à ta recherche. Essaie un autre mot ou choisis « Tous ».</p>
  </section>

  <!-- ===== FAQ ===== -->
  <section class="section faq">
    <h2>Questions fréquentes</h2>
<?php foreach ($faq as [$question, $reponse]): ?>
    <details>
      <summary><?= e($question) ?></summary>
      <p><?= e($reponse) ?></p>
    </details>
<?php endforeach; ?>
  </section>

<?php require $dossier . 'layouts/newsletter.php'; ?>
