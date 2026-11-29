<?php
session_start();
require_once 'config.php';

const PAR_PAGE = 6;
$typesUi = ['vols' => 'Vols', 'hebergements' => 'Hébergements', 'voyages' => 'Voyages tout prêts', 'activites' => 'Activités'];
$tris    = ['reco' => 'Nos recommandations', 'prix_asc' => 'Prix croissant', 'prix_desc' => 'Prix décroissant', 'notes' => 'Mieux notés'];
$libEnvie = ['Noces' => 'Voyage de noces'];
$plagesDuree = ['week-end' => ['Week-end', 'BETWEEN 1 AND 4'], '5-8' => ['5 à 8 jours', 'BETWEEN 5 AND 8'], '9-14' => ['9 à 14 jours', 'BETWEEN 9 AND 14']];

/* ---------- Lecture des filtres (GET) ---------- */
$date = function ($v) { return (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v)) ? $v : ''; };
$cat      = isset($typesUi[$_GET['categorie'] ?? '']) ? $_GET['categorie'] : '';
$dest     = trim((string)($_GET['destination'] ?? ''));
$depart   = $date($_GET['depart'] ?? '');
$retour   = $date($_GET['retour'] ?? '');
$pers     = max(1, (int)($_GET['personnes'] ?? 1));
$envies   = array_values(array_filter((array)($_GET['envie'] ?? []), 'is_string'));
$durees   = array_values(array_intersect((array)($_GET['duree'] ?? []), array_keys($plagesDuree)));
$standing = in_array($_GET['standing'] ?? '', ['3', '4', '5'], true) ? (int)$_GET['standing'] : 0;
$budget   = (int)($_GET['budget'] ?? 0);
$tri      = isset($tris[$_GET['tri'] ?? '']) ? $_GET['tri'] : 'reco';
$page     = max(1, (int)($_GET['page'] ?? 1));

/* ---------- Requête ---------- */
$prixFinal = "ROUND(pr.prix * (1 - COALESCE(pm.red, 0) / 100))";
$debut     = "COALESCE(vy.date_depart, v.depart, a.creneau)";
$fin       = "COALESCE(vy.date_retour, v.arrivee, a.creneau)";
$from = "FROM prestation pr
    LEFT JOIN destination de ON de.iddestination = pr.iddestination
    LEFT JOIN voyage vy ON vy.idprestation = pr.idprestation
    LEFT JOIN vol v ON v.idprestation = pr.idprestation
    LEFT JOIN hebergement h ON h.idprestation = pr.idprestation
    LEFT JOIN activite a ON a.idprestation = pr.idprestation
    LEFT JOIN (SELECT idprestation, AVG(note) AS moy, COUNT(*) AS nb FROM avis GROUP BY idprestation) av ON av.idprestation = pr.idprestation
    LEFT JOIN (SELECT ap.idprestation, MAX(CAST(p.reduction AS DECIMAL(5,2))) AS red
               FROM appliquer ap JOIN promotion p ON p.idpromotion = ap.idpromotion
               WHERE NOW() BETWEEN p.datedebut AND p.datefin GROUP BY ap.idprestation) pm ON pm.idprestation = pr.idprestation";
$where = ['pr.disponibilite = 1']; $params = [];
if ($cat)  { $where[] = 'pr.typeprestation = :type'; $params['type'] = TYPES[$cat]; }
if ($dest !== '') { $where[] = '(de.ville LIKE :q1 OR de.pays LIKE :q2 OR pr.nom LIKE :q3)'; foreach ([1, 2, 3] as $i) $params["q$i"] = "%$dest%"; }
if ($depart) { $where[] = "($debut IS NULL OR $debut >= :dep)"; $params['dep'] = "$depart 00:00:00"; }
if ($retour) { $where[] = "($fin IS NULL OR $fin <= :ret)";     $params['ret'] = "$retour 23:59:59"; }
if ($envies) {
    $ph = []; foreach ($envies as $i => $v) { $ph[] = ":e$i"; $params["e$i"] = $v; }
    $where[] = 'de.categorie IN (' . implode(',', $ph) . ')';
}
if ($durees) {
    $or = []; foreach ($durees as $d) $or[] = '(DATEDIFF(vy.date_retour, vy.date_depart) + 1) ' . $plagesDuree[$d][1];
    $where[] = '(' . implode(' OR ', $or) . ')';
}
if ($standing) { $where[] = 'h.etoiles >= :std'; $params['std'] = $standing; }

