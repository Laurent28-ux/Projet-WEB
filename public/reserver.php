<?php
session_start();
require_once 'config.php';

$id = (string)($_GET['id'] ?? $_POST['id'] ?? '');
// Réservation réservée aux clients connectés : on revient ici après la connexion
if (!isset($_SESSION['user_id'])) { header('Location: login.php?redirect=' . urlencode('reserver.php?id=' . $id)); exit(); }
if (($_SESSION['user_role'] ?? '') === 'admin') { header('Location: accueil_admin.php'); exit(); }
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }

$o = null; $erreur = '';
try {
    $pdo = getPdo();
    $o = chargerOffre($pdo, $id);
    if ($o) {
        $t = typeKey($o['type']);
        $prixU = round($o['prix'] * (1 - $o['reduction'] / 100));
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
                $erreur = "Session expirée, veuillez réessayer.";
            } elseif (!isset($_POST['conditions'])) {
                $erreur = "Veuillez accepter les conditions de réservation.";
            } else {
                $nb      = max(1, min(9, (int)($_POST['voyageurs'] ?? 1)));
                $nuits   = $t === 'hebergement' ? max(1, min(30, (int)($_POST['nuits'] ?? 1))) : 0;
                $montant = $prixU * ($t === 'hebergement' ? $nuits : $nb);   // calculé côté serveur
                $idr = null;
                for ($i = 0; $i < 3 && $idr === null; $i++) {
                    try {
                        $pdo->beginTransaction();
                        $nr = prochainId($pdo, 'reservation', 'idreservation', 'R');
                        $np = prochainId($pdo, 'paiement', 'idpaiement', 'PA');
                        $nd = prochainId($pdo, 'document', 'iddocument', 'DOC');
                        $pdo->prepare("INSERT INTO paiement (idpaiement, date_paiement, montant, statut, reference_paiement) VALUES (?, NOW(), ?, 'En attente', ?)")
                            ->execute([$np, $montant, 'REF' . substr($np, 2)]);
                        $pdo->prepare("INSERT INTO document (iddocument, typedocument, dategeneration, fichier) VALUES (?, 'Facture', CURDATE(), ?)")
                            ->execute([$nd, "document.php?id=$nr&type=facture"]);
                        $pdo->prepare("INSERT INTO reservation (idreservation, datereservation, statut, montant_total, idclient, idpaiement, iddocument, nb_voyageurs, nb_nuits)
                                       VALUES (?, NOW(), 'En attente', ?, ?, ?, ?, ?, ?)")
                            ->execute([$nr, $montant, $_SESSION['user_id'], $np, $nd, $nb, $nuits]);
                        $pdo->prepare("INSERT INTO `concernée` (idreservation, idprestation) VALUES (?, ?)")->execute([$nr, $o['idprestation']]);
                        $pdo->commit();
                        $idr = $nr;
                    } catch (PDOException $ex) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        if ($ex->getCode() !== '23000') throw $ex;   // doublon d'identifiant : on réessaie
                    }
                }
                if ($idr) {
                    $_SESSION['flash'] = "Réservation CG-$idr enregistrée. Confirmez-la pour obtenir vos documents et votre facture.";
                    header('Location: espace_client.php#reservations'); exit();
                }
                $erreur = "Impossible d'enregistrer la réservation. Réessayez.";
            }
        }
    }
} catch (PDOException $ex) {
    error_log('Réservation : ' . $ex->getMessage());
    $erreur = "Un problème technique est survenu. Avez-vous lancé le script clickgo_reservation_patch.sql ?";
}

