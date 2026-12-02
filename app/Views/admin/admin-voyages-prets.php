<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Gestion des voyages tout prêts | Click &amp; Go</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../../public/css/style.css">
    <link rel="stylesheet" href="../../../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="../../../public/css/admin-voyages-prets.css">
</head>

<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/../layouts/navadmin.php'; ?>
        <div class="admin-main">
            <header class="topbar"><button class="icon-button menu-toggle" type="button"><i
                        class="fa-solid fa-bars"></i></button>
                <div class="breadcrumb"><span>Administration</span><i
                        class="fa-solid fa-chevron-right"></i><strong>Voyages tout prêts</strong></div>
                <div class="topbar__actions"><span class="topbar__date"><i class="fa-regular fa-calendar"></i> Mardi 24
                        novembre 2026</span><span class="avatar avatar--top">SL</span></div>
            </header>
            <main class="dashboard">
                <section class="welcome-row">
                    <div>
                        <p class="eyebrow">CIRCUITS &amp; FORFAITS</p>
                        <h1>Voyages tout prêts</h1>
                        <p class="welcome-row__subtitle">Gérez les circuits organisés et offres complètes.</p>
                    </div><button class="button button--primary" id="add-item" type="button"><i
                            class="fa-solid fa-plus"></i> Ajouter un voyage</button>
                </section>
                <section class="catalog-toolbar panel"><label class="table-search"><i
                            class="fa-solid fa-magnifying-glass"></i><input id="catalog-search" type="search"
                            placeholder="Destination, titre, durée..."></label><label><select id="catalog-filter">
                            <option value="all">Tous les statuts</option>
                            <option value="active">Publiés</option>
                            <option value="draft">Brouillons</option>
                        </select></label></section>
                <section class="package-grid" id="catalog-list">
                    <article class="package-card" data-search="circuit japon 7 jours tokyo kyoto" data-status="active">
                        <div class="package-card__image"><img
                                src="https://images.unsplash.com/photo-1493976040374-85c8e12f0c0e?auto=format&fit=crop&w=700&q=80"
                                alt="Japon"><span class="status status--confirmed">Publié</span></div>
                        <div class="package-card__body">
                            <p class="eyebrow">JAPON · 7 JOURS</p>
                            <h2>Circuit Japon essentiel</h2>
                            <p>Tokyo · Kyoto · Mont Fuji</p>
                            <div class="package-meta"><strong>1 099 € <small>/ pers.</small></strong><span><i
                                        class="fa-solid fa-star"></i> 4,8</span></div>
                            <div class="card-actions"><button
                                    class="button button--outline button--small edit-item">Modifier</button><button
                                    class="row-menu delete-item"><i class="fa-solid fa-trash-can"></i></button></div>
                        </div>
                    </article>
                    <article class="package-card" data-search="grande boucle italie rome florence venise"
                        data-status="active">
                        <div class="package-card__image"><img
                                src="https://images.unsplash.com/photo-1529260830199-42c24126f198?auto=format&fit=crop&w=700&q=80"
                                alt="Italie"><span class="status status--confirmed">Publié</span></div>
                        <div class="package-card__body">
                            <p class="eyebrow">ITALIE · 10 JOURS</p>
                            <h2>Grande boucle italienne</h2>
                            <p>Rome · Florence · Venise</p>
                            <div class="package-meta"><strong>1 540 € <small>/ pers.</small></strong><span><i
                                        class="fa-solid fa-star"></i> 4,7</span></div>
                            <div class="card-actions"><button
                                    class="button button--outline button--small edit-item">Modifier</button><button
                                    class="row-menu delete-item"><i class="fa-solid fa-trash-can"></i></button></div>
                        </div>
                    </article>
                    <article class="package-card" data-search="iles grecques santorin crete athènes"
                        data-status="draft">
                        <div class="package-card__image"><img
                                src="https://images.unsplash.com/photo-1533105079780-92b9be482077?auto=format&fit=crop&w=700&q=80"
                                alt="Grèce"><span class="status status--pending">Brouillon</span></div>
                        <div class="package-card__body">
                            <p class="eyebrow">GRÈCE · 8 JOURS</p>
                            <h2>Les îles grecques</h2>
                            <p>Athènes · Santorin · Crète</p>
                            <div class="package-meta"><strong>1 320 € <small>/ pers.</small></strong><span><i
                                        class="fa-solid fa-star"></i> 4,9</span></div>
                            <div class="card-actions"><button
                                    class="button button--outline button--small edit-item">Modifier</button><button
                                    class="row-menu delete-item"><i class="fa-solid fa-trash-can"></i></button></div>
                        </div>
                    </article>
                </section>
                <p class="table-empty" id="no-items" hidden>Aucun voyage ne correspond à cette recherche.</p>
            </main>
        </div>
    </div>
    <div class="sidebar-backdrop" hidden></div>
    <dialog class="catalog-modal" id="catalog-modal">
        <form id="catalog-form" method="dialog">
            <div class="modal-heading">
                <div>
                    <p class="eyebrow">VOYAGE</p>
                    <h2>Ajouter un voyage</h2>
                </div><button type="button" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="form-grid"><label>Titre<input name="title" required></label><label>Destination<input
                        name="destination" required></label><label>Durée (jours)<input name="duration" type="number"
                        min="1"></label><label>Prix par personne<input name="price" type="number"
                        min="0"></label><label>Statut<select name="status">
                        <option value="active">Publié</option>
                        <option value="draft">Brouillon</option>
                    </select></label></div>
            <div class="modal-actions"><button type="button"
                    class="button button--outline modal-cancel">Annuler</button><button type="submit"
                    class="button button--primary">Enregistrer</button></div>
        </form>
    </dialog>
    <script src="../../../public/js/admin-dashboard.js" defer></script>
    <script src="../../../public/js/admin-voyages-prets.js" defer></script>
</body>

</html>