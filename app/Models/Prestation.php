<?php
namespace App\Models;

use App\Core\Database;

/** Offres du catalogue (vols, hébergements, voyages tout prêts, activités) : recherche, détail, avis. */
class Prestation
{
    const DUREES = ['week-end' => 'BETWEEN 1 AND 4', '5-8' => 'BETWEEN 5 AND 8', '9-14' => 'BETWEEN 9 AND 14'];
    const PRIX_FINAL = 'ROUND(pr.prix * (1 - COALESCE(pm.red, 0) / 100.0))';
    const PROMO = "LEFT JOIN (SELECT ap.idprestation, MAX(CAST(p.reduction AS DECIMAL(5,2))) AS red
                    FROM appliquer ap JOIN promotion p ON p.idpromotion = ap.idpromotion
                    WHERE NOW() BETWEEN p.datedebut AND p.datefin GROUP BY ap.idprestation) pm ON pm.idprestation = pr.idprestation";
    const DETAILS = "LEFT JOIN destination de ON de.iddestination = pr.iddestination
                    LEFT JOIN voyage vy ON vy.idprestation = pr.idprestation
                    LEFT JOIN vol v ON v.idprestation = pr.idprestation
                    LEFT JOIN hebergement h ON h.idprestation = pr.idprestation
                    LEFT JOIN activite a ON a.idprestation = pr.idprestation";
    const NOTES = "LEFT JOIN (SELECT idprestation, AVG(note) AS moy, COUNT(*) AS nb FROM avis GROUP BY idprestation) av ON av.idprestation = pr.idprestation";

    /**
     * Recherche filtrée et paginée.
     * Filtres : cat, dest, depart, retour, envies[], durees[], standing, budget, tri, page.
     */
    public static function search(array $f, int $parPage = 6): array
    {
        $pdo = Database::pdo();
        $prixFinal = self::PRIX_FINAL;
        $debut = "COALESCE(vy.date_depart, v.depart, a.creneau)";
        $fin   = "COALESCE(vy.date_retour, v.arrivee, a.creneau)";
        $from  = "FROM prestation pr " . self::DETAILS . " " . self::NOTES . " " . self::PROMO;
        $where = ['pr.disponibilite = 1']; $p = [];

        if (!empty($f['cat'])) { $where[] = 'pr.typeprestation = :type'; $p['type'] = TYPES[$f['cat']]; }
        if (($f['dest'] ?? '') !== '') {
            $where[] = '(de.ville LIKE :q1 OR de.pays LIKE :q2 OR pr.nom LIKE :q3)';
            foreach ([1, 2, 3] as $i) { $p["q$i"] = '%' . $f['dest'] . '%'; }
        }
        if (!empty($f['depart'])) { $where[] = "($debut IS NULL OR $debut >= :dep)"; $p['dep'] = $f['depart'] . ' 00:00:00'; }
        if (!empty($f['retour'])) { $where[] = "($fin IS NULL OR $fin <= :ret)";     $p['ret'] = $f['retour'] . ' 23:59:59'; }
        if (!empty($f['envies'])) {
            $ph = [];
            foreach (array_values($f['envies']) as $i => $v) { $ph[] = ":e$i"; $p["e$i"] = $v; }
            $where[] = 'de.categorie IN (' . implode(',', $ph) . ')';
        }
        if (!empty($f['durees'])) {
            $or = [];
            foreach ($f['durees'] as $d) { $or[] = '(DATEDIFF(vy.date_retour, vy.date_depart) + 1) ' . self::DUREES[$d]; }
            $where[] = '(' . implode(' OR ', $or) . ')';
        }
        if (!empty($f['standing'])) { $where[] = 'h.etoiles >= :std'; $p['std'] = (int)$f['standing']; }

        $b = $pdo->query("SELECT MIN(prix) AS mn, MAX(prix) AS mx FROM prestation WHERE disponibilite = 1")->fetch();
        $bmin = 0; $bmax = 3000;
        if ($b && $b['mx']) { $bmin = (int)(floor($b['mn'] / 100) * 100); $bmax = (int)(ceil($b['mx'] / 100) * 100); }
        $budget = (int)($f['budget'] ?? 0);
        if ($budget && $budget < $bmax) { $where[] = "$prixFinal <= :budget"; $p['budget'] = $budget; }
        $w = implode(' AND ', $where);

        $categories = $pdo->query("SELECT de.categorie, COUNT(*) AS n FROM prestation pr JOIN destination de ON de.iddestination = pr.iddestination
                                   WHERE pr.disponibilite = 1 GROUP BY de.categorie ORDER BY de.categorie")->fetchAll();

        $st = $pdo->prepare("SELECT COUNT(*) $from WHERE $w");
        self::lier($st, $p);
        $st->execute();
        $total = (int)$st->fetchColumn();
        $pages = max(1, (int)ceil($total / $parPage));
        $page  = min(max(1, (int)($f['page'] ?? 1)), $pages);

        $ordres = ['reco' => 'COALESCE(av.moy, 0) DESC, COALESCE(av.nb, 0) DESC, pr.prix ASC', 'prix_asc' => "$prixFinal ASC",
                   'prix_desc' => "$prixFinal DESC", 'notes' => 'COALESCE(av.moy, 0) DESC, COALESCE(av.nb, 0) DESC'];
        $ordre  = $ordres[$f['tri'] ?? 'reco'] ?? $ordres['reco'];
        $offset = ($page - 1) * $parPage;

        $st = $pdo->prepare("SELECT pr.idprestation, pr.nom, pr.description, pr.prix, pr.typeprestation AS type, de.ville, de.pays,
                vy.date_depart, vy.date_retour, v.compagnie, v.depart, h.nom_etablissement, h.etoiles, a.lieu, a.duree,
                COALESCE(av.moy, 0) AS note, COALESCE(av.nb, 0) AS nb_avis, COALESCE(pm.red, 0) AS reduction, $prixFinal AS prix_final
            $from WHERE $w ORDER BY $ordre, pr.idprestation ASC LIMIT $parPage OFFSET $offset");
        self::lier($st, $p);
        $st->execute();
        $items = $st->fetchAll();

        return compact('items', 'total', 'pages', 'page', 'bmin', 'bmax', 'categories');
    }

    /** Associe les paramètres à la requête en gardant les nombres comme des nombres (budget, étoiles). */
    private static function lier(\PDOStatement $st, array $params): void
    {
        foreach ($params as $cle => $valeur) {
            $st->bindValue(':' . $cle, $valeur, is_int($valeur) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
    }

    /** Une offre avec sa destination, ses détails et sa promotion en cours. */
    public static function find(string $id): ?array
    {
        $st = Database::pdo()->prepare("SELECT pr.idprestation, pr.nom, pr.description, pr.prix, pr.typeprestation AS type,
                de.ville, de.pays, de.categorie, de.description AS desc_dest,
                vy.date_depart, vy.date_retour, vy.nombre_voyageurs, vy.programme,
                v.compagnie, v.depart, v.arrivee, v.classe,
                h.nom_etablissement, h.type_hebergement, h.etoiles, h.equipements,
                a.lieu, a.duree, a.creneau, COALESCE(pm.red, 0) AS reduction
            FROM prestation pr " . self::DETAILS . " " . self::PROMO . "
            WHERE pr.idprestation = :id AND pr.disponibilite = 1");
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    public static function similaires(string $id, ?string $categorie, string $type): array
    {
        $st = Database::pdo()->prepare("SELECT pr.idprestation, pr.nom, pr.typeprestation AS type, de.ville, de.pays,
                ROUND(pr.prix * (1 - COALESCE(pm.red, 0) / 100.0)) AS prix_final
            FROM prestation pr LEFT JOIN destination de ON de.iddestination = pr.iddestination " . self::PROMO . "
            WHERE pr.disponibilite = 1 AND pr.idprestation <> :id AND (de.categorie = :cat OR pr.typeprestation = :type)
            ORDER BY (de.categorie = :cat2) DESC, pr.prix ASC LIMIT 3");
        $st->execute(['id' => $id, 'cat' => $categorie, 'cat2' => $categorie, 'type' => $type]);
        return $st->fetchAll();
    }

    public static function statsAvis(string $id): array
    {
        $st = Database::pdo()->prepare("SELECT AVG(note) AS moy, COUNT(*) AS nb FROM avis WHERE idprestation = :id");
        $st->execute(['id' => $id]);
        return $st->fetch() ?: ['moy' => 0, 'nb' => 0];
    }

    public static function avis(string $id, int $limite = 6): array
    {
        $st = Database::pdo()->prepare("SELECT a.note, a.commentaire, a.dateavis, c.prenom, c.nom FROM avis a
            JOIN client c ON c.idclient = a.idclient WHERE a.idprestation = :id ORDER BY a.dateavis DESC LIMIT $limite");
        $st->execute(['id' => $id]);
        return $st->fetchAll();
    }
}
