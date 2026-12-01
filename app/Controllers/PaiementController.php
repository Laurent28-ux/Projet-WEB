<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Paiement;
use App\Models\Reservation;

/** Confirmation (paiement simulé) et facture Click & Go. */
class PaiementController extends Controller
{
    public function confirmer(): void
    {
        $u = $this->requireClient();
        if (csrf_check() && Paiement::confirmer((string)($_POST['idreservation'] ?? ''), $u['id'])) {
            flash("Réservation confirmée : vos documents de voyage et votre facture sont disponibles.");
            $this->redirect('espace#documents');
        }
        flash("Confirmation impossible.");
        $this->redirect('espace#reservations');
    }

    public function facture(string $id): void
    {
        $u = auth_user();
        if (!$u) { $this->redirect('login'); }
        $d = Reservation::dossier($id, $u['role'] === 'admin' ? null : $u['id']);
        if (isset($d['erreur'])) { http_response_code($d['code']); (new ErrorController())->message($d['erreur']); return; }
        $this->view('paiement/facture', $d + ['type' => 'facture'],
            ['title' => 'Facture ' . $d['ref'] . ' - Click & Go', 'navbar' => false, 'footer' => false, 'site_css' => false, 'styles' => ['css/document.css']]);
    }
}
