<?php
require_once __DIR__ . "/../../Controllers/admin-volsController.php";
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Gestion des vols | Click &amp; Go</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../../public/css/style.css">
    <link rel="stylesheet" href="../../../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="../../../public/css/admin-vols.css">
</head>

<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/../layouts/navadmin.php'; ?>
        <div class="admin-main">
            <header class="topbar"><button class="icon-button menu-toggle" type="button" aria-label="Ouvrir le menu"><i
                        class="fa-solid fa-bars"></i></button>
                <div class="breadcrumb"><span>Administration</span><i
                        class="fa-solid fa-chevron-right"></i><strong>Vols</strong></div>
                <div class="topbar__actions"><span class="topbar__date"><i class="fa-regular fa-calendar"></i> Mardi 24
                        novembre 2026</span><span class="avatar avatar--top">SL</span></div>
            </header>
            <main class="dashboard">
                <section class="welcome-row">
                    <div>
                        <p class="eyebrow">TRANSPORT AÉRIEN</p>
                        <h1>Vols</h1>
                        <p class="welcome-row__subtitle">Gérez les vols, horaires et capacités disponibles.</p>
                    </div><button class="button button--primary" id="add-item" type="button"><i
                            class="fa-solid fa-plus"></i> Ajouter un vol</button>
                </section>
                <section class="catalog-toolbar panel"><label class="table-search"><i
                            class="fa-solid fa-magnifying-glass"></i><input id="catalog-search" type="search"
                            placeholder="Ville, compagnie, numéro..."></label><label><select id="catalog-filter">
                            <option value="all">Tous les statuts</option>
                            <option value="active">Disponibles</option>
                            <option value="cancelled">Annulés</option>
                        </select></label></section>
                <section class="panel table-panel">
                    <div class="table-scroll">
                        <table class="catalog-table">
                            <thead>
                                <tr>
                                    <th>Vol</th>
                                    <th>Trajet</th>
                                    <th>Départ</th>
                                    <th>Arrivée</th>
                                    <th>Places</th>
                                    <th>Statut</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="catalog-list">
                                <?php
                                if (isset($vols)) {
                                    rendervolsCards($vols);
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="table-empty" id="no-items" hidden>Aucun vol ne correspond à cette recherche.</p>
                </section>
            </main>
        </div>
    </div>
    <div class="sidebar-backdrop" hidden></div>
    <dialog class="catalog-modal" id="catalog-modal">
        <form id="catalog-form" method="dialog">
            <div class="modal-heading">
                <div>
                    <p class="eyebrow">VOL</p>
                    <h2>Ajouter un vol</h2>
                </div><button type="button" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="form-grid"><label>Compagnie<input name="company" required></label><label>Numéro de vol<input
                        name="number" required></label><label>Départ<input name="from"
                        required></label><label>Arrivée<input name="to" required></label><label>Date de départ<input
                        name="date" type="datetime-local"></label><label>Places<input name="seats" type="number"
                        min="0"></label><label>Statut<select name="status">
                        <option value="active">Disponible</option>
                        <option value="cancelled">Annulé</option>
                    </select></label></div>
            <div class="modal-actions"><button type="button"
                    class="button button--outline modal-cancel">Annuler</button><button type="submit"
                    class="button button--primary">Enregistrer</button></div>
        </form>
    </dialog>
    <script src="../../../public/js/admin-dashboard.js" defer></script>
    <script src="../../../public/js/admin-vols.js" defer></script>
</body>

</html>