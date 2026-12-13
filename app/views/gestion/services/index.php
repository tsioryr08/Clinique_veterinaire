<?php $title = t('catalog.title'); ?>

<div class="card">
    <h1><?= e(t('catalog.services_title')) ?></h1>
    <p><a class="btn" href="<?= e($base_url) ?>gestion/services/nouveau"><?= e(t('catalog.new_service')) ?></a>
       <a class="btn btn-outline" href="<?= e($base_url) ?>gestion/categories"><?= e(t('catalog.manage_categories')) ?></a></p>
    <div class="table-wrap">
        <table>
            <thead><tr><th><?= e(t('catalog.col_service')) ?></th><th><?= e(t('common.field_category')) ?></th><th><?= e(t('catalog.col_price_from')) ?></th><th><?= e(t('catalog.col_duration')) ?></th><th><?= e(t('catalog.col_state')) ?></th><th><?= e(t('common.actions')) ?></th></tr></thead>
            <tbody>
            <?php if (empty($services)): ?>
                <tr><td colspan="6" class="empty-state"><?= e(t('catalog.no_service')) ?></td></tr>
            <?php else: ?>
                <?php foreach ($services as $service): ?>
                    <tr>
                        <td><?= e($service['name']) ?></td>
                        <td><?= e($service['category_name'] ?? t('catalog.unclassified')) ?></td>
                        <td><?= mga((int) $service['price_from']) ?></td>
                        <td><?= $service['duration_minutes'] === null ? '—' : (int) $service['duration_minutes'] . ' min' ?></td>
                        <td><?= (int) $service['is_active'] === 1 ? e(t('catalog.state_active')) : e(t('catalog.state_removed')) ?></td>
                        <td>
                            <a href="<?= e($base_url) ?>gestion/services/<?= (int) $service['id'] ?>/modifier"><?= e(t('common.edit')) ?></a>
                            <?php if ((int) $service['is_active'] === 1): ?>
                                <form class="inline confirm-submit" data-confirm="<?= e(t('catalog.remove_service_confirm')) ?>" method="post" action="<?= e($base_url) ?>gestion/services/<?= (int) $service['id'] ?>/retirer">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <button class="btn-link" type="submit"><?= e(t('catalog.remove')) ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
