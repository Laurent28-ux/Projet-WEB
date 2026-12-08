  <main>

    <!-- ===== BANDEAU ===== -->
    <section class="hero">
      <div>
        <h1>
          <span>Partir prend un clic.</span>
          <span>Le reste, c'est notre métier.</span>
        </h1>
        <p class="chapeau">Click &amp; Go réunit les conseils d'une vraie agence et la simplicité de la réservation en ligne.</p>
      </div>

      <div class="billet" aria-hidden="true">
        <div class="billet-corps">
          <p class="billet-titre">Carte d'embarquement</p>
          <div class="trajet">
            <div><span>De</span><strong>Votre salon</strong></div>
            <svg viewBox="0 0 90 24">
              <line x1="0" y1="12" x2="68" y2="12" stroke="#80b1f2" stroke-width="2" stroke-dasharray="2 6" stroke-linecap="round"/>
              <path d="M90 12 L68 2 L73 12 L68 22 Z" fill="#1800ad"/>
            </svg>
            <div><span>Vers</span><strong>Partout</strong></div>
          </div>
          <dl class="infos">
            <div><dt>Passager</dt><dd>Vous</dd></div>
            <div><dt>Porte</dt><dd>1 clic</dd></div>
            <div><dt>Départ</dt><dd>Maintenant</dd></div>
          </dl>
        </div>
        <div class="billet-souche">
          <span>CG 2026</span>
          <div class="code-barres"></div>
        </div>
      </div>
    </section>

    <!-- ===== PARCOURS : le tracé de vol est dessiné par le JavaScript ===== -->
    <section class="parcours" aria-label="Notre parcours">

      <svg class="trace" aria-hidden="true">
        <path class="fond"></path>
        <path class="fait"></path>
        <g class="avion"><path d="M14 0 L-9 -10 L-5 0 L-9 10 Z"></path></g>
      </svg>

<?php foreach ($escales as [$titre, $texte]): ?>
      <article class="escale">
        <span class="repere"></span>
        <div class="texte">
          <h2><?= e($titre) ?></h2>
          <p><?= e($texte) ?></p>
        </div>
      </article>

<?php endforeach; ?>
      <article class="escale">
        <span class="repere"></span>
        <div class="texte">
          <h2>L'équipage</h2>
          <p>Une équipe d'étudiants qui construit Click &amp; Go, de la page d'accueil à la réservation.</p>
          <ul class="equipage">
<?php foreach ($equipage as $m): ?>
            <li>
              <span class="initiales"><?= e($m['initiales']) ?></span>
              <div>
                <strong><?= e($m['nom']) ?></strong>
                <span><?= e($m['role']) ?></span>
              </div>
            </li>
<?php endforeach; ?>
          </ul>
        </div>
      </article>

      <article class="escale arrivee">
        <span class="repere"></span>
        <div class="texte">
          <h2>Vous êtes arrivé</h2>
          <p>Il ne reste qu'à choisir votre destination.</p>
          <a class="bouton bouton-plein" href="#contact">Écrire à un conseiller</a>
        </div>
      </article>

    </section>

    <!-- ===== CONTACT ===== -->
    <section class="contact" id="contact">
      <div class="contact-infos">
        <h2>Parlons de votre prochain voyage</h2>
        <p>Une question sur une offre, une réservation ou une destination ? Écrivez-nous, un conseiller vous répond rapidement.</p>
        <ul class="coordonnees">
<?php foreach ($coordonnees as $libelle => $valeur): ?>
          <li><span><?= e($libelle) ?></span><strong><?= e($valeur) ?></strong></li>
<?php endforeach; ?>
        </ul>
      </div>

      <div class="carte-contact">
<?php if ($erreurs): ?>
        <ul class="erreurs" role="alert">
<?php foreach ($erreurs as $erreur): ?>
          <li><?= e($erreur) ?></li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
        <form id="form-contact" method="post" action="<?= url('a-propos') ?>#contact"<?= $envoye ? ' hidden' : '' ?>>
          <?= csrf_field() ?>
          <label>
            Votre nom
            <input type="text" name="nom" maxlength="100" value="<?= e($anciennes['nom']) ?>" required>
          </label>
          <label>
            Votre e-mail
            <input type="email" name="email" maxlength="150" value="<?= e($anciennes['email']) ?>" required>
          </label>
          <label>
            Sujet
            <select name="sujet">
<?php foreach ($sujets as $s): ?>
              <option<?= $anciennes['sujet'] === $s ? ' selected' : '' ?>><?= e($s) ?></option>
<?php endforeach; ?>
            </select>
          </label>
          <label>
            Votre message
            <textarea name="message" maxlength="2000" required><?= e($anciennes['message']) ?></textarea>
          </label>
          <button type="submit">Envoyer le message</button>
        </form>

        <div class="merci" id="contact-ok" tabindex="-1"<?= $envoye ? '' : ' hidden' ?>>
          <svg viewBox="0 0 70 70" aria-hidden="true">
            <circle cx="35" cy="35" r="31"></circle>
            <path d="M21 36 L31 46 L50 25"></path>
          </svg>
          <h3>Merci <span id="prenom"><?= e((string)$prenom) ?></span>, c'est parti</h3>
          <p>Votre message est bien envoyé. Un conseiller vous répond rapidement.</p>
        </div>
      </div>
    </section>

  </main>
