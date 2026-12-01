<?php
namespace App\Models;

use App\Core\Database;

class Destination
{
    /** Toutes les destinations, avec le nombre d'offres disponibles et le prix de départ. */
    public static function toutes(): array
    {
        return Database::pdo()->query("SELECT de.iddestination, de.pays, de.ville, de.description, de.categorie,
                COUNT(pr.idprestation) AS nb_offres, MIN(pr.prix) AS prix_min
            FROM destination de LEFT JOIN prestation pr ON pr.iddestination = de.iddestination AND pr.disponibilite = 1
            GROUP BY de.iddestination, de.pays, de.ville, de.description, de.categorie
            ORDER BY de.pays, de.ville")->fetchAll();
    }
}
