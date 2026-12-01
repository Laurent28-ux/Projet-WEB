    <div class="register-card">
        <!-- Logo Click & Go -->
        <div class="logo-container">
            <div class="logo-box">
                <span class="logo-click">CLICK</span>
                <span class="logo-amp">&amp;</span>
                <span class="logo-go">GO <i class="fa-solid fa-plane"></i></span>
            </div>
        </div>

        <div class="register-header">
            <h1>Créer un compte</h1>
            <p>Rejoignez Click &amp; Go et préparez vos prochains voyages.</p>
        </div>

        <?php if ($erreur !== ''): ?>
            <div class="alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?php echo htmlspecialchars($erreur); ?></span>
            </div>
        <?php endif; ?>

        <form action="<?= url('inscription') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">
            <div class="name-row">
                <div class="form-group">
                    <label for="prenom">Prénom</label>
                    <div class="input-wrapper">
                        <i class="fa-regular fa-user input-icon"></i>
                        <input type="text" id="prenom" name="prenom" class="form-control no-right-icon"
                               placeholder="Marie" maxlength="50"
                               value="<?php echo htmlspecialchars($old['prenom'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="nom">Nom</label>
                    <div class="input-wrapper">
                        <i class="fa-regular fa-user input-icon"></i>
                        <input type="text" id="nom" name="nom" class="form-control no-right-icon"
                               placeholder="Dupont" maxlength="50"
                               value="<?php echo htmlspecialchars($old['nom'] ?? ''); ?>" required>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="email">Adresse e-mail</label>
                <div class="input-wrapper">
                    <i class="fa-regular fa-envelope input-icon"></i>
                    <input type="email" id="email" name="email" class="form-control no-right-icon"
                           placeholder="marie@exemple.com" maxlength="50"
                           value="<?php echo htmlspecialchars($old['email'] ?? ''); ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="mot_de_passe">Mot de passe</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control"
                           placeholder="Minimum 6 caractères" required>
                    <i class="fa-regular fa-eye toggle-password" id="togglePwd1" onclick="basculerMotDePasse('mot_de_passe', 'togglePwd1')"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="confirmer_mdp">Confirmer le mot de passe</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input type="password" id="confirmer_mdp" name="confirmer_mdp" class="form-control"
                           placeholder="Répétez votre mot de passe" required>
                    <i class="fa-regular fa-eye toggle-password" id="togglePwd2" onclick="basculerMotDePasse('confirmer_mdp', 'togglePwd2')"></i>
                </div>
            </div>

            <label class="terms-check">
                <input type="checkbox" name="conditions" required>
                <span>J'accepte les <a href="#">conditions générales d'utilisation</a> et la <a href="#">politique de confidentialité</a>.</span>
            </label>

            <button type="submit" class="btn-submit">
                Créer mon compte <i class="fa-solid fa-arrow-right"></i>
            </button>
        </form>

        <div class="login-footer">
            Vous avez déjà un compte ? <a href="<?= url('login') ?><?php echo $redirect ? '?redirect=' . urlencode($redirect) : ''; ?>">Se connecter</a>
        </div>
    </div>

    <script>
        function basculerMotDePasse(idChamp, idIcone) {
            const champ = document.getElementById(idChamp);
            const icone = document.getElementById(idIcone);

            if (champ.type === 'password') {
                champ.type = 'text';
                icone.classList.remove('fa-eye');
                icone.classList.add('fa-eye-slash');
            } else {
                champ.type = 'password';
                icone.classList.remove('fa-eye-slash');
                icone.classList.add('fa-eye');
            }
        }
    </script>
