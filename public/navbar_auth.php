<?php
// À inclure dans <div class="compte"> de l'en-tête, à la place des deux boutons.
// Prérequis : session_start() en toute première ligne de la page qui inclut ce fichier.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$connecte = isset($_SESSION['user_id']);
if ($connecte) {
    $est_admin = ($_SESSION['user_role'] ?? '') === 'admin';
    $lien      = $est_admin ? 'accueil_admin.php' : 'espace_client.php';
    // Prénom pour un client, nom pour un admin (la table administrateur n'a pas de prénom)
    $affiche   = ($_SESSION['user_prenom'] ?? '') !== '' ? $_SESSION['user_prenom'] : ($_SESSION['user_nom'] ?? 'Mon espace');
}
?>
<?php if ($connecte): ?>
    <a class="bouton bouton-plein" href="<?php echo $lien; ?>"><?php echo htmlspecialchars($affiche); ?></a>
    <a class="bouton bouton-contour" href="deconnexion.php">Déconnexion</a>
<?php else: ?>
    <a class="bouton bouton-contour" href="login.php">Se connecter</a>
    <a class="bouton bouton-plein" href="inscription.php">S'inscrire</a>
<?php endif; ?>