<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Gestion des hébergements | Click &amp; Go</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../../public/css/style.css">
    <link rel="stylesheet" href="../../../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="../../../public/css/admin-hebergements.css">
</head>

<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/../layouts/navadmin.php'; ?>
        <div class="admin-main">
            <header class="topbar"><button class="icon-button menu-toggle" type="button"><i
                        class="fa-solid fa-bars"></i></button>
                <div class="breadcrumb"><span>Administration</span><i
                        class="fa-solid fa-chevron-right"></i><strong>Hébergements</strong></div>
                <div class="topbar__actions"><span class="topbar__date"><i class="fa-regular fa-calendar"></i> Mardi 24
                        novembre 2026</span><span class="avatar avatar--top">SL</span></div>
            </header>
            <main class="dashboard">
                <section class="welcome-row">
                    <div>
                        <p class="eyebrow">HÔTELS &amp; SÉJOURS</p>
                        <h1>Hébergements</h1>
                        <p class="welcome-row__subtitle">Gérez les hôtels, appartements et disponibilités.</p>
                    </div><button class="button button--primary" id="add-item" type="button"><i
                            class="fa-solid fa-plus"></i> Ajouter un hébergement</button>
                </section>
                <section class="catalog-toolbar panel"><label class="table-search"><i
                            class="fa-solid fa-magnifying-glass"></i><input id="catalog-search" type="search"
                            placeholder="Nom, ville, pays..."></label><label><select id="catalog-filter">
                            <option value="all">Tous les statuts</option>
                            <option value="active">Disponibles</option>
                            <option value="inactive">Indisponibles</option>
                        </select></label></section>
                <section class="accommodation-grid" id="catalog-list">
                    <article class="accommodation-card" data-search="hotel beausejour paris france"
                        data-status="active"><img
                            src="https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=700&q=80"
                            alt="Hôtel Beauséjour">
                        <div class="accommodation-card__body">
                            <div>
                                <p class="eyebrow">PARIS · FRANCE</p>
                                <h2>Hôtel Beauséjour</h2>
                            </div>
                            <div class="accommodation-meta"><span><i class="fa-solid fa-star"></i> 4,8</span><span>À
                                    partir de 145 €</span></div><span class="status status--confirmed">Disponible</span>
                            <div class="card-actions"><button
                                    class="button button--outline button--small edit-item">Modifier</button><button
                                    class="row-menu delete-item"><i class="fa-solid fa-trash-can"></i></button></div>
                        </div>
                    </article>
                    <article class="accommodation-card" data-search="villa aegean santorin grece" data-status="active">
                        <img src="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=700&q=80"
                            alt="Villa Aegean">
                        <div class="accommodation-card__body">
                            <div>
                                <p class="eyebrow">SANTORIN · GRÈCE</p>
                                <h2>Villa Aegean</h2>
                            </div>
                            <div class="accommodation-meta"><span><i class="fa-solid fa-star"></i> 4,9</span><span>À
                                    partir de 210 €</span></div><span class="status status--confirmed">Disponible</span>
                            <div class="card-actions"><button
                                    class="button button--outline button--small edit-item">Modifier</button><button
                                    class="row-menu delete-item"><i class="fa-solid fa-trash-can"></i></button></div>
                        </div>
                    </article>
                    <article class="accommodation-card" data-search="hotel sakura kyoto japon" data-status="inactive">
                        <img src="https://images.unsplash.com/photo-1540555700478-4be289fbecef?auto=format&fit=crop&w=700&q=80"
                            alt="Hôtel Sakura">
                        <div class="accommodation-card__body">
                            <div>
                                <p class="eyebrow">KYOTO · JAPON</p>
                                <h2>Hôtel Sakura</h2>
                            </div>
                            <div class="accommodation-meta"><span><i class="fa-solid fa-star"></i> 4,6</span><span>À
                                    partir de 130 €</span></div><span
                                class="status status--cancelled">Indisponible</span>
                            <div class="card-actions"><button
                                    class="button button--outline button--small edit-item">Modifier</button><button
                                    class="row-menu delete-item"><i class="fa-solid fa-trash-can"></i></button></div>
                        </div>
                    </article>
                </section>
                <p class="table-empty" id="no-items" hidden>Aucun hébergement ne correspond à cette recherche.</p>
            </main>
        </div>
    </div>
    <div class="sidebar-backdrop" hidden></div>
    <dialog class="catalog-modal" id="catalog-modal">
        <form id="catalog-form" method="dialog">
            <div class="modal-heading">
                <div>
                    <p class="eyebrow">HÉBERGEMENT</p>
                    <h2>Ajouter un hébergement</h2>
                </div><button type="button" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="form-grid"><label>Nom de l’établissement<input name="name" required></label><label>Ville<input
                        name="city" required></label><label>Pays<input name="country"
                        required></label><label>Catégorie<select name="category">
                        <option>Hôtel</option>
                        <option>Appartement</option>
                        <option>Villa</option>
                        <option>Auberge</option>
                    </select></label><label>Prix par nuit<input name="price" type="number"
                        min="0"></label><label>Statut<select name="status">
                        <option value="active">Disponible</option>
                        <option value="inactive">Indisponible</option>
                    </select></label></div>
            <div class="modal-actions"><button type="button"
                    class="button button--outline modal-cancel">Annuler</button><button type="submit"
                    class="button button--primary">Enregistrer</button></div>
        </form>
    </dialog>
    <script src="../../../public/js/admin-dashboard.js" defer></script>
    <script src="../../../public/js/admin-hebergements.js" defer></script>
</body>

</html>