<!-- ===== HAUT DE PAGE ===== -->
  <section class="haut-page">
    <p class="fil"><a href="<?= url('/') ?>">Accueil</a> / Explorer<?= $cat ? ' / ' . e($typesUi[$cat]) : '' ?></p>
    <p class="sur-titre">Trouvez votre prochaine évasion</p>
    <h1>Des voyages pour chaque <em>envie</em></h1>
    <p>Plage, culture, nature ou aventure : explorez nos séjours sélectionnés avec soin.</p>
  </section>

  <!-- ===== FILTRES + RÉSULTATS ===== -->
  <div class="explorer">

    <!-- Filtres à gauche -->
    <form class="filtres" id="filtres" action="<?= url('offres') ?>" method="get">
      <div class="filtres-titre">
        <h2>Filtres</h2>
        <a href="<?= url('offres') ?>">Réinitialiser</a>
      </div>
      <?php foreach (['destination' => $dest, 'depart' => $depart, 'retour' => $retour] as $k => $v): if ($v !== ''): ?>
        <input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>">
      <?php endif; endforeach; ?>
      <?php if ($pers > 1): ?><input type="hidden" name="personnes" value="<?= $pers ?>"><?php endif; ?>

      <h3>Type d'offre</h3>
      <label><input type="radio" name="categorie" value="" <?= $cat === '' ? 'checked' : '' ?>> Tout</label>
      <?php foreach ($typesUi as $k => $lib): ?>
        <label><input type="radio" name="categorie" value="<?= $k ?>" <?= $cat === $k ? 'checked' : '' ?>> <?= e($lib) ?></label>
      <?php endforeach; ?>

      <h3>Votre envie</h3>
      <?php foreach ($categories as $c): ?>
        <label><input type="checkbox" name="envie[]" value="<?= e($c['categorie']) ?>" <?= in_array($c['categorie'], $envies, true) ? 'checked' : '' ?>>
          <?= e($libEnvie[$c['categorie']] ?? $c['categorie']) ?> <span><?= (int)$c['n'] ?></span></label>
      <?php endforeach; ?>

      <h3>Budget maximum : <output id="bval"><?= $budgetVal ?> €</output></h3>
      <input class="budget" type="range" name="budget" min="<?= $bmin ?>" max="<?= $bmax ?>" step="50" value="<?= $budgetVal ?>"
             oninput="document.getElementById('bval').textContent = this.value + ' €'">
      <p class="budget-limites"><span><?= $bmin ?> €</span><span><?= $bmax ?> €</span></p>

      <h3>Durée (voyages)</h3>
      <?php foreach ($plagesDuree as $k => $d): ?>
        <label><input type="checkbox" name="duree[]" value="<?= $k ?>" <?= in_array($k, $durees, true) ? 'checked' : '' ?>> <?= e($d[0]) ?></label>
      <?php endforeach; ?>

      <h3>Standing (hébergements)</h3>
      <div class="etoiles-choix">
        <input type="radio" name="standing" value="0" id="s0" <?= !$standing ? 'checked' : '' ?>><label for="s0">Tous</label>
        <?php foreach ([3, 4, 5] as $s): ?>
          <input type="radio" name="standing" value="<?= $s ?>" id="s<?= $s ?>" <?= $standing === $s ? 'checked' : '' ?>><label for="s<?= $s ?>"><?= $s ?>★</label>
        <?php endforeach; ?>
      </div>

      <button type="submit">Appliquer</button>
    </form>

    <!-- Résultats à droite -->
    <main class="resultats">
      <div class="resultats-haut">
        <p><strong><?= $total ?> <?= $total > 1 ? 'offres' : 'offre' ?></strong> <?= $total > 1 ? 'correspondent' : 'correspond' ?> à vos envies</p>
        <label>
          Trier par
          <select name="tri" form="filtres" onchange="this.form.submit()">
            <?php foreach ($tris as $k => $lib): ?><option value="<?= $k ?>" <?= $tri === $k ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach; ?>
          </select>
        </label>
      </div>

      <?php if ($erreur): ?><p><?= e($erreur) ?></p><?php endif; ?>

      <div class="liste-voyages">
        <?php foreach ($offres as $o):
            $t = typeKey($o['type']); $j = nbJours($o['date_depart'], $o['date_retour']); $red = (int)round($o['reduction']);
            $lieu = trim($o['ville'] . ($o['pays'] ? ', ' . $o['pays'] : ''), ', ');
            if ($t === 'voyage')           $meta = ($o['pays'] ?: $o['ville']) . ($j ? ' · ' . $j . ' jours / ' . ($j - 1) . ' nuits' : '');
            elseif ($t === 'vol')          $meta = $o['compagnie'] . ($o['depart'] ? ' · ' . dfr(strtotime($o['depart'])) : '');
            elseif ($t === 'hebergement')  $meta = $lieu . ($o['etoiles'] ? ' · ' . rtrim(rtrim($o['etoiles'], '0'), '.') . '★' : '');
            else                           $meta = $lieu . ($o['duree'] ? ' · ' . ltrim(substr($o['duree'], 0, 2), '0') . 'h' . substr($o['duree'], 3, 2) : '');
            $etiq = $red > 0 ? "-$red %" : ($o['nb_avis'] >= 2 && $o['note'] >= 4.8 ? 'Coup de cœur' : '');
        ?>
        <a class="voyage" href="<?= url('offres/' . urlencode($o['idprestation'])) ?>">
          <div class="voyage-image">
            <?= visuel($o['ville'], $o['nom'], $o['type']) ?>
            <?php if ($etiq): ?><span class="etiquette"><?= e($etiq) ?></span><?php endif; ?>
          </div>
          <div class="voyage-texte">
            <p class="pays"><?= e($meta) ?></p>
            <h3><?= e($o['nom']) ?></h3>
            <p><?= e($o['description']) ?></p>
            <div class="voyage-bas">
              <span><?php if ($o['nb_avis']): ?>★ <?= number_format($o['note'], 1, ',', '') ?> <small>(<?= (int)$o['nb_avis'] ?> avis)</small><?php else: ?><small>Nouveau</small><?php endif; ?></span>
              <strong><?php if ($red > 0): ?><small style="text-decoration:line-through"><?= e(eur($o['prix'])) ?></small> <?php endif; ?><?= e(eur($o['prix_final'])) ?> <small>/ <?= $t === 'hebergement' ? 'nuit' : 'pers.' ?></small></strong>
            </div>
          </div>
        </a>
        <?php endforeach; ?>
        <?php if (!$offres && !$erreur): ?>
          <p>Aucune offre ne correspond à ces critères. <a href="<?= url('offres') ?>">Réinitialiser les filtres</a></p>
        <?php endif; ?>
      </div>

      <!-- Pages de résultats -->
      <?php if ($pages > 1): ?>
      <div class="pagination">
        <?php if ($page > 1): ?><a href="<?= e(page_url($page - 1)) ?>">←</a><?php endif; ?>
        <?php for ($p = 1; $p <= $pages; $p++): ?><a <?= $p === $page ? 'class="actif"' : '' ?> href="<?= e(page_url($p)) ?>"><?= $p ?></a><?php endfor; ?>
        <?php if ($page < $pages): ?><a href="<?= e(page_url($page + 1)) ?>">→</a><?php endif; ?>
      </div>
      <?php endif; ?>
    </main>
  </div>

  