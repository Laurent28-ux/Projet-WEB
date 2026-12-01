<?php
namespace App\Models;

use App\Core\Database;

class Paiement
{
    /**
     * Confirme une réservation « En attente » : le paiement passe à « Paye » (simulation, sans prélèvement réel)
     * et la réservation à « Confirmee ». Retourne true si la réservation a bien été confirmée.
     */
    public static function confirmer(string $idReservation, string $idClient): bool
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE paiement SET statut = 'Paye', date_paiement = NOW()
                       WHERE idpaiement = (SELECT idpaiement FROM reservation WHERE idreservation = :r AND idclient = :c AND statut = 'En attente')")
            ->execute(['r' => $idReservation, 'c' => $idClient]);
        $st = $pdo->prepare("UPDATE reservation SET statut = 'Confirmee' WHERE idreservation = :r AND idclient = :c AND statut = 'En attente'");
        $st->execute(['r' => $idReservation, 'c' => $idClient]);
        $pdo->commit();
        return $st->rowCount() > 0;
    }
}
