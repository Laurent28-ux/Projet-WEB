<?php
namespace App\Models;

/** Contenu de la page « À propos et contact » (texte, équipe, coordonnées). Aucun HTML ici. */
class APropos
{
    /** Les « escales » du parcours : [titre, texte]. */
    public static function escales(): array
    {
        return [
            ['Une agence qui a gardé ses conseillers',
             "Réserver en ligne est rapide, mais on se retrouve vite seul face à des centaines d'offres. Click & Go est née de l'envie de garder le meilleur des deux mondes : un conseiller qui vous écoute, et une réservation qui se fait en un clic."],
            ['Le prix affiché est le prix payé',
             "Pas de frais cachés à la dernière étape : ce que vous voyez en choisissant votre voyage est ce que vous réglez."],
            ['Une confirmation en quelques secondes',
             "Votre réservation arrive par e-mail dès qu'elle est validée, avec tout ce qu'il faut pour partir."],
            ['Un conseiller qui répond vite',
             "Un changement de date, une question de dernière minute : quelqu'un vous répond, pas un robot."],
        ];
    }

    public static function equipage(): array
    {
        return [
            ['initiales' => 'MM', 'nom' => 'Mr MBECK Mael',       'role' => 'Actionnaire'],
            ['initiales' => 'LD', 'nom' => 'Mr DJEMGOUA Laurent', 'role' => 'Actionnaire'],
            ['initiales' => 'IA', 'nom' => 'Mr IMADE AYIVI',      'role' => 'Actionnaire'],
        ];
    }

    public static function coordonnees(): array
    {
        return [
            'E-mail'    => 'contact@click-and-go.fr',
            'Téléphone' => '01 23 45 67 89',
            'Horaires'  => 'Du lundi au vendredi, de 9 h à 18 h',
            'Adresse'   => '10 rue du Voyage, 75000 Paris',
        ];
    }

    /** Sujets proposés dans le formulaire de contact. */
    public static function sujets(): array
    {
        return ['Question sur une réservation', 'Conseil pour choisir un voyage', 'Autre demande'];
    }
}
