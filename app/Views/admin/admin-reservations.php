<?php
require_once __DIR__ . "/../../Controllers/admin-reservationsController.php";
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des réservations | Click &amp; Go</title>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../../public/css/style.css">
    <link rel="stylesheet" href="../../../public/css/admin-dashboard.css">
</head>

<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/../layouts/navadmin.php'; ?>
        <div class="admin-main">
            <header class="topbar"><button class="icon-button menu-toggle" type="button"><i
                        class="fa-solid fa-bars"></i></button>
                <div class="breadcrumb"><span>Administration</span><i
                        class="fa-solid fa-chevron-right"></i><strong>Réservations</strong></div>
                <div class="topbar__actions"><span class="topbar__date"><i class="fa-regular fa-calendar"></i> Mardi 24
                        novembre 2026</span><span class="avatar avatar--top">SL</span></div>
            </header>
            <main class="dashboard">
                <section class="welcome-row">
                    <div>
                        <p class="eyebrow">CATALOGUE RESERVATION</p>
                        <h1>Réservations</h1>
                        <p class="welcome-row__subtitle">Gérez les réservations faites par l'utilisateur.</p>
                    </div>
                </section>
                <section class="panel reservations-panel" id="reservations">
                    <div class="panel-heading reservations-heading">
                        <div>
                            <p class="eyebrow">ACTIVITÉ RÉCENTE</p>
                            <h2>Dernières réservations</h2>
                        </div>
                        <div class="reservations-actions">
                            <label class="table-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <span class="sr-only">Rechercher une réservation</span>
                                <input id="reservation-search" type="search" placeholder="Rechercher...">
                            </label>
                        </div>
                    </div>
                    <div class="table-scroll">
                        <table class="reservation-table">
                            <thead>
                                <tr>
                                    <th scope="col">Client</th>
                                    <th scope="col">Destination</th>
                                    <th scope="col">Date de réservation</th>
                                    <th scope="col">Montant</th>
                                    <th scope="col">Statut</th>
                                    <th scope="col"><span class="sr-only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody id="reservation-rows">
                                <?php if (isset($reservations)) renderReservationsCards($reservations); ?>
                            </tbody>
                        </table>
                        <p class="table-empty" id="no-reservations" hidden>Aucune réservation ne correspond à votre recherche.</p>
                    </div>
                    <div class="table-footer"><span>Affichage de <strong id="visible-reservations"><?= isset($reservations) ? count($reservations) : 0 ?></strong> réservations</span></div>
                </section>
                       </main>
        </div>
    </div>
    <script src="../../../public/js/admin-dashboard.js" defer></script>
</body>

</html>