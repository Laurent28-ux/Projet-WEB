<?php
require_once __DIR__ . "/../Models/admin-users.php";

// Mettre false une fois la page terminée : affiche le vrai message MySQL en cas d'erreur
const MODE_DEBUG = true;

$erreurs = [];             // erreurs du formulaire (affichées dans la modale)
$erreurSuppression = null; // erreur de suppression (affichée en haut de page)
$ancien = [
    'action' => 'ajouter', 'idutilisateur' => '', 'prenom' => '', 'nom' => '', 'email' => '',
    'telephone' => '', 'role' => 'client', 'statut' => 'actif', 'preferences' => '',
];

$messages = [
    'ajout' => 'Utilisateur créé avec succès.',
    'modif' => 'Utilisateur modifié avec succès.',
    'suppr' => 'Utilisateur supprimé.',
];
$messageSucces = $messages[parametre($_GET, 'msg')] ?? null;

// Filtres de la liste (dans l'adresse de la page)
$filtres = [
    'q'      => mb_substr(parametre($_GET, 'q'), 0, 100),
    'role'   => isset(ROLES[parametre($_GET, 'role')]) ? parametre($_GET, 'role') : '',
    'statut' => isset(STATUTS[parametre($_GET, 'statut')]) ? parametre($_GET, 'statut') : '',
];

// ===== Aiguillage des actions =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = parametre($_POST, 'action');

    try {
        if ($action === 'supprimer') {
            $erreurSuppression = traiterSuppression($pdo);
        } elseif ($action === 'ajouter' || $action === 'modifier') {
            traiterFormulaire($pdo, $action, $erreurs, $ancien);
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $detail = MODE_DEBUG ? ' [' . $e->getMessage() . ']' : '';
        if ($action === 'supprimer') {
            $erreurSuppression = 'Erreur lors de la suppression. Réessayez.' . $detail;
        } else {
            $erreurs[] = "Erreur lors de l'enregistrement. Réessayez." . $detail;
        }
    }
}

// ===== Données de la page =====
$stats = statsUtilisateurs($pdo);
$liste = listerUtilisateurs($pdo, $filtres['q'], $filtres['role'], $filtres['statut'], max(1, (int) parametre($_GET, 'page')));
$utilisateurs = $liste['lignes'];
$total   = $liste['total'];
$page    = $liste['page'];
$nbPages = $liste['nb_pages'];

// ===== Traitements =====
function parametre(array $source, string $nom): string
{
    $valeur = $source[$nom] ?? '';
    return is_string($valeur) ? trim($valeur) : '';
}

// On revient sur la même page de la liste, avec les mêmes filtres
function rediriger(string $msg): void
{
    $params = array_filter(
        array_intersect_key($_GET, array_flip(['q', 'role', 'statut', 'page'])),
        fn($v) => is_string($v) && $v !== ''
    );
    $params['msg'] = $msg;
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '?' . http_build_query($params));
    exit;
}

function traiterSuppression(PDO $pdo): ?string
{
    $id = parametre($_POST, 'idutilisateur');
    $utilisateur = trouverUtilisateur($pdo, $id);

    if (!$utilisateur) {
        return 'Utilisateur introuvable.';
    }
    if ($utilisateur['role'] === 'admin' && $utilisateur['statut'] === 'actif'
        && compterAdminsActifs($pdo, $id) === 0) {
        return 'Impossible de supprimer le dernier administrateur actif.';
    }

    $nb = compterReservationsUtilisateur($pdo, $id);
    $messageReservations = "Impossible de supprimer {$utilisateur['prenom']} {$utilisateur['nom']} : "
                         . "ce compte est lié à des réservations. Suspendez-le plutôt.";
    if ($nb > 0) {
        return $messageReservations;
    }

    try {
        supprimerUtilisateur($pdo, $id);
    } catch (PDOException $e) {
        // 1451 = référencé ailleurs (réservations, avis...)
        if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
            return $messageReservations;
        }
        throw $e;
    }

    rediriger('suppr');
    return null;
}

