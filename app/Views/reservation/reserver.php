<div class="rs">
  
    <h1>Finaliser votre réservation</h1>
    <?php if ($erreur): ?><div class="rs-err"><?= e($erreur) ?></div><?php endif; ?>
    <form method="POST" action="<?= url('reserver/' . urlencode($o['idprestation'])) ?>" class="rs-grid" id="rs-form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= e($o['idprestation']) ?>">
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
  
  </div>

  