if ($o) {
    $lieu = trim($o['ville'] . ($o['pays'] ? ', ' . $o['pays'] : ''), ', ');
    $detail = $t === 'voyage' ? 'Du ' . dfr(strtotime($o['date_depart'])) . ' au ' . dfr(strtotime($o['date_retour']))
        : ($t === 'vol' ? $o['compagnie'] . ' · ' . dfr(strtotime($o['depart']))
        : ($t === 'hebergement' ? $o['nom_etablissement'] . ' · ' . rtrim(rtrim($o['etoiles'], '0'), '.') . '★'
        : $o['lieu'] . ' · ' . dfr(strtotime($o['creneau']))));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Réserver - Click &amp; Go</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;700&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
  <style>
    .rs{max-width:1000px;margin:0 auto;padding:24px 5vw 60px;font-family:'DM Sans',sans-serif;color:#1e1b4b}
    .rs h1{font-family:'Playfair Display',serif;font-size:32px;margin:6px 0 22px}
    .rs-grid{display:grid;grid-template-columns:1.4fr 1fr;gap:30px;align-items:start}
    .rs-box{border:1px solid #e6e9f5;border-radius:20px;padding:24px;background:#fff}
    .rs-offre{display:flex;gap:16px;align-items:center;margin-bottom:22px}
    .rs-img{width:120px;height:90px;border-radius:14px;overflow:hidden;flex-shrink:0;background:#eef2ff}.rs-img img{width:100%;height:100%;object-fit:cover}.rs-img div{min-height:90px!important;font-size:14px!important}
    .rs-offre h2{font-size:18px}.rs-offre p{font-size:13px;color:#64748b;margin-top:3px}
    .rs label.f{display:block;font-size:13px;font-weight:700;color:#1800ad;margin:14px 0 6px}
    .rs select,.rs input[type=number]{width:100%;padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:12px;font-size:14px;background:#f8fafc}
    .rs-cond{display:flex;gap:10px;align-items:flex-start;font-size:13px;color:#64748b;margin:20px 0}
    .rs-btn{width:100%;background:#1800ad;color:#fff;border:0;border-radius:30px;padding:15px;font-size:15px;font-weight:700;cursor:pointer;transition:.2s}.rs-btn:hover{background:#2a14d4}
    .rs-err{background:#fee2e2;color:#991b1b;border-left:4px solid #dc2626;padding:12px 16px;border-radius:10px;font-size:14px;margin-bottom:18px}
    .rs-tot{font-size:36px;font-weight:700;color:#1800ad;margin:6px 0 14px}.rs-line{display:flex;justify-content:space-between;font-size:14px;padding:8px 0;border-bottom:1px solid #eef0f8}
    .rs-etapes{font-size:13px;color:#64748b;line-height:1.7;margin-top:16px;padding-left:18px}
    @media(max-width:860px){.rs-grid{grid-template-columns:1fr}}
  </style>
</head>
<body>
  <header>
    <a href="index.php"><img class="logo-image" src="img/logo.jpg" alt="Click &amp; Go"></a>
    <nav><a href="index.php">Accueil</a><a class="actif" href="offres.php">Explorer</a><a href="guides.php">Guides</a><a href="a-propos.php">À propos</a></nav>
    <div class="compte"><?php include 'navbar_auth.php'; ?></div>
  </header>

  <div class="rs">
  <?php if (!$o): ?>
    <h1><?= $erreur ? 'Oups, un souci technique' : 'Offre introuvable' ?></h1>
    <p><?= e($erreur ?: "Cette offre n'existe pas ou n'est plus disponible.") ?></p>
    <p><a href="offres.php">← Voir toutes les offres</a></p>
  <?php else: ?>
    <h1>Finaliser votre réservation</h1>
    <?php if ($erreur): ?><div class="rs-err"><?= e($erreur) ?></div><?php endif; ?>
    <form method="POST" class="rs-grid" id="rs-form">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="id" value="<?= e($o['idprestation']) ?>">
      <div class="rs-box">
        <div class="rs-offre">
          <div class="rs-img"><?= visuel($o['ville'], $o['nom'], $o['type']) ?></div>
          <div><h2><?= e($o['nom']) ?></h2><p><?= e($lieu) ?></p><p><?= e($detail) ?></p></div>
        </div>
        <label class="f" for="voyageurs">Nombre de voyageurs</label>
        <select name="voyageurs" id="voyageurs"><?php for ($n = 1; $n <= 9; $n++): ?><option value="<?= $n ?>" <?= (int)($_POST['voyageurs'] ?? 1) === $n ? 'selected' : '' ?>><?= $n ?></option><?php endfor; ?></select>
        <?php if ($t === 'hebergement'): ?>
          <label class="f" for="nuits">Nombre de nuits</label>
          <input type="number" name="nuits" id="nuits" min="1" max="30" value="<?= max(1, (int)($_POST['nuits'] ?? 1)) ?>">
        <?php endif; ?>
        <label class="rs-cond"><input type="checkbox" name="conditions" required> <span>J'accepte les conditions de réservation de Click &amp; Go.</span></label>
        <button class="rs-btn" type="submit">Réserver en un clic</button>
      </div>
      <aside class="rs-box">
        <div class="rs-line"><span>Prix unitaire</span><b><?= e(eur($prixU)) ?> / <?= $t === 'hebergement' ? 'nuit' : 'pers.' ?></b></div>
        <div class="rs-line"><span>Total</span><span></span></div>
        <div class="rs-tot" id="total" data-unit="<?= (int)$prixU ?>" data-type="<?= e($t) ?>"><?= e(eur($prixU)) ?></div>
        <ol class="rs-etapes"><li>Vous réservez ici.</li><li>Dans votre espace, vous enregistrez vos voyageurs si besoin.</li><li>Vous confirmez : vos documents et votre facture sont disponibles.</li></ol>
      </aside>
    </form>
    <script>
      const f = document.getElementById('rs-form'), tot = document.getElementById('total');
      function maj() {
        const u = +tot.dataset.unit, v = +f.voyageurs.value, n = f.nuits ? Math.max(1, +f.nuits.value || 1) : 1;
        tot.textContent = (tot.dataset.type === 'hebergement' ? u * n : u * v).toLocaleString('fr-FR') + ' €';
      }
      f.addEventListener('input', maj); maj();
    </script>
  <?php endif; ?>
  </div>

  <footer>
    <div class="colonnes">
      <div><a href="index.php"><img class="logo-image" src="img/logo.jpg" alt="Click &amp; Go"></a><p>Le monde à portée de clic.</p></div>
      <div><h3>Réserver</h3><a href="offres.php?categorie=vols">Vols</a><a href="offres.php?categorie=hebergements">Hébergements</a><a href="offres.php?categorie=voyages">Voyages tout prêts</a><a href="offres.php?categorie=activites">Activités</a></div>
      <div><h3>Découvrir</h3><a href="destinations.php">Destinations</a><a href="guides.php">Guides et conseils</a><a href="a-propos.php">À propos et contact</a></div>
    </div>
    <p class="copyright">© 2026 Click &amp; Go</p>
  </footer>
</body>
</html>