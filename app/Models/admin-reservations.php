<?php
require_once __DIR__ . "/connexion.php";

$reservations = $pdo->query("
    SELECT * FROM vue_reservation ORDER BY datereservation DESC
")->fetchAll(PDO::FETCH_ASSOC);