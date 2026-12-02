<?php
require_once __DIR__ . "/connexion.php";

$stmt = $pdo->query("SELECT * FROM vue_destinations");
$stats = $stmt->fetch(PDO::FETCH_ASSOC);