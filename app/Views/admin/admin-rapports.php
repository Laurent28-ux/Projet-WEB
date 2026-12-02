<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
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
                        class="fa-solid fa-chevron-right"></i><strong>Rapports</strong></div>
                <div class="topbar__actions"><span class="topbar__date"><i class="fa-regular fa-calendar"></i> Mardi 24
                        novembre 2026</span><span class="avatar avatar--top">SL</span></div>
            </header>
            <main class="dashboard">
                <section class="welcome-row">
                    <div>
                        <p class="eyebrow">Analyse detaillé</p>
                        <h1>Rapports</h1>
                        <p class="welcome-row__subtitle">Gérez le rapport.</p>
                    </div>
                </section>
                <article class="panel revenue-panel" id="reports">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">PERFORMANCE</p>
                            <h2>Évolution des revenus</h2>
                        </div>
                        <label class="period-select">
                            <span class="sr-only">Période du graphique</span>
                            <select id="chart-period">
                                <option value="week">7 derniers jours</option>
                                <option value="month">30 derniers jours</option>
                                <option value="year">12 derniers mois</option>
                            </select>
                        </label>
                    </div>
                    <div class="revenue-summary">
                        <strong id="revenue-total">18 420 €</strong><span class="stat-change stat-change--positive"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i> 12,8 %</span>
                        <span class="revenue-summary__caption">vs. période précédente</span>
                    </div>
                    <div class="chart" role="img" aria-label="Graphique des revenus sur les sept derniers jours">
                        <div class="chart__grid" aria-hidden="true"><span>5 000 €</span><span>3 750 €</span><span>2 500 €</span><span>1 250 €</span><span>0 €</span></div>
                        <div class="chart__plot" id="revenue-chart">
                            <div class="chart-bar" style="--bar-height: 32%"><span class="chart-bar__value">1 600 €</span><span class="chart-bar__fill"></span><span class="chart-bar__label">Mer</span></div>
                            <div class="chart-bar" style="--bar-height: 49%"><span class="chart-bar__value">2 450 €</span><span class="chart-bar__fill"></span><span class="chart-bar__label">Jeu</span></div>
                            <div class="chart-bar" style="--bar-height: 44%"><span class="chart-bar__value">2 180 €</span><span class="chart-bar__fill"></span><span class="chart-bar__label">Ven</span></div>
                            <div class="chart-bar" style="--bar-height: 70%"><span class="chart-bar__value">3 520 €</span><span class="chart-bar__fill"></span><span class="chart-bar__label">Sam</span></div>
                            <div class="chart-bar" style="--bar-height: 58%"><span class="chart-bar__value">2 920 €</span><span class="chart-bar__fill"></span><span class="chart-bar__label">Dim</span></div>
                            <div class="chart-bar" style="--bar-height: 47%"><span class="chart-bar__value">2 350 €</span><span class="chart-bar__fill"></span><span class="chart-bar__label">Lun</span></div>
                            <div class="chart-bar" style="--bar-height: 68%"><span class="chart-bar__value">3 400 €</span><span class="chart-bar__fill"></span><span class="chart-bar__label">Mar</span></div>
                        </div>
                    </div>
                </article>
            </main>
        </div>
</body>
<script src="../../../public/js/admin-dashboard.js" defer></script>
</html>