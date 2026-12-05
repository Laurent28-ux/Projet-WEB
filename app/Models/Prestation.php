<?php
// Fonctions communes aux prestations (hébergements, voyages...) : destination, identifiant, médias

function destinationExiste(PDO $pdo, string $id): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM DESTINATION WHERE iddestination = ?");
    $stmt->execute([$id]);
    return (bool) $stmt->fetchColumn();
}

// Prochain identifiant : P009 -> P010 (partagé avec toutes les prestations)
function prochainIdPrestation(PDO $pdo): string
{
    $max = $pdo->query("
        SELECT MAX(CAST(SUBSTRING(idprestation, 2) AS UNSIGNED)) FROM PRESTATION FOR UPDATE
    ")->fetchColumn();
    return 'P' . str_pad((string) ((int) $max + 1), 3, '0', STR_PAD_LEFT);
}

// Médias regroupés par prestation, l'image principale en premier
function mediasParPrestation(PDO $pdo): array
{
    $medias = [];
    $lignes = $pdo->query("
        SELECT idmedia, idprestation, chemin, type, estprincipale
        FROM MEDIA_PRESTATION
        ORDER BY idprestation, estprincipale DESC, ordre, idmedia
    ")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($lignes as $ligne) {
        $medias[$ligne['idprestation']][] = $ligne;
    }
    return $medias;
}

// Choisit l'image principale parmi les nouveaux fichiers (jamais une vidéo)
function indexImagePrincipale(array $nouveaux, int $demande): int
{
    if (isset($nouveaux[$demande]) && $nouveaux[$demande]['type'] === 'image') {
        return $demande;
    }
    foreach ($nouveaux as $i => $n) {
        if ($n['type'] === 'image') {
            return $i;
        }
    }
    throw new DomainException('Ajoutez au moins une image : une vidéo seule ne suffit pas.');
}

function insererMedias(PDO $pdo, string $id, array $nouveaux, int $indexPrincipal): void
{
    $ins = $pdo->prepare("
        INSERT INTO MEDIA_PRESTATION (idprestation, chemin, type, estprincipale, ordre)
        VALUES (?, ?, ?, ?, ?)
    ");
    foreach ($nouveaux as $i => $n) {
        $ins->execute([$id, $n['chemin'], $n['type'], $i === $indexPrincipal ? 1 : 0, $i]);
    }
}

/**
 * Applique les changements de médias : suppressions, ajouts, nouvelle image principale.
 * $principale : "existant:ID" (un média déjà en base) ou "nouveau:INDEX" (un fichier qui vient d'être envoyé)
 * Retourne [fichiers supprimés (à effacer du disque), chemin de l'image principale]
 * À appeler à l'intérieur d'une transaction.
 */
function synchroniserMedias(PDO $pdo, string $id, array $nouveaux, array $idsSupprimes, string $principale): array
{
    $stmt = $pdo->prepare("SELECT * FROM MEDIA_PRESTATION WHERE idprestation = ? FOR UPDATE");
    $stmt->execute([$id]);
    $medias = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $m) {
        $medias[(int) $m['idmedia']] = $m;
    }
        // Anciennes prestations sans image : on ne bloque pas leur modification
    $avaitDesImages = (bool) array_filter($medias, fn($m) => $m['type'] === 'image');
    // Suppressions (uniquement des médias de cette prestation)
    $fichiersSupprimes = [];
    $del = $pdo->prepare("DELETE FROM MEDIA_PRESTATION WHERE idmedia = ? AND idprestation = ?");
    foreach (array_intersect(array_map('intval', $idsSupprimes), array_keys($medias)) as $idm) {
        $del->execute([$idm, $id]);
        $fichiersSupprimes[] = $medias[$idm]['chemin'];
        unset($medias[$idm]);
    }

    // Ajouts
    $ordre = $medias ? max(array_column($medias, 'ordre')) + 1 : 0;
    $ins = $pdo->prepare("
        INSERT INTO MEDIA_PRESTATION (idprestation, chemin, type, estprincipale, ordre)
        VALUES (?, ?, ?, 0, ?)
    ");
    $idsNouveaux = [];
    foreach ($nouveaux as $i => $n) {
        $ins->execute([$id, $n['chemin'], $n['type'], $ordre]);
        $idm = (int) $pdo->lastInsertId();
        $idsNouveaux[$i] = $idm;
        $medias[$idm] = ['idmedia' => $idm, 'chemin' => $n['chemin'], 'type' => $n['type'],
                         'estprincipale' => 0, 'ordre' => $ordre];
        $ordre++;
    }

    // Image principale demandée
    $idPrincipal = null;
    if (preg_match('/^existant:(\d+)$/', $principale, $m)) {
        $idPrincipal = (int) $m[1];
    } elseif (preg_match('/^nouveau:(\d+)$/', $principale, $m)) {
        $idPrincipal = $idsNouveaux[(int) $m[1]] ?? null;
    }

    // Demande absente ou invalide : on garde l'ancienne principale, sinon la première image
    if ($idPrincipal === null || !isset($medias[$idPrincipal]) || $medias[$idPrincipal]['type'] !== 'image') {
        $idPrincipal = null;
        foreach ($medias as $idm => $med) {
            if ($med['estprincipale'] && $med['type'] === 'image') {
                $idPrincipal = $idm;
                break;
            }
        }
        if ($idPrincipal === null) {
            foreach ($medias as $idm => $med) {
                if ($med['type'] === 'image') {
                    $idPrincipal = $idm;
                    break;
                }
            }
        }
    }
        if ($idPrincipal === null) {
        if ($avaitDesImages) {
            throw new DomainException('Il faut au moins une image.');
        }
        return [$fichiersSupprimes, null]; // prestation sans image : rien à désigner
    }

    $pdo->prepare("UPDATE MEDIA_PRESTATION SET estprincipale = (idmedia = ?) WHERE idprestation = ?")
        ->execute([$idPrincipal, $id]);

    return [$fichiersSupprimes, $medias[$idPrincipal]['chemin']];
}