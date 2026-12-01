<?php
namespace App\Models;

use App\Core\Database;
use PDOException;

/** Clients et administrateurs : connexion, inscription, profil. */
class Client
{
    /** Vérifie e-mail + mot de passe (clients puis administrateurs). Retourne les données de session ou null. */
    public static function authentifier(string $email, string $mdp): ?array
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare("SELECT idclient, nom, prenom, email, motdepasse FROM client WHERE email = :e LIMIT 1");
        $st->execute(['e' => $email]);
        $c = $st->fetch();
        if ($c) {
            return password_verify($mdp, $c['motdepasse'])
                ? ['user_id' => $c['idclient'], 'user_nom' => $c['nom'], 'user_prenom' => $c['prenom'], 'user_email' => $c['email'], 'user_role' => 'client']
                : null;
        }
        $st = $pdo->prepare("SELECT idadmin, nom, email, motdepasse FROM administrateur WHERE email = :e LIMIT 1");
        $st->execute(['e' => $email]);
        $a = $st->fetch();
        if ($a && password_verify($mdp, $a['motdepasse'])) {
            return ['user_id' => $a['idadmin'], 'user_nom' => $a['nom'], 'user_prenom' => '', 'user_email' => $a['email'], 'user_role' => 'admin'];
        }
        return null;
    }

    public static function emailExiste(string $email): bool
    {
        $st = Database::pdo()->prepare("SELECT 1 FROM client WHERE email = ? UNION SELECT 1 FROM administrateur WHERE email = ?");
        $st->execute([$email, $email]);
        return (bool)$st->fetch();
    }

    /** Crée un client (identifiant C001, C002...). Retourne son identifiant, ou null en cas d'échec. */
    public static function creer(string $prenom, string $nom, string $email, string $mdp): ?string
    {
        $pdo  = Database::pdo();
        $hash = password_hash($mdp, PASSWORD_DEFAULT);
        for ($essai = 0; $essai < 3; $essai++) {
            $id = Database::nextId('client', 'idclient', 'C');
            try {
                $pdo->prepare("INSERT INTO client (idclient, nom, prenom, email, motdepasse) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$id, $nom, $prenom, $email, $hash]);
                return $id;
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') { throw $e; }   // doublon d'identifiant : on réessaie
            }
        }
        return null;
    }

    public static function profil(string $id): array
    {
        $st = Database::pdo()->prepare("SELECT nom, prenom, email, telephone, preferences FROM client WHERE idclient = :id");
        $st->execute(['id' => $id]);
        return $st->fetch() ?: [];
    }
}
