<?php
$stats = [];
try {
    require_once __DIR__ . '/../../Controllers/admin-dashboardController.php';
} catch (PDOException $exception) {
    // Keep the dashboard usable when the statistics view is misconfigured.
    $stats = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f5f8fe">
    <title>Administration | Click &amp; Go</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../../public/css/style.css">
    <link rel="stylesheet" href="../../../public/css/admin-dashboard.css">
</head>
<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/../layouts/navadmin.php'; ?>
        <div class="admin-main">
            <header class="topbar">
                <button class="icon-button menu-toggle" type="button" aria-label="Ouvrir le menu"><i
                        class="fa-solid fa-bars"></i></button>
                <div class="breadcrumb"><span>Administration</span><i class="fa-solid fa-chevron-right" aria-hidden="true"></i><strong>Vue d’ensemble</strong></div>
                <div class="topbar__actions">
                    <span class="topbar__date"><i class="fa-regular fa-calendar" aria-hidden="true"></i> Mardi 24 novembre 2026</span>
                    <button class="icon-button notification-button" type="button" aria-label="Notifications, 3 nouvelles" aria-expanded="false">
                        <i class="fa-regular fa-bell" aria-hidden="true"></i><span class="notification-dot"></span>
                    </button>
                    <span class="avatar avatar--top" aria-label="Profil de Sophie Laurent">SL</span>
                </div>
            </header>

            <main class="dashboard" id="overview">
                <section class="welcome-row">
                    <div>
                        <p class="eyebrow">MARDI 24 NOVEMBRE 2026</p>
                        <h1>Bonjour Sophie <span aria-hidden="true">👋</span></h1>
                        <p class="welcome-row__subtitle">Voici ce qui se passe sur Click &amp; Go aujourd’hui.</p>
                    </div>
                    <a class="button button--primary" href="#reservations"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i> Voir les réservations</a>
                </section>

                <section class="stats-grid" aria-label="Indicateurs clés">
                    <article class="stat-card">
                        <div class="stat-card__top"><span class="stat-icon stat-icon--blue"><i class="fa-solid fa-ticket" aria-hidden="true"></i></span><span class="stat-change stat-change--positive"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i> 12,8 %</span></div>
                        <p class="stat-card__label">Réservations totales</p>
                        <div class="stat-card__value"><?= htmlspecialchars((string) ($stats['totalreservation'] ?? 0), ENT_QUOTES, 'UTF-8') ?></div>
                        <p class="stat-card__note">par rapport au mois dernier</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card__top"><span class="stat-icon stat-icon--green"><i class="fa-solid fa-euro-sign" aria-hidden="true"></i></span><span class="stat-change stat-change--positive"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i> 8,2 %</span></div>
                        <p class="stat-card__label">Chiffre d’affaires</p>
                        <div class="stat-card__value">84 290 <small>€</small></div>
                        <p class="stat-card__note">par rapport au mois dernier</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card__top"><span class="stat-icon stat-icon--violet"><i class="fa-solid fa-users" aria-hidden="true"></i></span><span class="stat-change stat-change--positive"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i> 5,4 %</span></div>
                        <p class="stat-card__label">Clients actifs</p>
                        <div class="stat-card__value"><?= htmlspecialchars((string) ($stats['totalclient'] ?? 0), ENT_QUOTES, 'UTF-8') ?></div>
                        <p class="stat-card__note">par rapport au mois dernier</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card__top"><span class="stat-icon stat-icon--orange"><i class="fa-solid fa-globe" aria-hidden="true"></i></span><span class="stat-change stat-change--neutral">Stable</span></div>
                        <p class="stat-card__label">Destinations actives</p>
                        <div class="stat-card__value"><?= htmlspecialchars((string) ($stats['totaldestination'] ?? 0), ENT_QUOTES, 'UTF-8') ?></div>
                        <p class="stat-card__note">dans 22 pays</p>
                    </article>
                </section>

                <section class="content-grid">
                    <article class="panel destinations-panel" id="destinations">
                        <div class="panel-heading">
                            <div>
                                <p class="eyebrow">LES PLUS PRISÉES</p>
                                <h2>Destinations populaires</h2>
                            </div>
                            <a class="text-link" href="#destinations">Tout voir <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                        </div>
                        <ol class="destination-list">
                            <li class="destination-row">
                                <img src="https://images.unsplash.com/photo-1502602898657-3e91760cbb34?auto=format&amp;fit=crop&amp;w=120&amp;h=120&amp;q=75" alt="" loading="lazy">
                                <span class="destination-row__name"><strong>Paris</strong><small>France</small></span>
                                <span class="destination-row__metric"><strong>248</strong><small>réservations</small></span>
                                <span class="destination-row__trend"><i class="fa-solid fa-arrow-trend-up" aria-hidden="true"></i> 18 %</span>
                            </li>
                            <li class="destination-row">
                                <img src="https://images.unsplash.com/photo-1533105079780-92b9be482077?auto=format&amp;fit=crop&amp;w=120&amp;h=120&amp;q=75" alt="" loading="lazy">
                                <span class="destination-row__name"><strong>Santorin</strong><small>Grèce</small></span>
                                <span class="destination-row__metric"><strong>186</strong><small>réservations</small></span>
                                <span class="destination-row__trend"><i class="fa-solid fa-arrow-trend-up" aria-hidden="true"></i> 12 %</span>
                            </li>
                            <li class="destination-row">
                                <img src="https://images.unsplash.com/photo-1493976040374-85c8e12f0c0e?auto=format&amp;fit=crop&amp;w=120&amp;h=120&amp;q=75" alt="" loading="lazy">
                                <span class="destination-row__name"><strong>Kyoto</strong><small>Japon</small></span>
                                <span class="destination-row__metric"><strong>142</strong><small>réservations</small></span>
                                <span class="destination-row__trend"><i class="fa-solid fa-arrow-trend-up" aria-hidden="true"></i> 9 %</span>
                            </li>
                            <li class="destination-row">
                                <img src="https://images.unsplash.com/photo-1516483638261-f4dbaf036963?auto=format&amp;fit=crop&amp;w=120&amp;h=120&amp;q=75" alt="" loading="lazy">
                                <span class="destination-row__name"><strong>Amalfi</strong><small>Italie</small></span>
                                <span class="destination-row__metric"><strong>119</strong><small>réservations</small></span>
                                <span class="destination-row__trend"><i class="fa-solid fa-arrow-trend-up" aria-hidden="true"></i> 6 %</span>
                            </li>
                        </ol>
                    </article>
                </section>
                <footer class="dashboard-footer">© 2026 Click &amp; Go <span>·</span> Espace d’administration</footer>
            </main>
        </div>
    </div>
    <div class="sidebar-backdrop" hidden></div>
    <script src="../../../public/js/admin-dashboard.js" defer></script>
</body>
</html>
