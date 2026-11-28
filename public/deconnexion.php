<?php
session_start();

// Vide la session
$_SESSION = [];

// Supprime le cookie de session côté navigateur
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// Détruit la session côté serveur
session_destroy();

// Retour à l'accueil
header('Location: index.php');
exit();