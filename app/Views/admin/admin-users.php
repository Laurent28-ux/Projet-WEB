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
    <link rel="stylesheet" href="../../../public/css/admin-users.css">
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
                    <button class="icon-button notification-button" type="button" aria-label="Notifications, 3 nouvelles">
                        <i class="fa-regular fa-bell" aria-hidden="true"></i><span class="notification-dot"></span>
                    </button>
                    <span class="avatar avatar--top" aria-label="Profil de Sophie Laurent">SL</span>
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

                <section class="stats-grid user-stats" aria-label="Statistiques des utilisateurs">
                    <article class="stat-card">
                        <div class="stat-card__top"><span class="stat-icon stat-icon--blue"><i class="fa-solid fa-users" aria-hidden="true"></i></span><span class="stat-change stat-change--positive"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i> 5,4 %</span></div>
                        <p class="stat-card__label">Utilisateurs totaux</p>
                        <div class="stat-card__value" id="total-users">1 528</div>
                        <p class="stat-card__note">Tous les comptes enregistrés</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card__top"><span class="stat-icon stat-icon--green"><i class="fa-solid fa-user-check" aria-hidden="true"></i></span><span class="stat-change stat-change--positive">Actifs</span></div>
                        <p class="stat-card__label">Comptes actifs</p>
                        <div class="stat-card__value" id="active-users">1 344</div>
                        <p class="stat-card__note">Utilisateurs pouvant se connecter</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card__top"><span class="stat-icon stat-icon--orange"><i class="fa-solid fa-user-clock" aria-hidden="true"></i></span><span class="stat-change stat-change--neutral">À vérifier</span></div>
                        <p class="stat-card__label">En attente</p>
                        <div class="stat-card__value" id="pending-users">96</div>
                        <p class="stat-card__note">Vérification ou validation requise</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card__top"><span class="stat-icon stat-icon--violet"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span><span class="stat-change stat-change--neutral">Admin</span></div>
                        <p class="stat-card__label">Administrateurs</p>
                        <div class="stat-card__value">8</div>
                        <p class="stat-card__note">Accès à l’espace d’administration</p>
                    </article>
                </section>

                <section class="panel users-panel">
                    <div class="users-toolbar">
                        <div>
                            <p class="eyebrow">LISTE DES COMPTES</p>
                            <h2>Tous les utilisateurs</h2>
                        </div>
                        <div class="users-filters">
                            <label class="table-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <span class="sr-only">Rechercher un utilisateur</span>
                                <input id="user-search" type="search" placeholder="Nom ou e-mail">
                            </label>
                            <label class="role-filter">
                                <span class="sr-only">Filtrer par rôle</span>
                                <select id="role-filter">
                                    <option value="all">Tous les rôles</option>
                                    <option value="client">Clients</option>
                                    <option value="admin">Administrateurs</option>
                                </select>
                            </label>
                            <label class="role-filter">
                                <span class="sr-only">Filtrer par statut</span>
                                <select id="status-filter">
                                    <option value="all">Tous les statuts</option>
                                    <option value="active">Actif</option>
                                    <option value="pending">En attente</option>
                                    <option value="suspended">Suspendu</option>
                                </select>
                            </label>
                        </div>
                    </div>

                    <div class="table-scroll">
                        <table class="users-table">
                            <thead><tr><th scope="col">Utilisateur</th><th scope="col">Rôle</th><th scope="col">Statut</th><th scope="col">Inscriptions</th><th scope="col">Dernière connexion</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                            <tbody id="users-rows">
                                <tr data-search="emma martin emma.martin@email.com" data-role="client" data-status="active">
                                    <td><span class="client-cell"><span class="avatar avatar--pink">EM</span><span><strong>Emma Martin</strong><small>emma.martin@email.com</small></span></span></td>
                                    <td><span class="role-badge role-badge--client">Client</span></td><td><span class="status status--confirmed">Actif</span></td><td><strong>24 mars 2025</strong></td><td>24 nov. 2026 · 09:42</td>
                                    <td><button class="row-menu user-action" type="button" aria-label="Actions pour Emma Martin" data-user="Emma Martin"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></button></td>
                                </tr>
                                <tr data-search="thomas bernard thomas.bernard@email.com" data-role="client" data-status="pending">
                                    <td><span class="client-cell"><span class="avatar avatar--blue">TB</span><span><strong>Thomas Bernard</strong><small>thomas.bernard@email.com</small></span></span></td>
                                    <td><span class="role-badge role-badge--client">Client</span></td><td><span class="status status--pending">En attente</span></td><td><strong>20 mai 2025</strong></td><td>Jamais connecté</td>
                                    <td><button class="row-menu user-action" type="button" aria-label="Actions pour Thomas Bernard" data-user="Thomas Bernard"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></button></td>
                                </tr>
                                <tr data-search="léa petit lea.petit@email.com" data-role="admin" data-status="active">
                                    <td><span class="client-cell"><span class="avatar avatar--yellow">LP</span><span><strong>Léa Petit</strong><small>lea.petit@email.com</small></span></span></td>
                                    <td><span class="role-badge role-badge--admin">Administratrice</span></td><td><span class="status status--confirmed">Actif</span></td><td><strong>08 janvier 2024</strong></td><td>24 nov. 2026 · 08:15</td>
                                    <td><button class="row-menu user-action" type="button" aria-label="Actions pour Léa Petit" data-user="Léa Petit"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></button></td>
                                </tr>
                                <tr data-search="nathan robert nathan.robert@email.com" data-role="client" data-status="suspended">
                                    <td><span class="client-cell"><span class="avatar avatar--green">NR</span><span><strong>Nathan Robert</strong><small>nathan.robert@email.com</small></span></span></td>
                                    <td><span class="role-badge role-badge--client">Client</span></td><td><span class="status status--cancelled">Suspendu</span></td><td><strong>14 juillet 2025</strong></td><td>18 nov. 2026 · 17:20</td>
                                    <td><button class="row-menu user-action" type="button" aria-label="Actions pour Nathan Robert" data-user="Nathan Robert"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></button></td>
                                </tr>
                                <tr data-search="camille rousseau camille.rousseau@email.com" data-role="client" data-status="active">
                                    <td><span class="client-cell"><span class="avatar avatar--purple">CR</span><span><strong>Camille Rousseau</strong><small>camille.rousseau@email.com</small></span></span></td>
                                    <td><span class="role-badge role-badge--client">Client</span></td><td><span class="status status--confirmed">Actif</span></td><td><strong>02 août 2025</strong></td><td>23 nov. 2026 · 20:04</td>
                                    <td><button class="row-menu user-action" type="button" aria-label="Actions pour Camille Rousseau" data-user="Camille Rousseau"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></button></td>
                                </tr>
                            </tbody>
                        </table>
                        <p class="table-empty" id="no-users" hidden>Aucun utilisateur ne correspond à ces critères.</p>
                    </div>

                    <div class="table-footer"><span>Affichage de <strong id="visible-users">5</strong> utilisateurs sur 1 528</span><div class="pagination" aria-label="Pagination"><button type="button" disabled aria-label="Page précédente"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button><button class="is-active" type="button" aria-current="page">1</button><button type="button">2</button><button type="button">3</button><span>...</span><button type="button">31</button><button type="button" aria-label="Page suivante"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button></div></div>
                </section>

                <footer class="dashboard-footer">© 2026 Click &amp; Go <span>·</span> Gestion des utilisateurs</footer>
            </main>
        </div>
    </div>

    <div class="sidebar-backdrop" hidden></div>

    <dialog class="user-modal" id="user-modal">
        <form method="dialog" id="user-form">
            <div class="modal-heading">
                <div><p class="eyebrow">NOUVEAU COMPTE</p><h2>Ajouter un utilisateur</h2></div>
                <button class="modal-close" type="button" aria-label="Fermer"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            <div class="form-grid">
                <label>Prénom<input name="firstName" type="text" autocomplete="given-name" required></label>
                <label>Nom<input name="lastName" type="text" autocomplete="family-name" required></label>
                <label class="form-grid__full">Adresse e-mail<input name="email" type="email" autocomplete="email" required></label>
                <label>Rôle<select name="role"><option value="client">Client</option><option value="admin">Administrateur</option></select></label>
                <label>Statut<select name="status"><option value="active">Actif</option><option value="pending">En attente</option><option value="suspended">Suspendu</option></select></label>
            </div>
            <div class="modal-actions"><button class="button button--outline modal-cancel" type="button">Annuler</button><button class="button button--primary" type="submit">Créer l’utilisateur</button></div>
        </form>
    </dialog>

    <div class="action-menu" id="action-menu" hidden>
        <button type="button" data-action="view"><i class="fa-regular fa-eye" aria-hidden="true"></i> Voir le profil</button>
        <button type="button" data-action="edit"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i> Modifier</button>
        <button type="button" data-action="status"><i class="fa-solid fa-toggle-on" aria-hidden="true"></i> Modifier le statut</button>
        <button class="action-menu__danger" type="button" data-action="delete"><i class="fa-regular fa-trash-can" aria-hidden="true"></i> Supprimer</button>
    </div>

    <script src="../../../public/js/admin-dashboard.js" defer></script>
    <script src="../../../public/js/admin-users.js" defer></script>
</body>
</html>
