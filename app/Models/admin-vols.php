<?php
require_once __DIR__ . "/connexion.php";
$stmt = $pdo->query("SELECT * FROM vue_vol");
$vols = $stmt->fetchAll(PDO::FETCH_ASSOC);
