<?php
session_start();
require_once 'config.php';

$id = (string)($_GET['id'] ?? '');
$o = null; $avis = []; $stats = ['moy' => 0, 'nb' => 0]; $similaires = []; $erreur = '';
$promo = "LEFT JOIN (SELECT ap.idprestation, MAX(CAST(p.reduction AS DECIMAL(5,2))) AS red
                     FROM appliquer ap JOIN promotion p ON p.idpromotion = ap.idpromotion
                     WHERE NOW() BETWEEN p.datedebut AND p.datefin GROUP BY ap.idprestation) pm ON pm.idprestation = pr.idprestation";
try {
    $pdo = getPdo();
    $st = $pdo->prepare("SELECT pr.idprestation, pr.nom, pr.description, pr.prix, pr.typeprestation AS type,
            de.ville, de.pays, de.categorie, de.description AS desc_dest,
            vy.date_depart, vy.date_retour, vy.nombre_voyageurs, vy.programme,
            v.compagnie, v.depart, v.arrivee, v.classe,
            h.nom_etablissement, h.type_hebergement, h.etoiles, h.equipements,
            a.lieu, a.duree, a.creneau, COALESCE(pm.red, 0) AS reduction
        FROM prestation pr
        LEFT JOIN destination de ON de.iddestination = pr.iddestination
        LEFT JOIN voyage vy ON vy.idprestation = pr.idprestation
        LEFT JOIN vol v ON v.idprestation = pr.idprestation
        LEFT JOIN hebergement h ON h.idprestation = pr.idprestation
        LEFT JOIN activite a ON a.idprestation = pr.idprestation
        $promo
        WHERE pr.idprestation = :id AND pr.disponibilite = 1");
    $st->execute(['id' => $id]);
    $o = $st->fetch() ?: null;

    if ($o) {
        $st = $pdo->prepare("SELECT AVG(note) AS moy, COUNT(*) AS nb FROM avis WHERE idprestation = :id");
        $st->execute(['id' => $id]);
        $stats = $st->fetch() ?: $stats;

        $st = $pdo->prepare("SELECT a.note, a.commentaire, a.dateavis, c.prenom, c.nom FROM avis a
            JOIN client c ON c.idclient = a.idclient WHERE a.idprestation = :id ORDER BY a.dateavis DESC LIMIT 6");
        $st->execute(['id' => $id]);
        $avis = $st->fetchAll();

        $st = $pdo->prepare("SELECT pr.idprestation, pr.nom, pr.typeprestation AS type, de.ville, de.pays,
                ROUND(pr.prix * (1 - COALESCE(pm.red, 0) / 100)) AS prix_final
            FROM prestation pr LEFT JOIN destination de ON de.iddestination = pr.iddestination $promo
            WHERE pr.disponibilite = 1 AND pr.idprestation <> :id AND (de.categorie = :cat OR pr.typeprestation = :type)
            ORDER BY (de.categorie = :cat2) DESC, pr.prix ASC LIMIT 3");
        $st->execute(['id' => $id, 'cat' => $o['categorie'], 'cat2' => $o['categorie'], 'type' => $o['type']]);
        $similaires = $st->fetchAll();
    }
} catch (PDOException $ex) {
    error_log('Offre : ' . $ex->getMessage());
    $erreur = "Impossible de charger cette offre pour le moment.";
}
if (!$o) { http_response_code($erreur ? 500 : 404); }

if ($o) {
    $t   = typeKey($o['type']);
    $red = (int)round($o['reduction']);
    $prixFinal = round($o['prix'] * (1 - $o['reduction'] / 100));
    $j   = nbJours($o['date_depart'], $o['date_retour']);
    $lieu = trim($o['ville'] . ($o['pays'] ? ', ' . $o['pays'] : ''), ', ');
    $heure = function ($d) { return dfr(strtotime($d)) . ' à ' . date('H\hi', strtotime($d)); };
    $infos = [['Destination', $lieu], ['Ambiance', $o['categorie']]];
    if ($t === 'voyage') {
        $infos[] = ['Départ', dfr(strtotime($o['date_depart']))];
        $infos[] = ['Retour', dfr(strtotime($o['date_retour']))];
        $infos[] = ['Durée', $j . ' jours / ' . ($j - 1) . ' nuits'];
        $infos[] = ['Voyageurs', (int)$o['nombre_voyageurs']];
    } elseif ($t === 'vol') {
        $infos[] = ['Compagnie', $o['compagnie']]; $infos[] = ['Départ', $heure($o['depart'])];
        $infos[] = ['Arrivée', $heure($o['arrivee'])]; $infos[] = ['Classe', $o['classe']];
    } elseif ($t === 'hebergement') {
        $infos[] = ['Établissement', $o['nom_etablissement']]; $infos[] = ['Type', $o['type_hebergement']];
        $infos[] = ['Standing', rtrim(rtrim($o['etoiles'], '0'), '.') . '★']; $infos[] = ['Équipements', $o['equipements']];
    } else {
        $infos[] = ['Lieu', $o['lieu']]; $infos[] = ['Durée', ltrim(substr($o['duree'], 0, 2), '0') . 'h' . substr($o['duree'], 3, 2)];
        $infos[] = ['Créneau', $heure($o['creneau'])];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $o ? e($o['nom']) . ' - ' : '' ?>Click &amp; Go</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;700&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <style>
    .of{max-width:1100px;margin:0 auto;padding:24px 5vw 60px;font-family:'DM Sans',sans-serif;color:#1e1b4b}
    .of .fil{font-size:13px;color:#64748b;margin-bottom:18px}.of .fil a{color:#1800ad}
    .of-grid{display:grid;grid-template-columns:1.5fr 1fr;gap:34px;align-items:start}
    .of-media{height:360px;border-radius:22px;overflow:hidden;background:#eef2ff}.of-media img{width:100%;height:100%;object-fit:cover;display:block}
    .of h1{font-family:'Playfair Display',serif;font-size:34px;margin:22px 0 6px}
    .of .lieu{color:#64748b;margin-bottom:14px}
    .of h2{font-size:20px;margin:32px 0 14px}
    .of-infos{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    .of-infos div{background:#f4f6fc;border-radius:14px;padding:13px 16px}.of-infos span{display:block;font-size:12px;color:#64748b}.of-infos b{font-size:14px}
    .of-prog{background:#f4f6fc;border-radius:14px;padding:16px 18px;line-height:1.7;color:#475569;font-size:14px}
    .of-card{position:sticky;top:90px;border:1px solid #e6e9f5;border-radius:22px;padding:26px;box-shadow:0 18px 40px rgba(24,0,173,.08)}
    .of-prix{font-size:34px;font-weight:700;color:#1800ad}.of-prix small{font-size:14px;color:#64748b;font-weight:400}
    .of-prix s{font-size:17px;color:#94a3b8;margin-right:6px}
    .of-promo{display:inline-block;background:#fee2e2;color:#991b1b;font-weight:700;font-size:12px;padding:4px 10px;border-radius:8px;margin-bottom:10px}
    .of-btn{display:block;text-align:center;background:#1800ad;color:#fff;text-decoration:none;font-weight:700;padding:14px;border-radius:30px;margin-top:18px;transition:.2s}.of-btn:hover{background:#2a14d4}
    .of-btn.l{background:#fff;color:#1800ad;border:1.5px solid #1800ad;margin-top:10px}
    .of-note{font-size:14px;margin:6px 0 0}
    .of-avis{border-bottom:1px solid #e6e9f5;padding:14px 0;font-size:14px}.of-avis small{color:#64748b}
    .of-sim{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
    .of-sim a{display:block;text-decoration:none;color:inherit;border:1px solid #e6e9f5;border-radius:16px;padding:16px;transition:.2s}.of-sim a:hover{transform:translateY(-3px);box-shadow:0 12px 26px rgba(24,0,173,.1)}
    .of-sim b{display:block;margin-bottom:4px}.of-sim span{font-size:13px;color:#64748b}
    @media(max-width:860px){.of-grid{grid-template-columns:1fr}.of-card{position:static}.of-sim{grid-template-columns:1fr}.of-infos{grid-template-columns:1fr}}
  </style>
</head>
<body>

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

  <div class="of">
  <?php if (!$o): ?>
    <p class="fil"><a href="index.php">Accueil</a> / <a href="offres.php">Explorer</a></p>
    <h1><?= $erreur ? 'Oups, un souci technique' : 'Offre introuvable' ?></h1>
    <p><?= e($erreur ?: "Cette offre n'existe pas ou n'est plus disponible.") ?></p>
    <a class="of-btn" style="max-width:280px" href="offres.php">Voir toutes les offres</a>
  <?php else: ?>
    <p class="fil"><a href="index.php">Accueil</a> / <a href="offres.php">Explorer</a> / <?= e($o['nom']) ?></p>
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
        <a class="of-btn" href="reserver.php?id=<?= urlencode($o['idprestation']) ?>">Réserver</a>
        <a class="of-btn l" href="a-propos.php">Contacter un conseiller</a>
        <a class="of-btn l" href="offres.php">← Retour aux offres</a>
      </aside>
    </div>

    <?php if ($similaires): ?>
      <h2>Ces offres pourraient vous plaire</h2>
      <div class="of-sim">
        <?php foreach ($similaires as $s): ?>
          <a href="offre.php?id=<?= urlencode($s['idprestation']) ?>"><b><?= e($s['nom']) ?></b><span><?= e($s['ville']) ?> · dès <?= e(eur($s['prix_final'])) ?></span></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
  </div>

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