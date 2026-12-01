    <div class="login-card">
        <!-- Logo Click & Go -->
        <div class="logo-container">
            <div class="logo-box">
                <span class="logo-click">CLICK</span>
                <span class="logo-amp">&amp;</span>
                <span class="logo-go">GO <i class="fa-solid fa-plane"></i></span>
            </div>
        </div>

        <div class="login-header">
            <h1>Bon retour parmi nous</h1>
            <p>Connectez-vous pour accéder à votre espace voyage.</p>
        </div>

        <!-- Affichage dynamique des erreurs PHP -->
        <?php if ($erreur !== ''): ?>
            <div class="alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?php echo htmlspecialchars($erreur); ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= url('login') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">
            <div class="form-group">
                <label for="email">Adresse e-mail</label>
                <div class="input-wrapper">
                    <i class="fa-regular fa-envelope input-icon"></i>
                    <input type="email" id="email" name="email" class="form-control"
                           placeholder="marie@exemple.com"
                           value="<?php echo htmlspecialchars($old['email'] ?? ''); ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="mot_de_passe">Mot de passe</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control"
                           placeholder="••••••••" required>
                    <i class="fa-regular fa-eye toggle-password" id="togglePwd" onclick="afficherMotDePasse()"></i>
                </div>
            </div>

            <div class="form-options">
                <label class="remember-me">
                    <input type="checkbox" name="souvenir"> Se souvenir de moi
                </label>
                <a href="#" class="forgot-link">Mot de passe oublié ?</a>
            </div>

            <button type="submit" class="btn-submit">
                Se connecter <i class="fa-solid fa-arrow-right"></i>
            </button>
        </form>

        <div class="register-footer">
            Pas encore de compte ? <a href="<?= url('inscription') ?><?php echo $redirect ? '?redirect=' . urlencode($redirect) : ''; ?>">Créer un compte</a>
        </div>
    </div>

    <script>
        function afficherMotDePasse() {
            const champ = document.getElementById('mot_de_passe');
            const icone = document.getElementById('togglePwd');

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
