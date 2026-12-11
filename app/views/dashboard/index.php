<?php $title = 'Tableau de bord'; ?>

<div class="card">
    <h1>Tableau de bord</h1>

    <?php if ($lowStockCount > 0 || $lateOrdersCount > 0): ?>
        <div class="dashboard-alerts" role="region" aria-label="Alertes">
            <?php if ($lowStockCount > 0): ?>
                <a class="alert-card alert-warning" href="<?= e($base_url) ?>gestion/pharmacie?filtre=bas">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 2.6 17.1a1.5 1.5 0 0 0 1.3 2.25h16.2a1.5 1.5 0 0 0 1.3-2.25L13.7 3.9a1.5 1.5 0 0 0-2.6 0Z"/></svg>
                    <span><?= (int) $lowStockCount ?> article<?= $lowStockCount > 1 ? 's' : '' ?> de la pharmacie en stock bas</span>
                </a>
            <?php endif; ?>
            <?php if ($lateOrdersCount > 0): ?>
                <a class="alert-card alert-warning" href="<?= e($base_url) ?>commandes?statut=retard">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
                    <span><?= (int) $lateOrdersCount ?> rendez-vous en retard</span>
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <p class="alert-card alert-ok">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 12.5 9 17 20 6"/></svg>
            <span>Aucune alerte : pas de rendez-vous en retard ni d'article en stock bas.</span>
        </p>
    <?php endif; ?>

    <form class="period-filter" method="get" action="<?= e($base_url) ?>tableau-de-bord">
        <div>
            <label for="period-from">Du</label>
            <input id="period-from" type="date" name="du" value="<?= e($from) ?>" required>
            <?php if (isset($errors['du'])): ?><span class="err"><?= e($errors['du']) ?></span><?php endif; ?>
        </div>
        <div>
            <label for="period-to">Au</label>
            <input id="period-to" type="date" name="au" value="<?= e($to) ?>" required>
            <?php if (isset($errors['au'])): ?><span class="err"><?= e($errors['au']) ?></span><?php endif; ?>
        </div>
        <button class="btn btn-accent" type="submit">Afficher</button>
    </form>

    <div class="dashboard-metrics">
        <article class="metric-card">
            <span><a href="<?= e($base_url) ?>commandes?<?= e(http_build_query(['du' => date('Y-m-d'), 'au' => date('Y-m-d'), 'statut' => 'active'])) ?>">Rendez-vous aujourd'hui</a></span>
            <strong><?= (int) $todayCount ?></strong>
        </article>
        <article class="metric-card">
            <span><a href="<?= e($base_url) ?>commandes?<?= e(http_build_query(['du' => $periodFrom, 'au' => $periodTo, 'statut' => 'active', 'paiement' => 'paid'])) ?>">Chiffre d'affaires encaissé sur la période</a></span>
            <strong><?= mga((int) $revenue) ?></strong>
        </article>
        <article class="metric-card">
            <span><a href="<?= e($base_url) ?>commandes?<?= e(http_build_query(['du' => $periodFrom, 'au' => $periodTo, 'statut' => 'draft'])) ?>">Demandes en attente sur la période</a></span>
            <strong><?= (int) $pendingCount ?></strong>
        </article>
    </div>

    <section class="chart-section" aria-labelledby="chart-title">
        <h2 id="chart-title">Évolution du chiffre d'affaires encaissé</h2>
        <?php if (empty($chartPoints)): ?>
            <p class="empty-state">Aucun rendez-vous sur cette période.</p>
        <?php else: ?>
            <svg class="line-chart" viewBox="0 0 960 380" role="img" aria-labelledby="revenue-chart-title revenue-chart-description">
                <title id="revenue-chart-title">Chiffre d'affaires encaissé par jour</title>
                <desc id="revenue-chart-description">La courbe relie les montants encaissés. L'axe horizontal représente les dates et l'axe vertical les montants en MGA.</desc>
                <text x="20" y="<?= (int) round(($chartArea['top'] + $chartArea['bottom']) / 2) ?>" class="chart-axis-title" text-anchor="middle" transform="rotate(-90 20 <?= (int) round(($chartArea['top'] + $chartArea['bottom']) / 2) ?>)">Chiffre d'affaires (MGA)</text>
                <?php foreach ($chartYTicks as $tick): ?>
                    <line x1="<?= (int) $chartArea['left'] ?>" y1="<?= (int) $tick['y'] ?>" x2="<?= (int) $chartArea['right'] ?>" y2="<?= (int) $tick['y'] ?>" class="chart-gridline"></line>
                    <text x="<?= (int) $chartArea['left'] - 12 ?>" y="<?= (int) $tick['y'] + 4 ?>" class="chart-tick-label" text-anchor="end"><?= e(mga((int) $tick['value'])) ?></text>
                <?php endforeach; ?>
                <line x1="<?= (int) $chartArea['left'] ?>" y1="<?= (int) $chartArea['top'] ?>" x2="<?= (int) $chartArea['left'] ?>" y2="<?= (int) $chartArea['bottom'] ?>" class="chart-axis"></line>
                <line x1="<?= (int) $chartArea['left'] ?>" y1="<?= (int) $chartArea['bottom'] ?>" x2="<?= (int) $chartArea['right'] ?>" y2="<?= (int) $chartArea['bottom'] ?>" class="chart-axis"></line>
                <?php foreach ($chartXTicks as $tick): ?>
                    <line x1="<?= (int) $tick['x'] ?>" y1="<?= (int) $chartArea['bottom'] ?>" x2="<?= (int) $tick['x'] ?>" y2="<?= (int) $chartArea['bottom'] + 6 ?>" class="chart-axis"></line>
                    <text x="<?= (int) $tick['x'] ?>" y="<?= (int) $chartArea['bottom'] + 24 ?>" class="chart-tick-label" text-anchor="middle"><?= e($tick['label']) ?></text>
                <?php endforeach; ?>
                <text x="<?= (int) round(($chartArea['left'] + $chartArea['right']) / 2) ?>" y="365" class="chart-axis-title" text-anchor="middle">Date</text>
                <polyline points="<?= e($chartPolyline) ?>" class="chart-line"></polyline>
                <?php foreach ($chartPoints as $point): ?>
                    <circle cx="<?= (int) $point['x'] ?>" cy="<?= (int) $point['y'] ?>" r="5" class="chart-dot">
                        <title><?= e(date('d/m/Y', strtotime($point['date']))) ?> — <?= e(mga((int) $point['revenue'])) ?></title>
                    </circle>
                <?php endforeach; ?>
            </svg>
            <p class="chart-note">Chaque point correspond à une journée avec au moins un rendez-vous. Survolez un point pour voir le montant encaissé.</p>
        <?php endif; ?>
    </section>
</div>
