<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Client;

/** Connexion, inscription et déconnexion. */
class AuthController extends Controller
{
    private const FONTS = 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap';

    public function login(): void
    {
        if (auth_user()) { $this->redirect('/'); }
        $redirect = $this->redirectParam();
        $erreur = ''; $old = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $mdp   = $_POST['mot_de_passe'] ?? '';
            $old   = ['email' => $email];
            if (!csrf_check())                              { $erreur = "Session expirée, veuillez réessayer."; }
            elseif ($email === '' || $mdp === '')           { $erreur = "Veuillez remplir tous les champs."; }
            elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $erreur = "Adresse e-mail invalide."; }
            else {
                try {
                    $session = Client::authentifier($email, $mdp);
                } catch (\PDOException $e) {
                    error_log('Connexion : ' . $e->getMessage());
                    $session = null; $erreur = "Connexion impossible pour le moment. Réessayez plus tard.";
                }
                if ($session) {
                    session_regenerate_id(true);   // protection contre la fixation de session
                    $_SESSION = $session;
                    $this->redirect($session['user_role'] === 'admin' ? 'admin' : ($redirect ?: '/'));
                }
                $erreur = $erreur ?: "Adresse e-mail ou mot de passe incorrect.";
            }
        }
        $this->view('auth/login', compact('erreur', 'redirect', 'old'),
            ['title' => 'Click & Go - Connexion', 'navbar' => false, 'footer' => false, 'site_css' => false, 'fa' => true,
             'fonts' => self::FONTS, 'styles' => ['css/auth-login.css']]);
    }

    public function inscription(): void
    {
        if (auth_user()) { $this->redirect('/'); }
        $redirect = $this->redirectParam();
        $erreur = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $prenom = trim($_POST['prenom'] ?? ''); $nom = trim($_POST['nom'] ?? ''); $email = trim($_POST['email'] ?? '');
            $mdp = $_POST['mot_de_passe'] ?? ''; $confirmer = $_POST['confirmer_mdp'] ?? '';

            if (!csrf_check())                                  { $erreur = "Session expirée, veuillez réessayer."; }
            elseif ($prenom === '' || $nom === '' || $email === '' || $mdp === '' || $confirmer === '') { $erreur = "Veuillez remplir tous les champs obligatoires."; }
            elseif (mb_strlen($prenom) > 50 || mb_strlen($nom) > 50 || mb_strlen($email) > 50) { $erreur = "Le prénom, le nom et l'e-mail sont limités à 50 caractères."; }
            elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $erreur = "Veuillez saisir une adresse e-mail valide."; }
            elseif (strlen($mdp) < 6)                           { $erreur = "Le mot de passe doit contenir au moins 6 caractères."; }
            elseif ($mdp !== $confirmer)                        { $erreur = "Les deux mots de passe ne correspondent pas."; }
            elseif (!isset($_POST['conditions']))               { $erreur = "Vous devez accepter les conditions pour créer un compte."; }
            else {
                try {
                    if (Client::emailExiste($email)) {
                        $erreur = "Cette adresse e-mail est déjà associée à un compte.";
                    } elseif (($id = Client::creer($prenom, $nom, $email, $mdp)) === null) {
                        $erreur = "Impossible de créer le compte pour le moment. Réessayez.";
                    } else {
                        session_regenerate_id(true);
                        $_SESSION = ['user_id' => $id, 'user_prenom' => $prenom, 'user_nom' => $nom, 'user_email' => $email, 'user_role' => 'client'];
                        $this->redirect($redirect ?: '/');
                    }
                } catch (\PDOException $e) {
                    error_log('Inscription : ' . $e->getMessage());
                    $erreur = "Erreur lors de la création du compte. Réessayez plus tard.";
                }
            }
        }
        $old = $_SERVER['REQUEST_METHOD'] === 'POST' ? ['prenom' => $_POST['prenom'] ?? '', 'nom' => $_POST['nom'] ?? '', 'email' => $_POST['email'] ?? ''] : [];
        $this->view('auth/inscription', compact('erreur', 'redirect', 'old'),
            ['title' => 'Click & Go - Créer un compte', 'navbar' => false, 'footer' => false, 'site_css' => false, 'fa' => true,
             'fonts' => self::FONTS, 'styles' => ['css/auth-inscription.css']]);
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        header('Location: ' . url('/'));
        exit();
    }
}