function traiterFormulaire(PDO $pdo, string $action, array &$erreurs, array &$ancien): void
{
    $ancien = [
        'action'        => $action,
        'idutilisateur' => parametre($_POST, 'idutilisateur'),
        'prenom'        => parametre($_POST, 'prenom'),
        'nom'           => parametre($_POST, 'nom'),
        'email'         => mb_strtolower(parametre($_POST, 'email')),
        'telephone'     => parametre($_POST, 'telephone'),
        'role'          => parametre($_POST, 'role'),
        'statut'        => parametre($_POST, 'statut'),
        'preferences'   => parametre($_POST, 'preferences'),
    ];
    $a = $ancien;
    $motDePasse = is_string($_POST['motdepasse'] ?? null) ? $_POST['motdepasse'] : ''; // jamais renvoyé au formulaire
    $id = $a['idutilisateur'];

    $existant = null;
    if ($action === 'modifier') {
        $existant = trouverUtilisateur($pdo, $id);
        if (!$existant) {
            $erreurs[] = 'Utilisateur introuvable.';
            return;
        }
    }

    if ($a['prenom'] === '' || mb_strlen($a['prenom']) > 100) {
        $erreurs[] = 'Le prénom est obligatoire (100 caractères maximum).';
    }
    if ($a['nom'] === '' || mb_strlen($a['nom']) > 100) {
        $erreurs[] = 'Le nom est obligatoire (100 caractères maximum).';
    }
    if (!filter_var($a['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($a['email']) > 150) {
        $erreurs[] = "L'adresse e-mail n'est pas valide.";
    } elseif (emailPris($pdo, $a['email'], $id)) {
        $erreurs[] = 'Cette adresse e-mail est déjà utilisée.';
    }
    if ($a['telephone'] !== '' && !preg_match('/^\+?[0-9][0-9 .()\-]{5,19}$/', $a['telephone'])) {
        $erreurs[] = "Le numéro de téléphone n'est pas valide.";
    }
    if (!isset(ROLES[$a['role']])) {
        $erreurs[] = 'Rôle invalide.';
    }
    if (!isset(STATUTS[$a['statut']])) {
        $erreurs[] = 'Statut invalide.';
    }
    if (mb_strlen($a['preferences']) > 255) {
        $erreurs[] = 'Les préférences sont limitées à 255 caractères.';
    }

    // Mot de passe : obligatoire à la création, facultatif ensuite
    if ($action === 'ajouter' && $motDePasse === '') {
        $erreurs[] = 'Le mot de passe est obligatoire.';
    } elseif ($motDePasse !== '' && mb_strlen($motDePasse) < 8) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }

    // Il doit toujours rester un administrateur actif
    if ($existant && $existant['role'] === 'admin' && $existant['statut'] === 'actif'
        && ($a['role'] !== 'admin' || $a['statut'] !== 'actif')
        && compterAdminsActifs($pdo, $id) === 0) {
        $erreurs[] = 'Il doit rester au moins un administrateur actif.';
    }

    if ($erreurs) {
        return;
    }

    $donnees = [
        'prenom'      => $a['prenom'],
        'nom'         => $a['nom'],
        'email'       => $a['email'],
        'telephone'   => $a['telephone'] !== '' ? $a['telephone'] : null,
        'role'        => $a['role'],
        'statut'      => $a['statut'],
        'preferences' => $a['preferences'] !== '' ? $a['preferences'] : null,
        'hash'        => $motDePasse !== '' ? password_hash($motDePasse, PASSWORD_DEFAULT) : null,
    ];

    try {
        if ($action === 'ajouter') {
            ajouterUtilisateur($pdo, $donnees);
            rediriger('ajout');
        }
        modifierUtilisateur($pdo, $id, $donnees);
        rediriger('modif');
    } catch (PDOException $e) {
        // 1062 = adresse e-mail déjà prise entre-temps
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            $erreurs[] = 'Cette adresse e-mail est déjà utilisée.';
            return;
        }
        throw $e;
    }
}

// ===== Affichage =====
function echapper(string $valeur): string
{
    return htmlspecialchars($valeur, ENT_QUOTES, 'UTF-8');
}

function initiales(string $prenom, string $nom): string
{
    return mb_strtoupper(mb_substr($prenom, 0, 1, 'UTF-8') . mb_substr($nom, 0, 1, 'UTF-8'), 'UTF-8');
}

// Couleur de l'avatar : toujours la même pour un même utilisateur
function couleurAvatar(string $id): string
{
    $couleurs = ['pink', 'blue', 'yellow', 'green', 'purple'];
    return $couleurs[crc32($id) % count($couleurs)];
}

