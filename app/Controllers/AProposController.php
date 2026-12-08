<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\APropos;
use App\Models\Contact;

/** Page « À propos et contact » : affichage (GET /a-propos) et envoi du formulaire (POST /a-propos). */
class AProposController extends Controller
{
    public function index(): void
    {
        // Résultat du dernier envoi, déposé en session par envoyer() et lu une seule fois
        $retour    = $_SESSION['contact'] ?? [];
        unset($_SESSION['contact']);
        $erreurs   = $retour['erreurs'] ?? [];
        $anciennes = $retour['anciennes'] ?? ['nom' => '', 'email' => '', 'sujet' => '', 'message' => ''];
        $prenom    = $retour['prenom'] ?? null;
        $envoye    = $prenom !== null;

        $this->view('a-propos/a-propos', [
            'escales'     => APropos::escales(),
            'equipage'    => APropos::equipage(),
            'coordonnees' => APropos::coordonnees(),
            'sujets'      => APropos::sujets(),
            'erreurs'     => $erreurs,
            'anciennes'   => $anciennes,
            'prenom'      => $prenom,
            'envoye'      => $envoye,
        ], [
            'title' => 'Click & Go - À propos', 'active' => 'apropos',
            'site_css' => false, 'styles' => ['css/a-propos.css'], 'scripts' => ['js/a-propos.js'],
        ]);
    }

    public function envoyer(): void
    {
        $d = [
            'nom'     => trim((string)($_POST['nom'] ?? '')),
            'email'   => trim((string)($_POST['email'] ?? '')),
            'sujet'   => (string)($_POST['sujet'] ?? ''),
            'message' => trim((string)($_POST['message'] ?? '')),
        ];

        $erreurs = csrf_check() ? Contact::valider($d) : ['Votre session a expiré : rechargez la page et réessayez.'];

        if (!$erreurs) {
            try {
                Contact::enregistrer($d);
                $_SESSION['contact'] = ['prenom' => explode(' ', $d['nom'])[0]];
                $this->redirect('a-propos#contact');
            } catch (\PDOException | \RuntimeException $e) {
                error_log('Contact : ' . $e->getMessage());
                $erreurs[] = "Impossible d'envoyer votre message pour le moment. Réessayez plus tard.";
            }
        }

        $_SESSION['contact'] = ['erreurs' => $erreurs, 'anciennes' => $d];
        $this->redirect('a-propos#contact');
    }
}
