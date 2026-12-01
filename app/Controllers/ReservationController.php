<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Prestation;
use App\Models\Reservation;

/** Réservation en un clic, annulation et billets. */
class ReservationController extends Controller
{
    public function reserver(string $id): void
    {
        $u = $this->requireClient();   // sinon : connexion, puis retour sur cette page
        $erreur = '';
        try {
            $o = Prestation::find($id);
            if (!$o) { (new ErrorController())->notFound("Cette offre n'existe pas ou n'est plus disponible."); return; }

            $t = typeKey($o['type']);
            $prixU = round($o['prix'] * (1 - $o['reduction'] / 100));
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!csrf_check()) {
                    $erreur = "Session expirée, veuillez réessayer.";
                } elseif (!isset($_POST['conditions'])) {
                    $erreur = "Veuillez accepter les conditions de réservation.";
                } else {
                    $nb      = max(1, min(9, (int)($_POST['voyageurs'] ?? 1)));
                    $nuits   = $t === 'hebergement' ? max(1, min(30, (int)($_POST['nuits'] ?? 1))) : 0;
                    $montant = $prixU * ($t === 'hebergement' ? $nuits : $nb);   // toujours recalculé côté serveur
                    $idr = Reservation::creer($u['id'], $o, $nb, $nuits, $montant);
                    if ($idr) {
                        flash("Réservation CG-$idr enregistrée. Confirmez-la pour obtenir vos documents et votre facture.");
                        $this->redirect('espace#reservations');
                    }
                    $erreur = "Impossible d'enregistrer la réservation. Réessayez.";
                }
            }
        } catch (\PDOException $e) {
            error_log('Réservation : ' . $e->getMessage());
            $erreur = "Un problème technique est survenu. Avez-vous lancé la migration 002_reservation_patch.sql ?";
            $o = $o ?? null;
        }
        if (empty($o)) { (new ErrorController())->erreur($erreur); return; }

        $lieu = trim($o['ville'] . ($o['pays'] ? ', ' . $o['pays'] : ''), ', ');
        $detail = $t === 'voyage' ? 'Du ' . dfr(strtotime($o['date_depart'])) . ' au ' . dfr(strtotime($o['date_retour']))
            : ($t === 'vol' ? $o['compagnie'] . ' · ' . dfr(strtotime($o['depart']))
            : ($t === 'hebergement' ? $o['nom_etablissement'] . ' · ' . rtrim(rtrim((string)$o['etoiles'], '0'), '.') . '★'
            : $o['lieu'] . ' · ' . dfr(strtotime($o['creneau']))));
        $this->view('reservation/reserver', compact('o', 't', 'prixU', 'lieu', 'detail', 'erreur'),
            ['title' => 'Réserver - Click & Go', 'active' => 'offres', 'styles' => ['css/reservation.css']]);
    }

    public function annuler(): void
    {
        $u = $this->requireClient();
        if (csrf_check()) {
            flash(Reservation::annuler((string)($_POST['idreservation'] ?? ''), $u['id']) ? "Votre réservation a bien été annulée." : "Annulation impossible.");
        }
        $this->redirect('espace#reservations');
    }

    /** Billets et vouchers (réservation confirmée uniquement). */
    public function billet(string $id): void
    {
        $u = auth_user();
        if (!$u) { $this->redirect('login'); }
        $d = Reservation::dossier($id, $u['role'] === 'admin' ? null : $u['id']);
        if (isset($d['erreur'])) { http_response_code($d['code']); (new ErrorController())->message($d['erreur']); return; }
        $this->view('reservation/billet', $d + ['type' => 'billet'],
            ['title' => 'Billets ' . $d['ref'] . ' - Click & Go', 'navbar' => false, 'footer' => false, 'site_css' => false, 'styles' => ['css/document.css']]);
    }
}