// "24 mars 2025"
function dateLongue(?string $date): string
{
    $ts = $date ? strtotime($date) : false;
    if (!$ts) {
        return '—';
    }
    $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin',
             'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    return date('d', $ts) . ' ' . $mois[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

// "24 nov. 2026 · 09:42"
function dateHeure(?string $date): string
{
    $ts = $date ? strtotime($date) : false;
    if (!$ts) {
        return 'Jamais connecté';
    }
    $mois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin',
             'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    return date('j', $ts) . ' ' . $mois[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts) . ' · ' . date('H:i', $ts);
}

function libelleRole(string $role, string $prenom): string
{
    return $role === 'admin' ? 'Administrateur' : 'Client';
}

function classeStatut(string $statut): string
{
    return match ($statut) {
        'actif'      => 'status--confirmed',
        'en_attente' => 'status--pending',
        default      => 'status--cancelled',
    };
}

function renderUtilisateurs(array $utilisateurs): void
{
    foreach ($utilisateurs as $u) {
        $id        = echapper((string) $u['idutilisateur']);
        $prenom    = echapper((string) $u['prenom']);
        $nom       = echapper((string) $u['nom']);
        $email     = echapper((string) $u['email']);
        $nomComplet = trim($prenom . ' ' . $nom);
        $role      = (string) $u['role'];
        $statut    = (string) $u['statut'];

        $recherche = echapper(mb_strtolower($u['prenom'] . ' ' . $u['nom'] . ' ' . $u['email'], 'UTF-8'));

        // Les data-* servent à pré-remplir la modale de modification
        echo '<tr data-search="' . $recherche . '"'
           . ' data-id="' . $id . '" data-prenom="' . $prenom . '" data-nom="' . $nom . '"'
           . ' data-email="' . $email . '" data-telephone="' . echapper((string) ($u['telephone'] ?? '')) . '"'
           . ' data-role="' . echapper($role) . '" data-statut="' . echapper($statut) . '"'
           . ' data-preferences="' . echapper((string) ($u['preferences'] ?? '')) . '">';

        echo '<td><span class="client-cell"><span class="avatar avatar--' . couleurAvatar((string) $u['idutilisateur']) . '">'
           . echapper(initiales((string) $u['prenom'], (string) $u['nom'])) . '</span>'
           . '<span><strong>' . $nomComplet . '</strong><small>' . $email . '</small></span></span></td>';
        echo '<td><span class="role-badge role-badge--' . ($role === 'admin' ? 'admin' : 'client') . '">'
           . (ROLES[$role] ?? $role) . '</span></td>';
        echo '<td><span class="status ' . classeStatut($statut) . '">' . (STATUTS[$statut] ?? $statut) . '</span></td>';
        echo '<td><strong>' . dateLongue($u['date_inscription']) . '</strong></td>';
        echo '<td>' . dateHeure($u['derniere_connexion']) . '</td>';

        echo '<td><div class="row-actions">';
        echo '<button type="button" class="row-menu edit-user" aria-label="Modifier ' . $nomComplet . '">'
           . '<i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></button>';
        echo '<form method="post" class="delete-form" data-nom="' . $nomComplet . '">';
        echo '<input type="hidden" name="action" value="supprimer">';
        echo '<input type="hidden" name="idutilisateur" value="' . $id . '">';
        echo '<button type="submit" class="row-menu" aria-label="Supprimer ' . $nomComplet . '">'
           . '<i class="fa-regular fa-trash-can" aria-hidden="true"></i></button></form>';
        echo '</div></td>';
        echo '</tr>';
    }
}

// Adresse d'une page de la liste, en gardant la recherche et les filtres
function urlPage(int $page, array $filtres): string
{
    $params = array_filter($filtres, fn($v) => $v !== '');
    if ($page > 1) {
        $params['page'] = $page;
    }
    return '?' . http_build_query($params);
}

// 1 … 4 5 6 … 31
function pagesAffichees(int $page, int $nbPages): array
{
    $pages = array_unique(array_filter(
        [1, $page - 1, $page, $page + 1, $nbPages],
        fn($p) => $p >= 1 && $p <= $nbPages
    ));
    sort($pages);

    $resultat = [];
    $precedent = 0;
    foreach ($pages as $p) {
        if ($p - $precedent > 1) {
            $resultat[] = '...';
        }
        $resultat[] = $p;
        $precedent = $p;
    }
    return $resultat;
}