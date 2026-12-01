<?php
namespace App\Core;

use PDO;
use RuntimeException;

/** Connexion unique à la base clickgo (réglages dans config/database.php). */
class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $fichier = ROOT_PATH . '/config/database.php';
            if (!is_file($fichier)) {
                throw new RuntimeException("Fichier config/database.php introuvable : copiez config/database.example.php en config/database.php.");
            }
            $c = require $fichier;
            $dsn = $c['dsn'] ?? "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4";
            self::$pdo = new PDO($dsn, $c['user'] ?? null, $c['pass'] ?? null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            if (isset($c['on_connect']) && is_callable($c['on_connect'])) { ($c['on_connect'])(self::$pdo); }
        }
        return self::$pdo;
    }

    /** Prochain identifiant d'une table : préfixe + numéro sur 3 chiffres (R004, PA004, DOC004...). */
    public static function nextId(string $table, string $colonne, string $prefixe): string
    {
        $st = self::pdo()->prepare("SELECT MAX(CAST(SUBSTRING(`$colonne`, " . (strlen($prefixe) + 1) . ") AS UNSIGNED)) FROM `$table` WHERE `$colonne` LIKE :p");
        $st->execute(['p' => $prefixe . '%']);
        return $prefixe . str_pad((string)((int)$st->fetchColumn() + 1), 3, '0', STR_PAD_LEFT);
    }
}
