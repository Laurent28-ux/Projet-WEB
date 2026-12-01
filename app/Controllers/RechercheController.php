<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Prestation;

/** Page « Explorer » : liste filtrée des offres et fiche détaillée d'une offre. */
class RechercheController extends Controller
{
    public function index(): void
    {
        $typesUi  = ['vols' => 'Vols', 'hebergements' => 'Hébergements', 'voyages' => 'Voyages tout prêts', 'activites' => 'Activités'];
        $tris     = ['reco' => 'Nos recommandations', 'prix_asc' => 'Prix croissant', 'prix_desc' => 'Prix décroissant', 'notes' => 'Mieux notés'];
        $libEnvie = ['Noces' => 'Voyage de noces'];
        $plagesDuree = ['week-end' => ['Week-end'], '5-8' => ['5 à 8 jours'], '9-14' => ['9 à 14 jours']];

        // Lecture des filtres (adresse ?categorie=...&envie[]=...)
        $texte = function ($cle) { return is_string($_GET[$cle] ?? null) ? trim($_GET[$cle]) : ''; };
        $date  = function ($v) { return (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v)) ? $v : ''; };
        $cat      = isset($typesUi[$texte('categorie')]) ? $texte('categorie') : '';
        $dest     = $texte('destination');
        $depart   = $date($texte('depart'));
        $retour   = $date($texte('retour'));
        $pers     = max(1, (int)$texte('personnes'));
        $envies   = array_values(array_filter((array)($_GET['envie'] ?? []), 'is_string'));
        $durees   = array_values(array_intersect(array_filter((array)($_GET['duree'] ?? []), 'is_string'), array_keys($plagesDuree)));
        $standing = in_array($texte('standing'), ['3', '4', '5'], true) ? (int)$texte('standing') : 0;
        $budget   = (int)$texte('budget');
        $tri      = isset($tris[$texte('tri')]) ? $texte('tri') : 'reco';
        $page     = max(1, (int)$texte('page'));

        $erreur = '';
        $r = ['items' => [], 'total' => 0, 'pages' => 1, 'page' => 1, 'bmin' => 0, 'bmax' => 3000, 'categories' => []];
        try {
            $r = Prestation::search(compact('cat', 'dest', 'depart', 'retour', 'envies', 'durees', 'standing', 'budget', 'tri', 'page'), 6);
        } catch (\PDOException $e) {
            error_log('Offres : ' . $e->getMessage());
            $erreur = "Impossible de charger les offres pour le moment.";
        }
        $offres = $r['items']; $total = $r['total']; $pages = $r['pages']; $page = $r['page'];
        $categories = $r['categories']; $bmin = $r['bmin']; $bmax = $r['bmax'];
        $budgetVal = ($budget && $budget < $bmax) ? $budget : $bmax;

        $this->view('recherche/offres',
            compact('offres', 'total', 'pages', 'page', 'categories', 'bmin', 'bmax', 'budgetVal', 'typesUi', 'tris', 'libEnvie', 'plagesDuree',
                    'cat', 'dest', 'depart', 'retour', 'pers', 'envies', 'durees', 'standing', 'tri', 'erreur'),
            ['title' => 'Click & Go - Explorer les offres', 'active' => 'offres', 'styles' => ['css/offres.css']]);
    }

    public function show(string $id): void
    {
        try {
            $o = Prestation::find($id);
            if (!$o) { (new ErrorController())->notFound("Cette offre n'existe pas ou n'est plus disponible."); return; }
            $stats      = Prestation::statsAvis($id);
            $avis       = Prestation::avis($id);
            $similaires = Prestation::similaires($id, $o['categorie'], $o['type']);
        } catch (\PDOException $e) {
            error_log('Offre : ' . $e->getMessage());
            (new ErrorController())->erreur($e->getMessage());
            return;
        }

        $t   = typeKey($o['type']);
        $red = (int)round($o['reduction']);
        $prixFinal = round($o['prix'] * (1 - $o['reduction'] / 100));
        $j   = nbJours($o['date_depart'], $o['date_retour']);
        $lieu = trim($o['ville'] . ($o['pays'] ? ', ' . $o['pays'] : ''), ', ');
        $heure = function ($d) { return dfr(strtotime($d)) . ' à ' . date('H\hi', strtotime($d)); };
        $infos = [['Destination', $lieu], ['Ambiance', $o['categorie']]];
        if ($t === 'voyage') {
            $infos[] = ['Départ', dfr(strtotime($o['date_depart']))];
            $infos[] = ['Retour', dfr(strtotime($o['date_retour']))];
            $infos[] = ['Durée', $j . ' jours / ' . ($j - 1) . ' nuits'];
            $infos[] = ['Voyageurs', (int)$o['nombre_voyageurs']];
        } elseif ($t === 'vol') {
            $infos[] = ['Compagnie', $o['compagnie']]; $infos[] = ['Départ', $heure($o['depart'])];
            $infos[] = ['Arrivée', $heure($o['arrivee'])]; $infos[] = ['Classe', $o['classe']];
        } elseif ($t === 'hebergement') {
            $infos[] = ['Établissement', $o['nom_etablissement']]; $infos[] = ['Type', $o['type_hebergement']];
            $infos[] = ['Standing', rtrim(rtrim((string)$o['etoiles'], '0'), '.') . '★']; $infos[] = ['Équipements', $o['equipements']];
        } else {
            $infos[] = ['Lieu', $o['lieu']]; $infos[] = ['Durée', ltrim(substr((string)$o['duree'], 0, 2), '0') . 'h' . substr((string)$o['duree'], 3, 2)];
            $infos[] = ['Créneau', $heure($o['creneau'])];
        }
        $this->view('recherche/offre', compact('o', 't', 'red', 'prixFinal', 'j', 'lieu', 'infos', 'stats', 'avis', 'similaires'),
            ['title' => $o['nom'] . ' - Click & Go', 'active' => 'offres', 'styles' => ['css/offre.css']]);
    }
}
