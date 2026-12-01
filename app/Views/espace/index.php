<header class="top">
  <a href="<?= url('/') ?>"><img src="<?= asset('img/logo.jpg') ?>" alt="Click &amp; Go"></a>
  <nav>
    <a href="<?= url('offres') ?>?categorie=vols">Vols</a><a href="<?= url('offres') ?>?categorie=hebergements">Hébergements</a>
    <a href="<?= url('offres') ?>?categorie=voyages">Voyages tout prêts</a><a href="<?= url('offres') ?>?categorie=activites">Activités</a>
  </nav>
  <div class="me"><span>Bonjour <?= e($prenom) ?></span><span class="av"><?= e($initiales) ?></span></div>
</header>

<div class="layout">
  <aside class="side">
    <button data-go="reservations" class="on"><i class="fa-solid fa-suitcase-rolling"></i>Mes réservations</button>
    <button data-go="documents"><i class="fa-solid fa-file-lines"></i>Documents de voyage</button>
    <button data-go="voyageurs"><i class="fa-solid fa-users"></i>Voyageurs enregistrés</button>
    <button data-go="paiements"><i class="fa-solid fa-credit-card"></i>Paiements et factures</button>
    <button data-go="profil"><i class="fa-solid fa-user"></i>Mon profil</button>
    <button data-go="aide"><i class="fa-solid fa-headset"></i>Aide et contact</button>
    <a class="out" href="<?= url('deconnexion') ?>"><i class="fa-solid fa-right-from-bracket"></i>Se déconnecter</a>
  </aside>

  <main>
    <?php if ($erreurDb): ?><div class="empty"><i class="fa-solid fa-triangle-exclamation"></i><h3><?= e($erreurDb) ?></h3>Réessayez dans un instant.</div><?php endif; ?>

    <section class="hero rv">
      <div>
        <?php if ($next): ?>
          <small>VOTRE PROCHAIN VOYAGE</small>
          <h1><?= e($next['title']) ?></h1>
          <p><?= e($next['dest']) ?> · <?= e($next['quand']) ?></p>
          <div class="route"><span>Paris</span><div class="ln"><i class="fa-solid fa-plane"></i></div><span><?= e(explode(',', $next['dest'])[0] ?: 'Destination') ?></span></div>
          <?php $pct = $next['start'] > $next['dres'] ? max(4, min(100, round(($now - $next['dres']) / ($next['start'] - $next['dres']) * 100))) : 100; ?>
          <div class="bar"><i data-w="<?= (int)$pct ?>"></i></div>
          <button class="btnw" data-carnet="<?= e($nextId) ?>">Ouvrir le carnet de voyage</button>
        <?php else: ?>
          <small>BIENVENUE</small>
          <h1>Prêt pour votre prochaine aventure, <?= e($prenom) ?> ?</h1>
          <p>Vols, hébergements et activités : tout se réserve en un clic.</p>
          <a class="btnw" href="<?= url('offres') ?>">Explorer les offres</a>
        <?php endif; ?>
      </div>
      <div class="cd">
        <?php if ($next && $next['jours'] > 0): ?><b data-count="<?= (int)$next['jours'] ?>">0</b><span>jour<?= $next['jours'] > 1 ? 's' : '' ?> avant le départ</span>
        <?php elseif ($next): ?><b><i class="fa-solid fa-earth-europe"></i></b><span>Voyage en cours, bon séjour !</span>
        <?php else: ?><b><i class="fa-solid fa-compass"></i></b><span>Aucun départ prévu</span><?php endif; ?>
      </div>
    </section>

    <div class="stats">
      <div class="stat rv"><div class="ic"><i class="fa-solid fa-plane-up"></i></div><div><b data-count="<?= $nbAvenir ?>">0</b><span>voyage<?= $nbAvenir > 1 ? 's' : '' ?> à venir</span></div></div>
      <div class="stat rv"><div class="ic"><i class="fa-solid fa-file-circle-check"></i></div><div><b data-count="<?= count($docs) ?>">0</b><span>document<?= count($docs) > 1 ? 's' : '' ?> disponible<?= count($docs) > 1 ? 's' : '' ?></span></div></div>
      <div class="stat rv"><div class="ic"><i class="fa-solid fa-wallet"></i></div><div><b><?= e(eur($totalSolde)) ?></b><span>solde restant à payer</span></div></div>
    </div>

    <section class="panel" id="p-reservations">
      <div class="phead"><h2>Mes réservations</h2>
        <div class="tabs"><button data-tab="avenir" class="on">À venir</button><button data-tab="passe">Passées</button></div></div>
      <?php foreach ($resas as $id => $r): ?>
      <article class="resa rv" data-when="<?= $r['upcoming'] ? 'avenir' : 'passe' ?>">
        <div class="photo th-<?= e($r['theme']) ?>"><i class="fa-solid <?= e($r['icon']) ?> big"></i><span><i class="fa-solid fa-location-dot"></i> <?= e($r['dest'] ?: 'Destination à confirmer') ?></span></div>
        <div class="body">
          <div class="row1"><span class="kind"><?= e($r['kind']) ?> · <?= e($r['ref']) ?></span><span class="chip <?= e($r['sc']) ?>"><?= e($r['sl']) ?></span></div>
          <h3><?= e($r['title']) ?></h3>
          <p class="meta"><?= e($r['quand']) ?><?= $r['badge'] && $r['sc'] !== 'ko' ? ' · <b>' . e($r['badge']) . '</b>' : '' ?></p>
          <div class="pills">
            <?php foreach ($r['pills'] as $pl): ?><span class="pill"><?= e($pl) ?></span><?php endforeach; ?>
            <?php if ($r['solde'] > 0): ?><span class="pill due">Solde à payer : <?= e(eur($r['solde'])) ?></span><?php elseif ($r['paye'] && $r['sc'] !== 'ko'): ?><span class="pill">Payé · <?= e(eur($r['montant_total'])) ?></span><?php endif; ?>
          </div>
          <div class="acts">
            <?php if ($r['sc'] === 'wait'): ?><button class="b p" data-confirmer="<?= e($id) ?>" data-ref="<?= e($r['ref']) ?>" data-montant="<?= e(eur($r['montant_total'])) ?>">Confirmer ma réservation</button><?php endif; ?>
            <button class="b<?= $r['sc'] === 'wait' ? '' : ' p' ?>" data-carnet="<?= e($id) ?>">Carnet de voyage</button>
            <?php if ($r['sc'] === 'ok'): ?><button class="b" data-go="documents">Documents et facture</button><?php endif; ?>
            <?php if ($r['upcoming']): ?>
              <?php if (isset($r['types']['voyage'])): ?><button class="b" data-soon>Ajouter une activité</button><?php endif; ?>
              <button class="b" data-soon>Modifier</button>
              <button class="b l" data-annuler="<?= e($id) ?>" data-ref="<?= e($r['ref']) ?>">Annuler</button>
            <?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
      <div class="empty" id="vide" hidden><i class="fa-solid fa-suitcase-rolling"></i><h3>Rien à afficher ici pour le moment</h3><a class="b p" href="<?= url('offres') ?>">Réserver un voyage</a></div>

      <div class="phead" style="margin-top:30px"><h2 style="font-size:22px">Documents récents</h2></div>
      <div class="box rv">
        <?php foreach (array_slice($docs, 0, 3) as $d): ?>
          <div class="li"><span><?= e($d['type']) ?> – <?= e($d['ref']) ?></span><a href="<?= e($d['url']) ?>" target="_blank">Ouvrir</a></div>
        <?php endforeach; ?>
        <?php if (!$docs): ?><div class="li"><span>Aucun document pour le moment.</span></div><?php endif; ?>
      </div>
    </section>

    <section class="panel" id="p-documents" hidden>
      <div class="phead"><h2>Documents de voyage</h2></div>
      <div class="box">
        <?php foreach ($docs as $d): ?>
          <div class="li"><span><i class="fa-solid fa-file-pdf" style="color:var(--b)"></i> <?= e($d['type']) ?> – <?= e($d['ref']) ?><small>Disponible depuis le <?= e(dfr($d['date'])) ?> · à imprimer ou enregistrer en PDF</small></span><a href="<?= e($d['url']) ?>" target="_blank">Ouvrir</a></div>
        <?php endforeach; ?>
        <?php foreach ($enAttente as $ref): ?><div class="li lock"><span><i class="fa-solid fa-lock"></i> Billets, vouchers et facture – <?= e($ref) ?><small>Disponibles après la confirmation de la réservation</small></span></div><?php endforeach; ?>
        <?php if (!$docs && !$enAttente): ?><div class="li"><span>Vos billets, vouchers et factures apparaîtront ici.</span></div><?php endif; ?>
      </div>
    </section>

    <section class="panel" id="p-voyageurs" hidden>
      <div class="phead"><h2>Voyageurs enregistrés</h2></div>
      <form method="POST" action="<?= url('espace/voyageurs') ?>" class="fv">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input name="prenom" placeholder="Prénom" maxlength="50" required><input name="nom" placeholder="Nom" maxlength="50" required>
        <input type="date" name="naissance" max="<?= date('Y-m-d') ?>" required><button class="b p" type="submit">Ajouter</button>
      </form>
      <div class="box">
        <?php foreach ($voyageurs as $vo): $age = (int)date_diff(date_create($vo['date_naissance']), date_create('today'))->y; ?>
          <div class="li"><span><i class="fa-solid fa-user" style="color:var(--b)"></i> <b><?= e($vo['prenom'] . ' ' . $vo['nom']) ?></b><small>Né(e) le <?= e(dfr(strtotime($vo['date_naissance']))) ?> · <?= $age ?> ans · <?= $age < 12 ? 'enfant' : 'adulte' ?></small></span>
            <form method="POST" action="<?= url('espace/voyageurs/supprimer') ?>"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="idvoyageur" value="<?= e($vo['idvoyageur']) ?>"><button class="b l" type="submit">Supprimer</button></form></div>
        <?php endforeach; ?>
        <?php if (!$voyageurs): ?><div class="li"><span>Aucun voyageur enregistré. Ajoutez vos proches pour préparer vos voyages.</span></div><?php endif; ?>
      </div>
    </section>

    <section class="panel" id="p-paiements" hidden>
      <div class="phead"><h2>Paiements et factures</h2></div>
      <div class="box">
        <?php foreach ($resas as $id => $r): if ($r['sc'] === 'ko') continue; ?>
          <div class="li"><span><b><?= e($r['ref']) ?></b> · <?= e($r['title']) ?><small>Réf. <?= e($r['pref'] ?: '—') ?><?= $r['pdate'] ? ' · ' . e(dfr(strtotime($r['pdate']))) : '' ?></small></span>
            <span><b><?= e(eur($r['montant_total'])) ?></b> <span class="chip <?= $r['paye'] ? 'ok' : 'wait' ?>"><?= $r['paye'] ? 'Payé' : 'À régler' ?></span></span></div>
        <?php endforeach; ?>
        <?php if (!$resas): ?><div class="li"><span>Aucun paiement pour le moment.</span></div><?php endif; ?>
      </div>
    </section>

    <section class="panel" id="p-profil" hidden>
      <div class="phead"><h2>Mon profil</h2></div>
      <div class="grid2">
        <div class="kv"><span>Prénom</span><b><?= e($profil['prenom'] ?? $prenom) ?></b></div>
        <div class="kv"><span>Nom</span><b><?= e($profil['nom'] ?? $nomCli) ?></b></div>
        <div class="kv"><span>E-mail</span><b><?= e($profil['email'] ?? (auth_user()['email'] ?? '')) ?></b></div>
        <div class="kv"><span>Téléphone</span><b><?= e(($profil['telephone'] ?? '') ?: '—') ?></b></div>
        <div class="kv"><span>Préférences de voyage</span><b><?= e(($profil['preferences'] ?? '') ?: '—') ?></b></div>
        <div class="kv"><span>Identifiant client</span><b><?= e($idc) ?></b></div>
      </div>
    </section>

    <section class="panel" id="p-aide" hidden>
      <div class="phead"><h2>Aide et contact</h2><a class="b p" href="<?= url('a-propos.php') ?>">Contacter l'agence</a></div>
      <div class="box">
        <details><summary>Où trouver mes billets et ma facture ?</summary><p>Dans « Documents de voyage » : chaque document est téléchargeable dès sa génération.</p></details>
        <details><summary>Comment modifier ou ajouter une activité à mon voyage ?</summary><p>Contactez un conseiller depuis la page « À propos et contact » en indiquant votre référence de réservation (CG-…).</p></details>
        <details><summary>Comment annuler une réservation ?</summary><p>Dans « Mes réservations », cliquez sur « Annuler » sous la réservation concernée et confirmez.</p></details>
      </div>
    </section>
  </main>
