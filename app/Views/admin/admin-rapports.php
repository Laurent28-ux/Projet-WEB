<?php
require_once __DIR__ . "/../../Controllers/admin-rapportsController.php";

$statutsAffiches = [
    'confirmee' => 'Confirmées',
    'attente'   => 'En attente',
    'annulee'   => 'Annulées',
];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapports | Click &amp; Go</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../../public/css/style.css">
    <link rel="stylesheet" href="../../../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="../../../public/css/admin-rapports.css">
</head>

<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/../layouts/navadmin.php'; ?>
        <div class="admin-main">
            <header class="topbar">
                <button class="icon-button menu-toggle" type="button" aria-label="Ouvrir le menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="breadcrumb">
                    <span>Administration</span><i class="fa-solid fa-chevron-right"></i><strong>Rapports</strong>
                </div>
                <div class="topbar__actions">
                    <span class="topbar__date"><i class="fa-regular fa-calendar"></i> Mardi 24 novembre 2026</span>
                    <span class="avatar avatar--top">SL</span>
                </div>
            </header>

            <main class="dashboard">
                <section class="welcome-row">
                    <div>
                        <p class="eyebrow">ANALYSE DÉTAILLÉE</p>
                        <h1>Rapports</h1>
                        <p class="welcome-row__subtitle">Suivez le chiffre d'affaires et l'activité des réservations.</p>
                    </div>
                    <a class="button button--outline" href="<?= echapper($urlExport) ?>">
                        <i class="fa-solid fa-file-csv"></i> Exporter en CSV
                    </a>
                </section>

                <form class="panel rapport-filtres" method="get" id="form-periode">
                    <label>Période
                        <select name="periode" id="rapport-periode">
                            <?php foreach (PERIODES as $valeur => $libelle): ?>
                                <option value="<?= $valeur ?>" <?= $periode === $valeur ? 'selected' : '' ?>><?= $libelle ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="rapport-perso" hidden>Du
                        <input type="date" name="du" value="<?= $debut->format('Y-m-d') ?>">
                    </label>
                    <label class="rapport-perso" hidden>Au
                        <input type="date" name="au" value="<?= $fin->format('Y-m-d') ?>">
                    </label>
                    <button class="button button--primary" type="submit">Appliquer</button>
                    <span class="rapport-periode-libelle">
                        Du <?= echapper(dateCourte($debut->format('Y-m-d'))) ?>
                        au <?= echapper(dateCourte($fin->format('Y-m-d'))) ?>
                        · comparé aux <?= $nbJours ?> jours précédents
                    </span>
                </form>

                <?php if ($erreurPeriode): ?>
                    <p class="alert alert--error">
                        <i class="fa-solid fa-circle-exclamation"></i> <?= echapper($erreurPeriode) ?>
                        Affichage des 30 derniers jours.
                    </p>
                <?php endif; ?>

                <section class="kpi-grid">
                    <?php foreach ($kpis as $kpi): ?>
                        <article class="panel kpi-card">
                            <p class="kpi-card__label"><?= echapper($kpi['libelle']) ?></p>
                            <strong class="kpi-card__value"><?= echapper($kpi['valeur']) ?></strong>
                            <?= $kpi['variation'] ?>
                            <p class="kpi-card__detail"><?= echapper($kpi['detail']) ?></p>
                        </article>
                    <?php endforeach; ?>
                </section>

                <article class="panel revenue-panel" id="reports">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">PERFORMANCE</p>
                            <h2>Évolution des revenus</h2>
                        </div>
                    </div>
                    <div class="revenue-summary">
                        <strong><?= echapper(formaterEuros($stats['ca'])) ?></strong>
                        <?= $kpis[0]['variation'] ?>
                        <span class="revenue-summary__caption">vs. période précédente</span>
                    </div>
                    <div class="chart<?= count($serie) > 14 ? ' chart--dense' : '' ?>" role="img"
                         aria-label="Graphique des revenus confirmés du <?= echapper(dateCourte($debut->format('Y-m-d'))) ?> au <?= echapper(dateCourte($fin->format('Y-m-d'))) ?>">
                        <div class="chart__grid" aria-hidden="true">
                            <?php foreach ($graduations as $graduation): ?>
                                <span><?= echapper($graduation) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <div class="chart__plot">
                            <?php foreach ($serie as $point): ?>
                                <div class="chart-bar" style="--bar-height: <?= $point['hauteur'] ?>%"
                                     title="<?= echapper($point['titre']) ?>">
                                    <span class="chart-bar__value"><?= echapper(formaterEuros($point['ca'], 0)) ?></span>
                                    <span class="chart-bar__fill"></span>
                                    <span class="chart-bar__label"><?= echapper($point['label']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php if ($stats['ca'] == 0): ?>
                        <p class="rapport-vide">Aucune réservation confirmée sur cette période.</p>
                    <?php endif; ?>
                </article>

                <section class="rapport-grid">
                    <article class="panel rapport-panel">
                        <div class="panel-heading">
                            <div>
                                <p class="eyebrow">RÉSERVATIONS</p>
                                <h2>Répartition par statut</h2>
                            </div>
                        </div>
                        <?php if ($stats['nb_total'] === 0): ?>
                            <p class="rapport-vide">Aucune réservation sur cette période.</p>
                        <?php else: ?>
                            <ul class="rapport-liste">
                                <?php foreach ($statutsAffiches as $cle => $libelle):
                                    $ligne = $stats['statuts'][$cle];
                                    $part = $ligne['nb'] / $stats['nb_total'] * 100;
                                ?>
                                    <li class="rapport-ligne">
                                        <div class="rapport-ligne__tete">
                                            <span><?= $libelle ?> · <?= $ligne['nb'] ?></span>
                                            <strong><?= echapper(formaterEuros($ligne['montant'])) ?></strong>
                                        </div>
                                        <div class="rapport-barre">
                                            <span class="rapport-barre__<?= $cle ?>"
                                                  style="width: <?= number_format($part, 1, '.', '') ?>%"></span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </article>

                    <article class="panel rapport-panel">
                        <div class="panel-heading">
                            <div>
                                <p class="eyebrow">DESTINATIONS</p>
                                <h2>Revenus par catégorie</h2>
                            </div>
                        </div>
                        <?php if (!$categories): ?>
                            <p class="rapport-vide">Aucun revenu confirmé sur cette période.</p>
                        <?php else: ?>
                            <ul class="rapport-liste">
                                <?php foreach ($categories as $categorie):
                                    $ca = (float) $categorie['ca'];
                                    $largeur = $maxCategorie > 0 ? $ca / $maxCategorie * 100 : 0;
                                ?>
                                    <li class="rapport-ligne">
                                        <div class="rapport-ligne__tete">
                                            <span><?= echapper((string) ($categorie['categorie'] ?: 'Sans catégorie')) ?> · <?= (int) $categorie['nb'] ?></span>
                                            <strong><?= echapper(formaterEuros($ca)) ?></strong>
                                        </div>
                                        <div class="rapport-barre">
                                            <span class="rapport-barre__categorie"
                                                  style="width: <?= number_format($largeur, 1, '.', '') ?>%"></span>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </article>
                </section>

                <article class="panel rapport-panel rapport-panel--large">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">CLASSEMENT</p>
                            <h2>Destinations les plus rentables</h2>
                        </div>
                    </div>
                    <?php if (!$topDestinations): ?>
                        <p class="rapport-vide">Aucune réservation confirmée sur cette période.</p>
                    <?php else: ?>
                        <div class="table-scroll">
                            <table class="rapport-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Destination</th>
                                        <th>Catégorie</th>
                                        <th>Réservations</th>
                                        <th>Revenus</th>
                                        <th>Part du total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topDestinations as $rang => $dest):
                                        $part = $stats['ca'] > 0 ? (float) $dest['ca'] / $stats['ca'] * 100 : 0;
                                    ?>
                                        <tr>
                                            <td><?= $rang + 1 ?></td>
                                            <td>
                                                <strong><?= echapper((string) $dest['nomdestination']) ?></strong>
                                                <small><?= echapper(trim($dest['nomville'] . ', ' . $dest['nompays'], ', ')) ?></small>
                                            </td>
                                            <td><?= echapper((string) ($dest['categorie'] ?: '—')) ?></td>
                                            <td><?= (int) $dest['nb'] ?></td>
                                            <td><strong><?= echapper(formaterEuros((float) $dest['ca'])) ?></strong></td>
                                            <td><?= number_format($part, 1, ',', '') ?> %</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </article>

                <article class="panel rapport-panel rapport-panel--large">
                    <div class="panel-heading">
                        <div>
                            <p class="eyebrow">CLIENTS</p>
                            <h2>Meilleurs clients</h2>
                        </div>
                    </div>
                    <?php if (!$topClients): ?>
                        <p class="rapport-vide">Aucune réservation confirmée sur cette période.</p>
                    <?php else: ?>
                        <div class="table-scroll">
                            <table class="rapport-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Client</th>
                                        <th>Réservations</th>
                                        <th>Total dépensé</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topClients as $rang => $client): ?>
                                        <tr>
                                            <td><?= $rang + 1 ?></td>
                                            <td>
                                                <strong><?= echapper(trim($client['prenom'] . ' ' . $client['nom'])) ?></strong>
                                                <small><?= echapper((string) $client['email']) ?></small>
                                            </td>
                                            <td><?= (int) $client['nb'] ?></td>
                                            <td><strong><?= echapper(formaterEuros((float) $client['ca'])) ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </article>
            </main>
        </div>
    </div>

    <script src="../../../public/js/admin-dashboard.js" defer></script>
    <script src="../../../public/js/admin-rapports.js" defer></script>
</body>

</html>