<?php
require_once __DIR__ . "/../../Controllers/admin-avisController.php";
$premier = $total > 0 ? ($page - 1) * AVIS_PAR_PAGE + 1 : 0;
$dernier = min($total, $page * AVIS_PAR_PAGE);
$moyenne = $stats['moyenne'] !== null ? (float) $stats['moyenne'] : null;
$totalPublies = (int) $stats['publies'];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avis clients | Click &amp; Go</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../../../public/css/style.css">
    <link rel="stylesheet" href="../../../public/css/admin-dashboard.css">
    <link rel="stylesheet" href="../../../public/css/admin-users.css?v=2">
    <link rel="stylesheet" href="../../../public/css/admin-avis.css">
</head>

<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/../layouts/navadmin.php'; ?>
        <div class="admin-main">
            <header class="topbar">
                <button class="icon-button menu-toggle" type="button" aria-label="Ouvrir le menu">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
                <div class="breadcrumb"><span>Administration</span><i class="fa-solid fa-chevron-right" aria-hidden="true"></i><strong>Avis clients</strong></div>
                <div class="topbar__actions">
                    <span class="topbar__date"><i class="fa-regular fa-calendar" aria-hidden="true"></i> Mardi 24 novembre 2026</span>
                    <span class="avatar avatar--top">SL</span>
                </div>
            </header>

            <main class="dashboard users-page">
                <section class="welcome-row">
                    <div>
                        <p class="eyebrow">MODÉRATION</p>
                        <h1>Avis clients</h1>
                        <p class="welcome-row__subtitle">Publiez les avis, masquez ceux qui posent problème et répondez à vos clients.</p>
                    </div>
                </section>

                <?php if ($messageSucces): ?>
                    <p class="alert alert--success">
                        <i class="fa-solid fa-circle-check"></i> <?= echapper($messageSucces) ?>
                    </p>
                <?php endif; ?>

                <?php if ($erreurAction): ?>
                    <p class="alert alert--error">
                        <i class="fa-solid fa-circle-exclamation"></i> <?= echapper($erreurAction) ?>
                    </p>
                <?php endif; ?>

                <section class="stats-grid user-stats" aria-label="Statistiques des avis">
                    <article class="stat-card">
                        <div class="stat-card__top">
                            <span class="stat-icon stat-icon--orange"><i class="fa-solid fa-star" aria-hidden="true"></i></span>
                            <?= $moyenne !== null ? etoiles((int) round($moyenne)) : '' ?>
                        </div>
                        <p class="stat-card__label">Note moyenne</p>
                        <div class="stat-card__value"><?= $moyenne !== null ? number_format($moyenne, 1, ',', '') . ' / 5' : '—' ?></div>
                        <p class="stat-card__note">Sur <?= $totalPublies ?> avis publié<?= $totalPublies > 1 ? 's' : '' ?></p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card__top"><span class="stat-icon stat-icon--green"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span><span class="stat-change stat-change--positive">En ligne</span></div>
                        <p class="stat-card__label">Avis publiés</p>
                        <div class="stat-card__value"><?= $totalPublies ?></div>
                        <p class="stat-card__note">Visibles par les visiteurs</p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card__top"><span class="stat-icon stat-icon--blue"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i></span><span class="stat-change stat-change--neutral"><?= (int) $stats['en_attente'] > 0 ? 'À traiter' : 'À jour' ?></span></div>
                        <p class="stat-card__label">À modérer</p>
                        <div class="stat-card__value"><?= (int) $stats['en_attente'] ?></div>
                        <p class="stat-card__note">
                            <?php if ((int) $stats['en_attente'] > 0): ?>
                                <a href="?statut=en_attente">Voir les avis à modérer</a>
                            <?php else: ?>
                                Aucun avis en attente
                            <?php endif; ?>
                        </p>
                    </article>
                    <article class="stat-card">
                        <div class="stat-card__top"><span class="stat-icon stat-icon--violet"><i class="fa-solid fa-eye-slash" aria-hidden="true"></i></span><span class="stat-change stat-change--neutral">Masqués</span></div>
                        <p class="stat-card__label">Avis masqués</p>
                        <div class="stat-card__value"><?= (int) $stats['masques'] ?></div>
                        <p class="stat-card__note">Retirés de l'affichage public</p>
                    </article>
                </section>

                <section class="panel avis-panel">
                    <p class="eyebrow">NOTES</p>
                    <h2>Répartition des avis publiés</h2>
                    <ul class="avis-repartition">
                        <?php for ($n = 5; $n >= 1; $n--):
                            $nb = $stats['repartition'][$n];
                            $part = $totalPublies > 0 ? $nb / $totalPublies * 100 : 0;
                        ?>
                            <li>
                                <a href="?note=<?= $n ?>&amp;statut=publie"><?= $n ?> <i class="fa-solid fa-star" aria-hidden="true"></i></a>
                                <div class="avis-barre"><span style="width: <?= number_format($part, 1, '.', '') ?>%"></span></div>
                                <span><?= $nb ?></span>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </section>

                <section class="panel users-panel">
                    <div class="users-toolbar">
                        <div>
                            <p class="eyebrow">LISTE DES AVIS</p>
                            <h2>Tous les avis</h2>
                        </div>
                        <form class="users-filters" id="form-filtres" method="get">
                            <label class="table-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <span class="sr-only">Rechercher un avis</span>
                                <input name="q" type="search" placeholder="Client, destination, texte..."
                                       value="<?= echapper($filtres['q']) ?>">
                            </label>
                            <label class="role-filter">
                                <span class="sr-only">Filtrer par note</span>
                                <select name="note">
                                    <option value="">Toutes les notes</option>
                                    <?php for ($n = 5; $n >= 1; $n--): ?>
                                        <option value="<?= $n ?>" <?= $filtres['note'] === (string) $n ? 'selected' : '' ?>><?= $n ?> étoile<?= $n > 1 ? 's' : '' ?></option>
                                    <?php endfor; ?>
                                </select>
                            </label>
                            <label class="role-filter">
                                <span class="sr-only">Filtrer par statut</span>
                                <select name="statut">
                                    <option value="">Tous les statuts</option>
                                    <?php foreach (STATUTS_AVIS as $valeur => $libelle): ?>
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
                                    <th scope="col">Client</th>
                                    <th scope="col">Avis</th>
                                    <th scope="col">Élément noté</th>
                                    <th scope="col">Date</th>
                                    <th scope="col">Statut</th>
                                    <th scope="col"><span class="sr-only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody id="avis-rows">
                                <?php renderAvis($avis); ?>
                            </tbody>
                        </table>
                        <?php if (!$avis): ?>
                            <p class="table-empty">Aucun avis ne correspond à ces critères.</p>
                        <?php endif; ?>
                    </div>

                    <div class="table-footer">
                        <span>Affichage de <strong><?= $premier ?> à <?= $dernier ?></strong> sur <?= $total ?> avis</span>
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

                <footer class="dashboard-footer">© 2026 Click &amp; Go <span>·</span> Avis clients</footer>
            </main>
        </div>
    </div>

    <div class="sidebar-backdrop" hidden></div>

    <dialog class="user-modal" id="avis-modal" <?= !empty($erreurs) ? 'data-open' : '' ?>>
        <form method="post" id="avis-form">
            <input type="hidden" name="action" value="repondre">
            <input type="hidden" name="idavis" value="<?= echapper($ancien['idavis']) ?>">

            <div class="modal-heading">
                <div>
                    <p class="eyebrow">RÉPONSE</p>
                    <h2>Répondre à l'avis</h2>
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

            <div class="avis-contexte">
                <p class="avis-contexte__client"><strong id="avis-client"></strong> · <span id="avis-element"></span></p>
                <div id="avis-etoiles" class="etoiles"></div>
                <p class="avis-contexte__titre" id="avis-titre"></p>
                <blockquote id="avis-commentaire"></blockquote>
            </div>

            <div class="form-grid">
                <label class="form-grid__full">Votre réponse (visible sous l'avis)
                    <textarea name="reponse" rows="5" maxlength="1000"
                              placeholder="Remerciez le client, répondez à ses remarques..."><?= echapper($ancien['reponse']) ?></textarea>
                </label>
            </div>
            <p class="avis-aide">Enregistrer une réponse vide supprime la réponse existante.</p>

            <div class="modal-actions">
                <button class="button button--outline modal-cancel" type="button">Annuler</button>
                <button class="button button--primary" type="submit">Enregistrer la réponse</button>
            </div>
        </form>
    </dialog>

    <script src="../../../public/js/admin-dashboard.js" defer></script>
    <script src="../../../public/js/admin-avis.js" defer></script>
</body>

</html>