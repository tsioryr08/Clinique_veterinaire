<?php $title = t('pharmacy.title'); ?>

<div class="card">
    <h1><?= e(t('pharmacy.title')) ?></h1>
    <p class="muted">
        <?= e(t('pharmacy.intro')) ?>
        <?= e(t('pharmacy.threshold_label')) ?> <?= (int) $threshold ?> <?= e(t('pharmacy.threshold_unit')) ?>
    </p>

    <p>
        <a class="btn btn-outline" href="<?= e($base_url) ?>gestion/pharmacie"><?= e(t('pharmacy.all_articles')) ?></a>
        <a class="btn btn-outline" href="<?= e($base_url) ?>gestion/pharmacie?filtre=bas"><?= e(t('pharmacy.low_only')) ?></a>
    </p>

    <?php if (empty($articles)): ?>
        <div class="empty-state">
            <p><?= e($onlyLow ? t('pharmacy.none_low') : t('pharmacy.none')) ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th><?= e(t('pharmacy.col_article')) ?></th><th><?= e(t('common.field_category')) ?></th><th><?= e(t('pharmacy.col_stock')) ?></th><th><?= e(t('catalog.col_state')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($articles as $article): ?>
                <?php $low = (int) $article['stock_quantity'] <= $threshold; ?>
                <tr>
                    <td><?= e($article['label']) ?></td>
                    <td><?= e($article['service_name']) ?></td>
                    <td><?= (int) $article['stock_quantity'] ?></td>
                    <td>
                        <?php if ($low): ?>
                            <span class="stock-flag stock-flag-low">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 2.6 17.1a1.5 1.5 0 0 0 1.3 2.25h16.2a1.5 1.5 0 0 0 1.3-2.25L13.7 3.9a1.5 1.5 0 0 0-2.6 0Z"/></svg>
                                <?= e(t('pharmacy.stock_low')) ?>
                            </span>
                        <?php else: ?>
                            <span class="stock-flag"><?= e(t('pharmacy.stock_ok')) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>
