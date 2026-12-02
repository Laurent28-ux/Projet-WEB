<?php
require_once __DIR__ . "/connexion.php";
$stmt = $pdo->query("SELECT * FROM vue_statistiques");
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
