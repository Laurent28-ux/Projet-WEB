<?php
require_once __DIR__ . "/../../Controllers/admin-usersController.php";
$modeModif = $ancien['action'] === 'modifier';
$premier = $total > 0 ? ($page - 1) * UTILISATEURS_PAR_PAGE + 1 : 0;
$dernier = min($total, $page * UTILISATEURS_PAR_PAGE);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des utilisateurs | Click &amp; Go</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../../public/css/style.css">
    <link rel="stylesheet" href="../../../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="../../../public/css/admin-users.css?v=2">
</head>

<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/../layouts/navadmin.php'; ?>
        <div class="admin-main">
            <header class="topbar">
                <button class="icon-button menu-toggle" type="button" aria-label="Ouvrir le menu" aria-controls="admin-sidebar" aria-expanded="false">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
                <div class="breadcrumb"><span>Administration</span><i class="fa-solid fa-chevron-right" aria-hidden="true"></i><strong>Utilisateurs</strong></div>
                <div class="topbar__actions">
                    <span class="topbar__date"><i class="fa-regular fa-calendar" aria-hidden="true"></i> Mardi 24 novembre 2026</span>
                    <span class="avatar avatar--top">SL</span>
                </div>
            </header>

            <main class="dashboard users-page">
                <section class="welcome-row">
                    <div>
                        <p class="eyebrow">GESTION DES ACCÈS</p>
                        <h1>Utilisateurs</h1>
                        <p class="welcome-row__subtitle">Gérez les comptes clients et les administrateurs.</p>
                    </div>
                    <button class="button button--primary" id="open-user-modal" type="button">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Ajouter un utilisateur
                    </button>
                </section>

                <?php if ($messageSucces): ?>
                    <p class="alert alert--success">
                        <i class="fa-solid fa-circle-check"></i> <?= echapper($messageSucces) ?>
                    </p>
                <?php endif; ?>

                <?php if ($erreurSuppression): ?>
                    <p class="alert alert--error">
                        <i class="fa-solid fa-circle-exclamation"></i> <?= echapper($erreurSuppression) ?>
                    </p>
                <?php endif; ?>

                <section class="stats-grid user-stats" aria-label="Statistiques des utilisateurs">
                    <article class="stat-card">
                        <div class="stat-card__top">
                            <span class="stat-icon stat-icon--blue"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
                            <?php if ((int) $stats['nouveaux'] > 0): ?>
                                <span class="stat-change stat-change--positive"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i> +<?= (int) $stats['nouveaux'] ?> en 30 j</span>
                            <?php else: ?>
                                <span class="stat-change stat-change--neutral">Stable</span>
                            <?php endif; ?>
                        </div>
                        <p class="stat-card__label">Utilisateurs totaux</p>
                        <div class="stat-card__value"><?= number_format((int) $stats['total'], 0, ',', "\u{00A0}") ?></div>
                        <p class="stat-card__note">Tous les comptes enregistrés</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card__top"><span class="stat-icon stat-icon--green"><i class="fa-solid fa-user-check" aria-hidden="true"></i></span><span class="stat-change stat-change--positive">Actifs</span></div>
                        <p class="stat-card__label">Comptes actifs</p>
                        <div class="stat-card__value"><?= number_format((int) $stats['actifs'], 0, ',', "\u{00A0}") ?></div>
                        <p class="stat-card__note">Utilisateurs pouvant se connecter</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card__top"><span class="stat-icon stat-icon--orange"><i class="fa-solid fa-user-clock" aria-hidden="true"></i></span><span class="stat-change stat-change--neutral">À vérifier</span></div>
                        <p class="stat-card__label">En attente</p>
                        <div class="stat-card__value"><?= number_format((int) $stats['en_attente'], 0, ',', "\u{00A0}") ?></div>
                        <p class="stat-card__note">Vérification ou validation requise</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card__top"><span class="stat-icon stat-icon--violet"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span><span class="stat-change stat-change--neutral">Admin</span></div>
                        <p class="stat-card__label">Administrateurs</p>
                        <div class="stat-card__value"><?= (int) $stats['admins'] ?></div>
                        <p class="stat-card__note">Accès à l'espace d'administration</p>
                    </article>
                </section>

                <section class="panel users-panel">
                    <div class="users-toolbar">
                        <div>
                            <p class="eyebrow">LISTE DES COMPTES</p>
                            <h2>Tous les utilisateurs</h2>
                        </div>
                        <form class="users-filters" id="form-filtres" method="get">
                            <label class="table-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <span class="sr-only">Rechercher un utilisateur</span>
                                <input id="user-search" name="q" type="search" placeholder="Nom ou e-mail"
                                       value="<?= echapper($filtres['q']) ?>">
                            </label>
                            <label class="role-filter">
                                <span class="sr-only">Filtrer par rôle</span>
                                <select name="role">
                                    <option value="">Tous les rôles</option>
                                    <?php foreach (ROLES as $valeur => $libelle): ?>
                                        <option value="<?= $valeur ?>" <?= $filtres['role'] === $valeur ? 'selected' : '' ?>><?= $libelle ?>s</option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="role-filter">
                                <span class="sr-only">Filtrer par statut</span>
                                <select name="statut">
                                    <option value="">Tous les statuts</option>
                                    <?php foreach (STATUTS as $valeur => $libelle): ?>
                                        <option value="<?= $valeur ?>" <?= $filtres['statut'] === $valeur ? 'selected' : '' ?>><?= $libelle ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <button class="sr-only" type="submit">Rechercher</button>
                        </form>
                    </div>

                    <div class="table-scroll">
                        <table class="users-table">
                            <thead>
                                <tr>
                                    <th scope="col">Utilisateur</th>
                                    <th scope="col">Rôle</th>
                                    <th scope="col">Statut</th>
                                    <th scope="col">Inscription</th>
                                    <th scope="col">Dernière connexion</th>
                                    <th scope="col"><span class="sr-only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody id="users-rows">
                                <?php renderUtilisateurs($utilisateurs); ?>
                            </tbody>
                        </table>
                        <?php if (!$utilisateurs): ?>
                            <p class="table-empty">Aucun utilisateur ne correspond à ces critères.</p>
                        <?php endif; ?>
                    </div>

                    <div class="table-footer">
                        <span>Affichage de <strong><?= $premier ?> à <?= $dernier ?></strong> sur <?= number_format($total, 0, ',', "\u{00A0}") ?> utilisateur<?= $total > 1 ? 's' : '' ?></span>
                        <?php if ($nbPages > 1): ?>
                            <nav class="pagination" aria-label="Pagination">
                                <?php if ($page > 1): ?>
                                    <a href="<?= echapper(urlPage($page - 1, $filtres)) ?>" aria-label="Page précédente"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
                                <?php else: ?>
                                    <span class="is-disabled"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></span>
                                <?php endif; ?>

                                <?php foreach (pagesAffichees($page, $nbPages) as $p): ?>
                                    <?php if ($p === '...'): ?>
                                        <span>...</span>
                                    <?php else: ?>
                                        <a href="<?= echapper(urlPage($p, $filtres)) ?>"
                                           class="<?= $p === $page ? 'is-active' : '' ?>"
                                           <?= $p === $page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
                                    <?php endif; ?>
                                <?php endforeach; ?>

                                <?php if ($page < $nbPages): ?>
                                    <a href="<?= echapper(urlPage($page + 1, $filtres)) ?>" aria-label="Page suivante"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
                                <?php else: ?>
                                    <span class="is-disabled"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></span>
                                <?php endif; ?>
                            </nav>
                        <?php endif; ?>
                    </div>
                </section>

                <footer class="dashboard-footer">© 2026 Click &amp; Go <span>·</span> Gestion des utilisateurs</footer>
            </main>
        </div>
    </div>

    <div class="sidebar-backdrop" hidden></div>

    <dialog class="user-modal" id="user-modal" <?= !empty($erreurs) ? 'data-open' : '' ?>>
        <form method="post" id="user-form" autocomplete="off">
            <input type="hidden" name="action" value="<?= echapper($ancien['action']) ?>">
            <input type="hidden" name="idutilisateur" value="<?= echapper($ancien['idutilisateur']) ?>">

            <div class="modal-heading">
                <div>
                    <p class="eyebrow"><?= $modeModif ? 'COMPTE EXISTANT' : 'NOUVEAU COMPTE' ?></p>
                    <h2 id="user-modal-title"><?= $modeModif ? "Modifier l'utilisateur" : 'Ajouter un utilisateur' ?></h2>
                </div>
                <button class="modal-close" type="button" aria-label="Fermer"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>

            <?php if (!empty($erreurs)): ?>
                <ul class="form-errors">
                    <?php foreach ($erreurs as $erreur): ?>
                        <li><?= echapper($erreur) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="form-grid">
                <label>Prénom
                    <input name="prenom" type="text" maxlength="100" required value="<?= echapper($ancien['prenom']) ?>">
                </label>
                <label>Nom
                    <input name="nom" type="text" maxlength="100" required value="<?= echapper($ancien['nom']) ?>">
                </label>
                <label class="form-grid__full">Adresse e-mail
                    <input name="email" type="email" maxlength="150" required value="<?= echapper($ancien['email']) ?>">
                </label>
                <label>Téléphone
                    <input name="telephone" type="tel" maxlength="20" value="<?= echapper($ancien['telephone']) ?>">
                </label>
                <label>Mot de passe
                    <input name="motdepasse" type="password" minlength="8" autocomplete="new-password"
                           <?= $modeModif ? '' : 'required' ?>
                           placeholder="<?= $modeModif ? 'Laisser vide pour ne pas changer' : '8 caractères minimum' ?>">
                </label>
                <label>Rôle
                    <select name="role">
                        <?php foreach (ROLES as $valeur => $libelle): ?>
                            <option value="<?= $valeur ?>" <?= $ancien['role'] === $valeur ? 'selected' : '' ?>><?= $libelle ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Statut
                    <select name="statut">
                        <?php foreach (STATUTS as $valeur => $libelle): ?>
                            <option value="<?= $valeur ?>" <?= $ancien['statut'] === $valeur ? 'selected' : '' ?>><?= $libelle ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="form-grid__full">Préférences
                    <input name="preferences" type="text" maxlength="255" placeholder="Voyage, aventure, détente..."
                           value="<?= echapper($ancien['preferences']) ?>">
                </label>
            </div>

            <div class="modal-actions">
                <button class="button button--outline modal-cancel" type="button">Annuler</button>
                <button class="button button--primary" type="submit" id="user-submit">
                    <?= $modeModif ? 'Enregistrer les modifications' : "Créer l'utilisateur" ?>
                </button>
            </div>
        </form>
    </dialog>

    <script src="../../../public/js/admin-dashboard.js" defer></script>
    <script src="../../../public/js/admin-users.js?v=2" defer></script>
</body>

</html>