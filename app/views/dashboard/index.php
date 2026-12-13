<?php $title = t('dashboard.title'); ?>

<div class="card">
    <h1><?= e(t('dashboard.title')) ?></h1>

    <?php if ($lowStockCount > 0 || $lateOrdersCount > 0): ?>
        <div class="dashboard-alerts" role="region" aria-label="<?= e(t('dashboard.alerts_aria')) ?>">
            <?php if ($lowStockCount > 0): ?>
                <a class="alert-card alert-warning" href="<?= e($base_url) ?>gestion/pharmacie?filtre=bas">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 2.6 17.1a1.5 1.5 0 0 0 1.3 2.25h16.2a1.5 1.5 0 0 0 1.3-2.25L13.7 3.9a1.5 1.5 0 0 0-2.6 0Z"/></svg>
                    <span><?= (int) $lowStockCount ?> <?= $lowStockCount > 1 ? e(t('dashboard.low_stock_suffix_plural')) : e(t('dashboard.low_stock_suffix_singular')) ?></span>
                </a>
            <?php endif; ?>
            <?php if ($lateOrdersCount > 0): ?>
                <a class="alert-card alert-warning" href="<?= e($base_url) ?>commandes?statut=retard">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>
                    <span><?= (int) $lateOrdersCount ?> <?= e(t('dashboard.late_orders')) ?></span>
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <p class="alert-card alert-ok">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 12.5 9 17 20 6"/></svg>
            <span><?= e(t('dashboard.no_alert')) ?></span>
        </p>
    <?php endif; ?>

    <form class="period-filter" method="get" action="<?= e($base_url) ?>tableau-de-bord">
        <div>
            <label for="period-from"><?= e(t('common.field_from')) ?></label>
            <input id="period-from" type="date" name="du" value="<?= e($from) ?>" required>
            <?php if (isset($errors['du'])): ?><span class="err"><?= e($errors['du']) ?></span><?php endif; ?>
        </div>
        <div>
            <label for="period-to"><?= e(t('common.field_to')) ?></label>
            <input id="period-to" type="date" name="au" value="<?= e($to) ?>" required>
            <?php if (isset($errors['au'])): ?><span class="err"><?= e($errors['au']) ?></span><?php endif; ?>
        </div>
        <button class="btn btn-accent" type="submit"><?= e(t('dashboard.display')) ?></button>
    </form>

    <div class="dashboard-metrics">
        <article class="metric-card">
            <span><a href="<?= e($base_url) ?>commandes?<?= e(http_build_query(['du' => date('Y-m-d'), 'au' => date('Y-m-d'), 'statut' => 'active'])) ?>"><?= e(t('dashboard.today_appointments')) ?></a></span>
            <strong><?= (int) $todayCount ?></strong>
        </article>
        <article class="metric-card">
            <span><a href="<?= e($base_url) ?>commandes?<?= e(http_build_query(['du' => $periodFrom, 'au' => $periodTo, 'statut' => 'active', 'paiement' => 'paid'])) ?>"><?= e(t('dashboard.revenue_period')) ?></a></span>
            <strong><?= mga((int) $revenue) ?></strong>
        </article>
        <article class="metric-card">
            <span><a href="<?= e($base_url) ?>commandes?<?= e(http_build_query(['du' => $periodFrom, 'au' => $periodTo, 'statut' => 'draft'])) ?>"><?= e(t('dashboard.pending_period')) ?></a></span>
            <strong><?= (int) $pendingCount ?></strong>
        </article>
    </div>

    <section class="chart-section" aria-labelledby="chart-title">
        <h2 id="chart-title"><?= e(t('dashboard.chart_title')) ?></h2>
        <?php if (empty($chartPoints)): ?>
            <p class="empty-state"><?= e(t('dashboard.no_orders_period')) ?></p>
        <?php else: ?>
            <svg class="line-chart" viewBox="0 0 960 380" role="img" aria-labelledby="revenue-chart-title revenue-chart-description">
                <title id="revenue-chart-title"><?= e(t('dashboard.chart_revenue_title')) ?></title>
                <desc id="revenue-chart-description"><?= e(t('dashboard.chart_desc')) ?></desc>
                <text x="20" y="<?= (int) round(($chartArea['top'] + $chartArea['bottom']) / 2) ?>" class="chart-axis-title" text-anchor="middle" transform="rotate(-90 20 <?= (int) round(($chartArea['top'] + $chartArea['bottom']) / 2) ?>)"><?= e(t('dashboard.chart_revenue_axis')) ?></text>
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
                <text x="<?= (int) round(($chartArea['left'] + $chartArea['right']) / 2) ?>" y="365" class="chart-axis-title" text-anchor="middle"><?= e(t('dashboard.chart_date_axis')) ?></text>
                <polyline points="<?= e($chartPolyline) ?>" class="chart-line"></polyline>
                <?php foreach ($chartPoints as $point): ?>
                    <circle cx="<?= (int) $point['x'] ?>" cy="<?= (int) $point['y'] ?>" r="5" class="chart-dot">
                        <title><?= e(date('d/m/Y', strtotime($point['date']))) ?> — <?= e(mga((int) $point['revenue'])) ?></title>
                    </circle>
                <?php endforeach; ?>
            </svg>
            <p class="chart-note"><?= e(t('dashboard.chart_note')) ?></p>
        <?php endif; ?>
    </section>
</div>
