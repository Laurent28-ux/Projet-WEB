<?php
namespace App\Models;

use App\Core\Database;

/** Messages envoyés depuis le formulaire de contact (table contact_message, voir database/migrations/006). */
class Contact
{
    /** Vérifie les champs : retourne la liste des erreurs (vide si tout est bon). */
    public static function valider(array $d): array
    {
        $erreurs = [];
        if ($d['nom'] === '' || mb_strlen($d['nom']) > 100)                 { $erreurs[] = 'Indiquez votre nom (100 caractères maximum).'; }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 150) { $erreurs[] = 'Indiquez une adresse e-mail valide.'; }
        if (!in_array($d['sujet'], APropos::sujets(), true))                { $erreurs[] = 'Choisissez un sujet dans la liste.'; }
        if ($d['message'] === '' || mb_strlen($d['message']) > 2000)        { $erreurs[] = 'Écrivez votre message (2 000 caractères maximum).'; }
        return $erreurs;
    }

    public static function enregistrer(array $d): void
    {
        Database::pdo()->prepare('INSERT INTO contact_message (nom, email, sujet, message) VALUES (:nom, :email, :sujet, :message)')
            ->execute(['nom' => $d['nom'], 'email' => $d['email'], 'sujet' => $d['sujet'], 'message' => $d['message']]);
    }
}
