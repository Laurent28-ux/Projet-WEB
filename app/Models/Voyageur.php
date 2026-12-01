<?php
namespace App\Models;

use App\Core\Database;

/** Voyageurs enregistrés par un client (table voyageur). */
class Voyageur
{
    public static function duClient(string $idc): array
    {
        $st = Database::pdo()->prepare("SELECT idvoyageur, prenom, nom, date_naissance FROM voyageur WHERE idclient = :c ORDER BY nom, prenom");
        $st->execute(['c' => $idc]);
        return $st->fetchAll();
    }

    public static function nombre(string $idc): int
    {
        $st = Database::pdo()->prepare("SELECT COUNT(*) FROM voyageur WHERE idclient = :c");
        $st->execute(['c' => $idc]);
        return (int)$st->fetchColumn();
    }

    public static function ajouter(string $idc, string $prenom, string $nom, string $naissance): void
    {
        $id = Database::nextId('voyageur', 'idvoyageur', 'V');
        Database::pdo()->prepare("INSERT INTO voyageur (idvoyageur, idclient, prenom, nom, date_naissance) VALUES (?, ?, ?, ?, ?)")
            ->execute([$id, $idc, $prenom, $nom, $naissance]);
    }

    public static function supprimer(string $idc, string $idv): void
    {
        Database::pdo()->prepare("DELETE FROM voyageur WHERE idvoyageur = ? AND idclient = ?")->execute([$idv, $idc]);
    }
}
