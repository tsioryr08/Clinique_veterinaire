<?php $title = 'Tableau de bord'; ?>

<div class="card">
    <h1>Tableau de bord</h1>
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
            <svg class="line-chart" viewBox="0 0 800 260" role="img" aria-label="Graphique du chiffre d'affaires encaissé par jour">
                <line x1="0" y1="220" x2="800" y2="220" class="chart-axis"></line>
                <polyline points="<?= e($chartPolyline) ?>" class="chart-line"></polyline>
                <?php foreach ($chartPoints as $point): ?>
                    <circle cx="<?= (int) $point['x'] ?>" cy="<?= (int) $point['y'] ?>" r="5" class="chart-dot">
                        <title><?= e(date('d/m/Y', strtotime($point['date']))) ?> — <?= e(mga((int) $point['revenue'])) ?></title>
                    </circle>
                <?php endforeach; ?>
            </svg>
            <div class="chart-labels">
                <?php foreach ($chartPoints as $point): ?>
                    <span><?= e(date('d/m', strtotime($point['date']))) ?>: <?= mga((int) $point['revenue']) ?> · <?= (int) $point['booking_count'] ?> RDV</span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
