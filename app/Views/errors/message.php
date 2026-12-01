<div style="max-width:720px;margin:60px auto;padding:0 20px;font-family:'DM Sans',Arial,sans-serif;color:#1e1b4b">
  <h1 style="font-size:26px;margin-bottom:10px"><?= e($titre) ?></h1>
  <?php if ($message): ?><p><?= e($message) ?></p><?php endif; ?>
  <?php if ($detail): ?><p style="margin-top:14px;font-size:13px;color:#64748b">Détail technique : <?= e($detail) ?></p><?php endif; ?>
  <p style="margin-top:22px"><a href="<?= url('/') ?>" style="color:#1800ad;font-weight:700">← Retour à l'accueil</a></p>
</div>
