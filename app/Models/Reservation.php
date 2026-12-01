<?php
namespace App\Models;

use App\Core\Database;
use PDOException;

/** Réservations d'un client : création, lecture, annulation, préparation de l'affichage. */
class Reservation
{
    /** Réservations d'un client, chacune avec la liste de ses prestations (clé « pres »). */
    public static function duClient(string $idc): array
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare("SELECT r.*, p.statut AS pstatut, p.reference_paiement AS pref, p.date_paiement AS pdate,
                d.typedocument, d.dategeneration, d.fichier
            FROM reservation r
            LEFT JOIN paiement p ON p.idpaiement = r.idpaiement
            LEFT JOIN document d ON d.iddocument = r.iddocument
            WHERE r.idclient = :id ORDER BY r.datereservation DESC");
        $st->execute(['id' => $idc]);
        $resas = [];
        foreach ($st->fetchAll() as $row) { $resas[(string)$row['idreservation']] = $row + ['pres' => []]; }

        if ($resas) {
            $ids = array_map('strval', array_keys($resas));
            $in  = implode(',', array_fill(0, count($ids), '?'));
            $st = $pdo->prepare("SELECT c.idreservation, pr.nom, pr.typeprestation AS type, de.ville, de.pays,
                    v.compagnie, v.depart, v.arrivee, v.classe,
                    vy.date_depart, vy.date_retour, vy.nombre_voyageurs, vy.programme,
                    a.lieu, a.creneau, h.nom_etablissement, h.etoiles
                FROM `concernée` c
                JOIN prestation pr ON pr.idprestation = c.idprestation
                LEFT JOIN destination de ON de.iddestination = pr.iddestination
                LEFT JOIN vol v ON v.idprestation = pr.idprestation
                LEFT JOIN voyage vy ON vy.idprestation = pr.idprestation
                LEFT JOIN activite a ON a.idprestation = pr.idprestation
                LEFT JOIN hebergement h ON h.idprestation = pr.idprestation
                WHERE c.idreservation IN ($in)");
            $st->execute($ids);
            foreach ($st->fetchAll() as $p) { $resas[(string)$p['idreservation']]['pres'][] = $p; }
        }
        return $resas;
    }

    /**
     * Crée une réservation « En attente » avec son paiement, son document et son lien à la prestation.
     * Retourne l'identifiant de la réservation (R004...) ou null si l'enregistrement a échoué.
     */
    public static function creer(string $idClient, array $offre, int $nbVoyageurs, int $nbNuits, float $montant): ?string
    {
        $pdo = Database::pdo();
        for ($essai = 0; $essai < 3; $essai++) {
            try {
                $pdo->beginTransaction();
                $nr = Database::nextId('reservation', 'idreservation', 'R');
                $np = Database::nextId('paiement', 'idpaiement', 'PA');
                $nd = Database::nextId('document', 'iddocument', 'DOC');
                $pdo->prepare("INSERT INTO paiement (idpaiement, date_paiement, montant, statut, reference_paiement) VALUES (?, NOW(), ?, 'En attente', ?)")
                    ->execute([$np, $montant, 'REF' . substr($np, 2)]);
                $pdo->prepare("INSERT INTO document (iddocument, typedocument, dategeneration, fichier) VALUES (?, 'Facture', CURDATE(), ?)")
                    ->execute([$nd, "documents/$nr/facture"]);
                $pdo->prepare("INSERT INTO reservation (idreservation, datereservation, statut, montant_total, idclient, idpaiement, iddocument, nb_voyageurs, nb_nuits)
                               VALUES (?, NOW(), 'En attente', ?, ?, ?, ?, ?, ?)")
                    ->execute([$nr, $montant, $idClient, $np, $nd, $nbVoyageurs, $nbNuits]);
                $pdo->prepare("INSERT INTO `concernée` (idreservation, idprestation) VALUES (?, ?)")->execute([$nr, $offre['idprestation']]);
                $pdo->commit();
                return $nr;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                if ($e->getCode() !== '23000') { throw $e; }   // doublon d'identifiant : on réessaie
            }
        }
        return null;
    }

    public static function annuler(string $id, string $idc): bool
    {
        $st = Database::pdo()->prepare("UPDATE reservation SET statut = 'Annulee' WHERE idreservation = :r AND idclient = :c AND statut <> 'Annulee'");
        $st->execute(['r' => $id, 'c' => $idc]);
        return $st->rowCount() > 0;
    }

    /**
     * Données d'une réservation CONFIRMÉE pour la facture / les billets.
     * $idc = null : accès administrateur. Retourne soit ['erreur', 'code'], soit les données du document.
     */
    public static function dossier(string $id, ?string $idc): array
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare("SELECT r.*, c.nom AS cnom, c.prenom AS cprenom, c.email AS cemail,
                p.statut AS pstatut, p.date_paiement AS pdate, p.reference_paiement AS pref
            FROM reservation r JOIN client c ON c.idclient = r.idclient
            LEFT JOIN paiement p ON p.idpaiement = r.idpaiement
            WHERE r.idreservation = :id" . ($idc === null ? '' : ' AND r.idclient = :c'));
        $st->execute($idc === null ? ['id' => $id] : ['id' => $id, 'c' => $idc]);
        $r = $st->fetch();
        if (!$r) { return ['erreur' => "Document introuvable.", 'code' => 404]; }
        if (strpos(typeKey($r['statut']), 'confirm') !== 0) {
            return ['erreur' => "Ce document est disponible après la confirmation de la réservation.", 'code' => 403];
        }

        $st = $pdo->prepare("SELECT pr.nom, pr.prix, pr.typeprestation AS type, de.ville, de.pays, v.compagnie, v.depart, v.arrivee, v.classe,
                vy.date_depart, vy.date_retour, h.nom_etablissement, h.etoiles, a.lieu, a.creneau
            FROM `concernée` c JOIN prestation pr ON pr.idprestation = c.idprestation
            LEFT JOIN destination de ON de.iddestination = pr.iddestination
            LEFT JOIN vol v ON v.idprestation = pr.idprestation LEFT JOIN voyage vy ON vy.idprestation = pr.idprestation
            LEFT JOIN hebergement h ON h.idprestation = pr.idprestation LEFT JOIN activite a ON a.idprestation = pr.idprestation
            WHERE c.idreservation = :id");
        $st->execute(['id' => $id]);
        $lignes = $st->fetchAll();

        $ref   = 'CG-' . $r['idreservation'];
        $date  = strtotime($r['pdate'] ?: $r['datereservation']);
        $paye  = in_array(typeKey($r['pstatut']), ['paye', 'payee'], true);
        $seul  = count($lignes) === 1;
        $somme = 0; $rows = [];
        foreach ($lignes as $l) {
            $t     = typeKey($l['type']);
            $qte   = $seul ? max(1, (int)($t === 'hebergement' ? ($r['nb_nuits'] ?? 1) : ($r['nb_voyageurs'] ?? 1))) : 1;
            $unite = $t === 'hebergement' ? 'nuit(s)' : ($seul ? 'voyageur(s)' : '');
            $somme += $l['prix'] * $qte;
            $rows[] = [$l, $t, $qte, $unite];
        }
        $ajust = (float)$r['montant_total'] - $somme;
        return compact('r', 'rows', 'ajust', 'paye', 'ref', 'date');
    }

    /**
     * Prépare les réservations pour l'affichage de l'espace client : type, titre, dates, statut,
     * solde, documents disponibles, prochain voyage... Retourne les tableaux utilisés par la vue.
     */
    public static function decorer(array $resas): array
    {
        $now = time(); $today = strtotime('today');
        $prio   = ['voyage' => 4, 'vol' => 3, 'hebergement' => 2, 'activite' => 1];
        $labels = ['voyage' => 'Voyage tout prêt', 'vol' => 'Vol', 'hebergement' => 'Hébergement', 'activite' => 'Activité'];
        $icons  = ['voyage' => 'fa-umbrella-beach', 'vol' => 'fa-plane-departure', 'hebergement' => 'fa-hotel', 'activite' => 'fa-ticket'];
        $carnets = []; $docs = []; $enAttente = [];
        $nextId = null; $nextStart = null;
        $nbAvenir = 0; $totalSolde = 0;

        foreach ($resas as $id => &$r) {
            $main = null; $starts = []; $ends = []; $types = []; $steps = []; $pills = []; $nbAct = 0; $voy = 0; $prog = '';
            foreach ($r['pres'] as $p) {
                $t = typeKey($p['type']);
                $types[$t] = true;
                if (!$main || ($prio[$t] ?? 0) > ($prio[$main['t']] ?? 0)) { $main = $p + ['t' => $t]; }
                $s = $p['date_depart'] ?: ($p['depart'] ?: $p['creneau']);
                $f = $p['date_retour'] ?: ($p['arrivee'] ?: $p['creneau']);
                if ($s) $starts[] = strtotime($s);
                if ($f) $ends[] = strtotime($f);
                if ($t === 'activite') $nbAct++;
                if ($t === 'voyage')   { $voy = (int)$p['nombre_voyageurs']; $prog = (string)$p['programme']; }
                if ($t === 'vol')         $pills[] = 'Vol · ' . $p['compagnie'] . ' · ' . $p['classe'];
                if ($t === 'hebergement') $pills[] = $p['nom_etablissement'] ?: $p['nom'];
                $detail = $t === 'vol' ? $p['compagnie'] . ' · ' . $p['classe']
                        : ($t === 'activite' ? $p['lieu']
                        : ($t === 'hebergement' ? $p['nom_etablissement']
                        : ($voy ? $voy . ' voyageurs' : '')));
                $steps[] = ['ts' => $s ? strtotime($s) : 0, 't' => $t, 'nom' => $p['nom'], 'detail' => (string)$detail,
                            'quand' => $s ? dfr(strtotime($s)) . ' · ' . date('H\hi', strtotime($s)) : 'Date à confirmer'];
            }
            usort($steps, function ($a, $b) { return $a['ts'] <=> $b['ts']; });

            $start = $starts ? min($starts) : null;
            $end   = $ends ? max($ends) : $start;
            $mt    = $main['t'] ?? 'voyage';
            if (isset($types['voyage'])) {
                $kind = 'Voyage tout prêt';
            } else {
                $kind = implode(' + ', array_map(function ($t) use ($labels) { return $labels[$t] ?? ucfirst($t); }, array_keys($types))) ?: 'Réservation';
            }
            if (count($types) === 1 && isset($types['vol'])) $kind = 'Vol seul';
            if ($nbAct) $pills[] = $nbAct . ' activité' . ($nbAct > 1 ? 's' : '');
            $nbv = (int)($r['nb_voyageurs'] ?? 0) ?: $voy;
            if ($nbv) array_unshift($pills, $nbv . ' voyageur' . ($nbv > 1 ? 's' : ''));
            if (!empty($r['nb_nuits'])) $pills[] = (int)$r['nb_nuits'] . ' nuit' . ($r['nb_nuits'] > 1 ? 's' : '');

            [$sl, $sc] = statut_info($r['statut']);
            $paye  = in_array(typeKey($r['pstatut']), ['paye', 'payee'], true);
            $solde = ($sc === 'ko' || $paye) ? 0 : (float)$r['montant_total'];
            $upcoming = $sc !== 'ko' && ($end === null || $end >= $today);

            $jours = ($start && $start > $now) ? (int)ceil(($start - $now) / 86400) : 0;
            if (!$start)                  $badge = '';
            elseif ($start > $now)        $badge = $jours <= 1 ? 'Départ demain' : "Départ dans $jours jours";
            elseif ($end && $end >= $now) $badge = 'Voyage en cours';
            else                          $badge = 'Voyage terminé';

            $quand = $start ? ($end && $end != $start ? 'Du ' . dfr($start) . ' au ' . dfr($end) : 'Le ' . dfr($start))
                            : 'Réservé le ' . dfr(strtotime($r['datereservation']));
            $dest  = $main ? trim(($main['ville'] ?? '') . (!empty($main['pays']) ? ', ' . $main['pays'] : ''), ', ') : '';
            $title = $main ? $main['nom'] : 'Réservation ' . $id;

            $r += ['ref' => 'CG-' . $id, 'kind' => $kind, 'title' => $title, 'dest' => $dest, 'quand' => $quand, 'badge' => $badge,
                   'pills' => $pills, 'theme' => $mt, 'icon' => $icons[$mt] ?? 'fa-suitcase-rolling', 'sl' => $sl, 'sc' => $sc,
                   'solde' => $solde, 'paye' => $paye, 'upcoming' => $upcoming, 'start' => $start, 'types' => $types,
                   'jours' => $jours, 'dres' => strtotime($r['datereservation'])];
            $carnets[$id] = ['titre' => $title, 'ref' => 'CG-' . $id, 'dest' => $dest, 'quand' => $quand, 'steps' => $steps, 'programme' => $prog];

            if ($sc === 'ok') {
                $dd = strtotime($r['pdate'] ?: $r['datereservation']);
                $docs[] = ['type' => 'Facture Click & Go', 'ref' => 'CG-' . $id, 'url' => url('documents/' . rawurlencode((string)$id) . '/facture'), 'date' => $dd];
                $docs[] = ['type' => 'Billets et vouchers', 'ref' => 'CG-' . $id, 'url' => url('documents/' . rawurlencode((string)$id) . '/billet'), 'date' => $dd];
            } elseif ($sc === 'wait') {
                $enAttente[] = 'CG-' . $id;
            }
            if ($upcoming) {
                $nbAvenir++;
                $totalSolde += $solde;
                if ($start && $end >= $now && ($nextId === null || $start < $nextStart)) { $nextId = $id; $nextStart = $start; }
            }
        }
        unset($r);
        $next = $nextId !== null ? $resas[$nextId] : null;

        usort($docs, function ($a, $b) { return $b['date'] <=> $a['date']; });
        uasort($resas, function ($a, $b) {
            if ($a['upcoming'] !== $b['upcoming']) return $b['upcoming'] <=> $a['upcoming'];
            if ($a['upcoming'] && $a['sc'] !== $b['sc']) return $a['sc'] === 'wait' ? -1 : ($b['sc'] === 'wait' ? 1 : 0);
            return $a['upcoming'] ? (($a['start'] ?? PHP_INT_MAX) <=> ($b['start'] ?? PHP_INT_MAX)) : ($b['dres'] <=> $a['dres']);
        });
        return compact('resas', 'carnets', 'docs', 'enAttente', 'next', 'nextId', 'nbAvenir', 'totalSolde', 'now');
    }
}
