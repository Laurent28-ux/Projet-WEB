<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Gestion des activités | Click &amp; Go</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../../public/css/style.css">
    <link rel="stylesheet" href="../../../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="../../../public/css/admin-activites.css">
</head>

<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/../layouts/navadmin.php'; ?>
        <div class="admin-main">
            <header class="topbar"><button class="icon-button menu-toggle" type="button"><i
                        class="fa-solid fa-bars"></i></button>
                <div class="breadcrumb"><span>Administration</span><i
                        class="fa-solid fa-chevron-right"></i><strong>Activités</strong></div>
                <div class="topbar__actions"><span class="topbar__date"><i class="fa-regular fa-calendar"></i> Mardi 24
                        novembre 2026</span><span class="avatar avatar--top">SL</span></div>
            </header>
            <main class="dashboard">
                <section class="welcome-row">
                    <div>
                        <p class="eyebrow">EXPÉRIENCES LOCALES</p>
                        <h1>Activités</h1>
                        <p class="welcome-row__subtitle">Gérez les visites, excursions et expériences proposées.</p>
                    </div><button class="button button--primary" id="add-item" type="button"><i
                            class="fa-solid fa-plus"></i> Ajouter une activité</button>
                </section>
                <section class="catalog-toolbar panel"><label class="table-search"><i
                            class="fa-solid fa-magnifying-glass"></i><input id="catalog-search" type="search"
                            placeholder="Activité, ville, catégorie..."></label><label><select id="category-filter">
                            <option value="all">Toutes les catégories</option>
                            <option value="culture">Culture</option>
                            <option value="nature">Nature</option>
                            <option value="sport">Sport</option>
                        </select></label><label><select id="catalog-filter">
                            <option value="all">Tous les statuts</option>
                            <option value="active">Publiées</option>
                            <option value="draft">Brouillons</option>
                        </select></label></section>
                <section class="activity-grid" id="catalog-list">
                    <article class="activity-card" data-search="visite groupe lourve paris culture"
                        data-category="culture" data-status="active">
                        <div class="activity-card__icon activity-card__icon--violet"><i
                                class="fa-solid fa-landmark"></i></div>
                        <div class="activity-card__body">
                            <p class="eyebrow">PARIS · CULTURE</p>
                            <h2>Visite guidée du Louvre</h2>
                            <p>2 h 30 · Groupe limité à 12 personnes</p>
                            <div class="activity-meta"><strong>42 € <small>/ pers.</small></strong><span
                                    class="status status--confirmed">Publiée</span></div>
                            <div class="card-actions"><button
                                    class="button button--outline button--small edit-item">Modifier</button><button
                                    class="row-menu delete-item"><i class="fa-solid fa-trash-can"></i></button></div>
                        </div>
                    </article>
                    <article class="activity-card" data-search="kayak calanques marseille nature sport"
                        data-category="nature" data-status="active">
                        <div class="activity-card__icon activity-card__icon--blue"><i
                                class="fa-solid fa-person-swimming"></i></div>
                        <div class="activity-card__body">
                            <p class="eyebrow">MARSEILLE · NATURE</p>
                            <h2>Kayak dans les calanques</h2>
                            <p>4 h · Départ matinal</p>
                            <div class="activity-meta"><strong>68 € <small>/ pers.</small></strong><span
                                    class="status status--confirmed">Publiée</span></div>
                            <div class="card-actions"><button
                                    class="button button--outline button--small edit-item">Modifier</button><button
                                    class="row-menu delete-item"><i class="fa-solid fa-trash-can"></i></button></div>
                        </div>
                    </article>
                    <article class="activity-card" data-search="rando volcan auvergne nature sport"
                        data-category="sport" data-status="draft">
                        <div class="activity-card__icon activity-card__icon--green"><i
                                class="fa-solid fa-mountain-sun"></i></div>
                        <div class="activity-card__body">
                            <p class="eyebrow">AUVERGNE · SPORT</p>
                            <h2>Randonnée au puy de Dôme</h2>
                            <p>5 h · Niveau intermédiaire</p>
                            <div class="activity-meta"><strong>35 € <small>/ pers.</small></strong><span
                                    class="status status--pending">Brouillon</span></div>
                            <div class="card-actions"><button
                                    class="button button--outline button--small edit-item">Modifier</button><button
                                    class="row-menu delete-item"><i class="fa-solid fa-trash-can"></i></button></div>
                        </div>
                    </article>
                </section>
                <p class="table-empty" id="no-items" hidden>Aucune activité ne correspond à cette recherche.</p>
            </main>
        </div>
    </div>
    <div class="sidebar-backdrop" hidden></div>
    <dialog class="catalog-modal" id="catalog-modal">
        <form id="catalog-form" method="dialog">
            <div class="modal-heading">
                <div>
                    <p class="eyebrow">EXPÉRIENCE</p>
                    <h2>Ajouter une activité</h2>
                </div><button type="button" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="form-grid"><label>Nom<input name="title" required></label><label>Ville<input name="city"
                        required></label><label>Catégorie<select name="category">
                        <option value="culture">Culture</option>
                        <option value="nature">Nature</option>
                        <option value="sport">Sport</option>
                    </select></label><label>Prix par personne<input name="price" type="number"
                        min="0"></label><label>Durée<select name="duration">
                        <option>1 heure</option>
                        <option>2 heures</option>
                        <option>Une demi-journée</option>
                        <option>Une journée</option>
                    </select></label><label>Statut<select name="status">
                        <option value="active">Publiée</option>
                        <option value="draft">Brouillon</option>
                    </select></label></div>
            <div class="modal-actions"><button type="button"
                    class="button button--outline modal-cancel">Annuler</button><button type="submit"
                    class="button button--primary">Enregistrer</button></div>
        </form>
    </dialog>
    <script src="../../../public/js/admin-dashboard.js" defer></script>
    <script src="../../../public/js/admin-activites.js" defer></script>
</body>

</html>