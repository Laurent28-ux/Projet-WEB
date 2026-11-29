<?php
session_start();

// Si l'utilisateur est déjà connecté, on le redirige vers l'accueil
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

/* ============================================================
   CONFIGURATION — à adapter si besoin (un seul endroit à modifier)
   ============================================================ */
// Connexion XAMPP par défaut : port 3306, utilisateur root, mot de passe vide
$db_host = 'localhost';
$db_port = '3306';        // MAMP sur Mac : '8889'
$db_name = 'clickgo';
$db_user = 'root';
$db_pass = '';            // MAMP sur Mac : 'root'

// Page à rejoindre après la connexion (pages du site uniquement)
$redirect = (string)($_POST['redirect'] ?? $_GET['redirect'] ?? '');
if (!preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9=&_%.-]*)?$/', $redirect)) { $redirect = ''; }

$erreur = '';

// Traitement du formulaire lors de la soumission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email        = trim($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';

    if ($email === '' || $mot_de_passe === '') {
        $erreur = "Veuillez remplir tous les champs.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = "Adresse e-mail invalide.";
    } else {
        try {
            $pdo = new PDO(
                "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4",
                $db_user,
                $db_pass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );

            $session = null;

            // 1) Recherche dans la table client
            $stmt = $pdo->prepare(
                "SELECT idclient, nom, prenom, email, motdepasse FROM client WHERE email = :email LIMIT 1"
            );
            $stmt->execute(['email' => $email]);
            $client = $stmt->fetch();

            if ($client && password_verify($mot_de_passe, $client['motdepasse'])) {
                $session = [
                    'user_id'     => $client['idclient'],
                    'user_nom'    => $client['nom'],
                    'user_prenom' => $client['prenom'],
                    'user_email'  => $client['email'],
                    'user_role'   => 'client',
                ];
            } elseif (!$client) {
                // 2) Sinon, recherche dans la table administrateur
                //    (nécessite la colonne motdepasse, voir le script ALTER TABLE)
                $stmt = $pdo->prepare(
                    "SELECT idadmin, nom, email, role, motdepasse FROM administrateur WHERE email = :email LIMIT 1"
                );
                $stmt->execute(['email' => $email]);
                $admin = $stmt->fetch();

                if ($admin && password_verify($mot_de_passe, $admin['motdepasse'])) {
                    $session = [
                        'user_id'     => $admin['idadmin'],
                        'user_nom'    => $admin['nom'],
                        'user_prenom' => '',
                        'user_email'  => $admin['email'],
                        'user_role'   => 'admin',   // $admin['role'] contient le détail du rôle
                    ];
                }
            }

            if ($session !== null) {
                // Protection contre la fixation de session
                session_regenerate_id(true);
                $_SESSION = $session;

                header('Location: ' . ($session['user_role'] === 'admin' ? 'accueil_admin.php' : ($redirect ?: 'index.php')));
                exit();
            }

            // Même message dans tous les cas (e-mail inconnu / mauvais mot de passe)
            $erreur = "Adresse e-mail ou mot de passe incorrect.";
        } catch (PDOException $e) {
            // Détail technique dans le journal d'erreurs Apache, message neutre à l'écran
            error_log('Connexion Click & Go : ' . $e->getMessage());
            $erreur = "Connexion impossible pour le moment. Réessayez plus tard.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Click &amp; Go - Connexion</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bleu-fonce: #1800ad;
            --bleu-clair: #80b1f2;
            --blanc: #ffffff;
            --bg-page: #f4f6fc;
            --texte-principal: #1e1b4b;
            --texte-secondaire: #64748b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        body {
            background-color: var(--bg-page);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background-image: radial-gradient(circle at 10% 20%, rgba(128, 177, 242, 0.25) 0%, transparent 40%),
                              radial-gradient(circle at 90% 80%, rgba(24, 0, 173, 0.1) 0%, transparent 40%);
        }

        .login-card {
            background: var(--blanc);
            width: 100%;
            max-width: 440px;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 15px 35px rgba(24, 0, 173, 0.08);
            animation: fadeInUp 0.6s ease-out;
        }

        /* --- LOGO ANIMÉ --- */
        .logo-container {
            display: flex;
            justify-content: center;
            margin-bottom: 28px;
        }

        .logo-box {
            display: flex;
            flex-direction: column;
            line-height: 1.1;
            font-weight: 800;
            font-size: 28px;
            letter-spacing: 1px;
        }

        .logo-click { color: var(--bleu-clair); text-align: left; }
        .logo-amp { color: var(--bleu-fonce); font-size: 32px; margin: -6px 0; text-align: center; }
        .logo-go {
            color: var(--bleu-clair);
            text-align: right;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
        }

        .logo-go i {
            color: var(--bleu-fonce);
            font-size: 22px;
            transform: rotate(45deg);
            animation: flyPlane 4s infinite ease-in-out;
        }

        .login-header {
            text-align: center;
            margin-bottom: 28px;
        }

        .login-header h1 {
            font-size: 24px;
            font-weight: 700;
            color: var(--bleu-fonce);
            margin-bottom: 6px;
        }

        .login-header p {
            font-size: 13px;
            color: var(--texte-secondaire);
        }

        /* --- MESSAGE D'ERREUR --- */
        .alert-error {
            background-color: #fee2e2;
            color: #dc2626;
            border-left: 4px solid #dc2626;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: shake 0.4s ease-in-out;
        }

        /* --- FORMULAIRE --- */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--bleu-fonce);
            margin-bottom: 8px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper i.input-icon {
            position: absolute;
            left: 16px;
            color: var(--texte-secondaire);
            font-size: 15px;
            transition: color 0.3s;
        }

        .form-control {
            width: 100%;
            padding: 14px 44px 14px 44px;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            font-size: 14px;
            color: var(--texte-principal);
            background-color: #f8fafc;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--bleu-fonce);
            background-color: var(--blanc);
            box-shadow: 0 0 0 4px rgba(128, 177, 242, 0.25);
        }

        .form-control:focus + i.input-icon,
        .input-wrapper:focus-within i.input-icon {
            color: var(--bleu-fonce);
        }

        .toggle-password {
            position: absolute;
            right: 16px;
            color: var(--texte-secondaire);
            cursor: pointer;
            font-size: 15px;
            transition: color 0.2s;
        }

        .toggle-password:hover {
            color: var(--bleu-fonce);
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 26px;
            font-size: 12px;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--texte-secondaire);
            cursor: pointer;
        }

        .remember-me input {
            accent-color: var(--bleu-fonce);
            width: 15px;
            height: 15px;
            cursor: pointer;
        }

        .forgot-link {
            color: var(--bleu-fonce);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s;
        }

        .forgot-link:hover {
            color: var(--bleu-clair);
        }

        .btn-submit {
            width: 100%;
            background-color: var(--bleu-fonce);
            color: var(--blanc);
            border: none;
            padding: 15px;
            border-radius: 30px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 6px 20px rgba(24, 0, 173, 0.25);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-submit:hover {
            background-color: var(--bleu-clair);
            color: var(--bleu-fonce);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(128, 177, 242, 0.45);
        }

        .register-footer {
            text-align: center;
            margin-top: 26px;
            padding-top: 20px;
            border-top: 1px solid #f0f2f5;
            font-size: 13px;
            color: var(--texte-secondaire);
        }

        .register-footer a {
            color: var(--bleu-fonce);
            font-weight: 700;
            text-decoration: none;
            transition: color 0.2s;
        }

        .register-footer a:hover {
            color: var(--bleu-clair);
        }

        /* --- ANIMATIONS --- */
        @keyframes fadeInUp {
            from { transform: translateY(25px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        @keyframes flyPlane {
            0%, 100% { transform: translateY(0px) rotate(45deg); }
            50% { transform: translateY(-4px) rotate(45deg); }
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-6px); }
            75% { transform: translateX(6px); }
        }
    </style>
</head>
<body>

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

        <form method="POST">
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">
            <div class="form-group">
                <label for="email">Adresse e-mail</label>
                <div class="input-wrapper">
                    <i class="fa-regular fa-envelope input-icon"></i>
                    <input type="email" id="email" name="email" class="form-control"
                           placeholder="marie@exemple.com"
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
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
            Pas encore de compte ? <a href="inscription.php<?php echo $redirect ? '?redirect=' . urlencode($redirect) : ''; ?>">Créer un compte</a>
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

</body>
</html>