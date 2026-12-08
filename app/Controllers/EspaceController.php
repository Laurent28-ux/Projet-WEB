<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Client;
use App\Models\Reservation;
use App\Models\Voyageur;

/** Espace client (réservations, documents, voyageurs, paiements, profil) et espace administrateur. */
class EspaceController extends Controller
{
    public function index(): void
    {
        $u = $this->requireClient();
        $idc = $u['id']; $prenom = $u['prenom']; $nomCli = $u['nom'];
        $initiales = mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nomCli, 0, 1));
        $flash = take_flash();
        $erreurDb = ''; $profil = []; $voyageurs = [];
        $d = Reservation::decorer([]);
        try {
            $profil = Client::profil($idc);
            try { $voyageurs = Voyageur::duClient($idc); } catch (\PDOException $e) { error_log('Voyageurs : ' . $e->getMessage()); }
            $d = Reservation::decorer(Reservation::duClient($idc));
        } catch (\PDOException $e) {
            error_log('Espace client : ' . $e->getMessage());
            $erreurDb = "Impossible de charger vos données pour le moment.";
        }
        $this->view('espace/client', $d + compact('idc', 'prenom', 'nomCli', 'initiales', 'profil', 'voyageurs', 'erreurDb', 'flash'),
            ['title' => 'Click & Go - Mon espace', 'navbar' => false, 'footer' => false, 'site_css' => false, 'fa' => true,
             'styles' => ['css/espace.css'], 'scripts' => ['js/espace.js']]);
    }

    public function ajouterVoyageur(): void
    {
        $u = $this->requireClient();
        if (csrf_check()) {
            $prenom = trim((string)($_POST['prenom'] ?? '')); $nom = trim((string)($_POST['nom'] ?? '')); $naissance = (string)($_POST['naissance'] ?? '');
            $dateOk = preg_match('/^\d{4}-\d{2}-\d{2}$/', $naissance) && strtotime($naissance) && $naissance <= date('Y-m-d');
            try {
                if ($prenom === '' || $nom === '' || mb_strlen($prenom) > 50 || mb_strlen($nom) > 50 || !$dateOk) {
                    flash("Veuillez renseigner un prénom, un nom et une date de naissance valides.");
                } elseif (Voyageur::nombre($u['id']) >= 20) {
                    flash("Vous avez atteint la limite de 20 voyageurs.");
                } else {
                    Voyageur::ajouter($u['id'], $prenom, $nom, $naissance);
                    flash("Voyageur enregistré.");
                }
            } catch (\PDOException $e) {
                error_log('Voyageur : ' . $e->getMessage());
                flash("Enregistrement impossible pour le moment.");
            }
        }
        $this->redirect('espace#voyageurs');
    }

    public function supprimerVoyageur(): void
    {
        $u = $this->requireClient();
        if (csrf_check()) {
            try { Voyageur::supprimer($u['id'], (string)($_POST['idvoyageur'] ?? '')); flash("Voyageur supprimé."); }
            catch (\PDOException $e) { error_log('Voyageur : ' . $e->getMessage()); }
        }
        $this->redirect('espace#voyageurs');
    }

    public function admin(): void
    {
        $u = $this->requireAdmin();
        $nom = $u['nom']; $email = $u['email'];
        $this->view('espace/admin', compact('nom', 'email'),
            ['title' => 'Click & Go - Espace administrateur', 'navbar' => false, 'footer' => false, 'site_css' => false, 'styles' => ['css/admin.css']]);
    }
}
