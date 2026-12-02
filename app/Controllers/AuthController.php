<?php

// Cookie de session temporaire : le navigateur la supprime à sa fermeture.
session_set_cookie_params(0);
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['utilisateur'] = $_POST['prenom'];
    header('Location: ../views/recherche/recherche.php');
    exit();
}