$pages = 1; $offres = []; $total = 0; $categories = []; $bmin = 0; $bmax = 3000; $erreur = '';
try {
    $pdo = getPdo();
    $r = $pdo->query("SELECT MIN(prix) AS mn, MAX(prix) AS mx FROM prestation WHERE disponibilite = 1")->fetch();
    if ($r && $r['mx']) { $bmin = (int)(floor($r['mn'] / 100) * 100); $bmax = (int)(ceil($r['mx'] / 100) * 100); }
    if ($budget && $budget < $bmax) { $where[] = "$prixFinal <= :budget"; $params['budget'] = $budget; }
    $w = implode(' AND ', $where);

    $categories = $pdo->query("SELECT de.categorie, COUNT(*) AS n FROM prestation pr JOIN destination de ON de.iddestination = pr.iddestination
                               WHERE pr.disponibilite = 1 GROUP BY de.categorie ORDER BY de.categorie")->fetchAll();

    $st = $pdo->prepare("SELECT COUNT(*) $from WHERE $w"); $st->execute($params);
    $total = (int)$st->fetchColumn();
    $pages = max(1, (int)ceil($total / PAR_PAGE));
    $page  = min($page, $pages);

    $ordres = ['reco' => 'COALESCE(av.moy, 0) DESC, COALESCE(av.nb, 0) DESC, pr.prix ASC', 'prix_asc' => "$prixFinal ASC", 'prix_desc' => "$prixFinal DESC",
               'notes' => 'COALESCE(av.moy, 0) DESC, COALESCE(av.nb, 0) DESC'];
    $offset = ($page - 1) * PAR_PAGE;
    $st = $pdo->prepare("SELECT pr.idprestation, pr.nom, pr.description, pr.prix, pr.typeprestation AS type, de.ville, de.pays,
            vy.date_depart, vy.date_retour, v.compagnie, v.depart, h.nom_etablissement, h.etoiles, a.lieu, a.duree,
            COALESCE(av.moy, 0) AS note, COALESCE(av.nb, 0) AS nb_avis, COALESCE(pm.red, 0) AS reduction, $prixFinal AS prix_final
        $from WHERE $w ORDER BY {$ordres[$tri]}, pr.idprestation ASC LIMIT " . PAR_PAGE . " OFFSET $offset");
    $st->execute($params);
    $offres = $st->fetchAll();
} catch (PDOException $ex) {
    error_log('Offres : ' . $ex->getMessage());
    $erreur = "Impossible de charger les offres pour le moment.";
    $pages = 1;
}
$budgetVal = ($budget && $budget < $bmax) ? $budget : $bmax;
$lien = function ($p) { return 'offres.php?' . http_build_query(array_merge($_GET, ['page' => $p])); };
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Click &amp; Go - Explorer les offres</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;700&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/offres.css">
</head>
<body>

  <!-- ===== EN-TÊTE ===== -->
  <header>
    <a href="index.php"><img class="logo-image" src="img/logo.jpg" alt="Click &amp; Go"></a>
    <nav>
      <a href="index.php">Accueil</a>
      <a class="actif" href="offres.php">Explorer</a>
      <a href="guides.php">Guides</a>
      <a href="a-propos.php">À propos</a>
    </nav>
    <div class="compte">
      <?php include 'navbar_auth.php'; ?>
    </div>
  </header>

  <!-- ===== HAUT DE PAGE ===== -->
  <section class="haut-page">
    <p class="fil"><a href="index.php">Accueil</a> / Explorer<?= $cat ? ' / ' . e($typesUi[$cat]) : '' ?></p>
    <p class="sur-titre">Trouvez votre prochaine évasion</p>
    <h1>Des voyages pour chaque <em>envie</em></h1>
    <p>Plage, culture, nature ou aventure : explorez nos séjours sélectionnés avec soin.</p>
  </section>

  <!-- ===== FILTRES + RÉSULTATS ===== -->
  <div class="explorer">

    <!-- Filtres à gauche -->
    <form class="filtres" id="filtres" action="offres.php" method="get">
      <div class="filtres-titre">
        <h2>Filtres</h2>
        <a href="offres.php">Réinitialiser</a>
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
        <a class="voyage" href="offre.php?id=<?= urlencode($o['idprestation']) ?>">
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
          <p>Aucune offre ne correspond à ces critères. <a href="offres.php">Réinitialiser les filtres</a></p>
        <?php endif; ?>
      </div>

      <!-- Pages de résultats -->
      <?php if ($pages > 1): ?>
      <div class="pagination">
        <?php if ($page > 1): ?><a href="<?= e($lien($page - 1)) ?>">←</a><?php endif; ?>
        <?php for ($p = 1; $p <= $pages; $p++): ?><a <?= $p === $page ? 'class="actif"' : '' ?> href="<?= e($lien($p)) ?>"><?= $p ?></a><?php endfor; ?>
        <?php if ($page < $pages): ?><a href="<?= e($lien($page + 1)) ?>">→</a><?php endif; ?>
      </div>
      <?php endif; ?>
    </main>
  </div>

  <!-- ===== PIED DE PAGE ===== -->
  <footer>
    <div class="colonnes">
      <div>
        <a href="index.php"><img class="logo-image" src="img/logo.jpg" alt="Click &amp; Go"></a>
        <p>Le monde à portée de clic.</p>
      </div>
      <div>
        <h3>Réserver</h3>
        <a href="offres.php?categorie=vols">Vols</a>
        <a href="offres.php?categorie=hebergements">Hébergements</a>
        <a href="offres.php?categorie=voyages">Voyages tout prêts</a>
        <a href="offres.php?categorie=activites">Activités</a>
      </div>
      <div>
        <h3>Découvrir</h3>
        <a href="destinations.php">Destinations</a>
        <a href="guides.php">Guides et conseils</a>
        <a href="a-propos.php">À propos et contact</a>
      </div>
    </div>
    <p class="copyright">© 2026 Click &amp; Go</p>
  </footer>

</body>
</html>