</div>

<dialog id="carnet">
  <div class="dh"><h3 id="c-titre"></h3><p id="c-sous"></p></div>
  <div class="dbody"><div class="tl" id="c-steps"></div><div class="prog" id="c-prog" hidden></div></div>
  <div class="dfoot"><button class="b p" data-close>Fermer</button></div>
</dialog>

<dialog id="annul">
  <form method="POST" action="<?= url('reservations/annuler') ?>">
    <div class="dh"><h3>Annuler cette réservation ?</h3><p id="a-ref"></p></div>
    <div class="dbody">Cette action est définitive. Votre réservation passera au statut « Annulé ».</div>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="idreservation" id="a-id">
    <div class="dfoot"><button type="button" class="b" data-close>Garder ma réservation</button><button type="submit" class="b p" style="background:#b91c1c;border-color:#b91c1c">Oui, annuler</button></div>
  </form>
</dialog>

<dialog id="confirm">
  <form method="POST" action="<?= url('paiement/confirmer') ?>">
    <div class="dh"><h3>Confirmer cette réservation ?</h3><p id="cf-ref"></p></div>
    <div class="dbody">Montant : <b id="cf-montant"></b>. Une fois confirmée, votre facture, vos billets et vos vouchers sont disponibles dans « Documents de voyage ».<br><small style="color:var(--mut)">Démonstration : le paiement est enregistré sans prélèvement réel.</small></div>
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="idreservation" id="cf-id">
    <div class="dfoot"><button type="button" class="b" data-close>Plus tard</button><button type="submit" class="b p">Confirmer</button></div>
  </form>
</dialog>

<div id="toast" data-flash="<?= e($flash) ?>"></div>

<script>window.CARNETS = <?= json_encode($carnets, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
