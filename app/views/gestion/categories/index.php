<?php $title = t('catalog.categories_title'); ?>

<div class="card">
    <p class="muted"><a href="<?= e($base_url) ?>gestion/services"><?= t('catalog.back_to_catalog') ?></a></p>
    <h1><?= e(t('catalog.categories_title')) ?></h1>
    <p><a class="btn" href="<?= e($base_url) ?>gestion/categories/nouveau"><?= e(t('catalog.new_category')) ?></a></p>
    <div class="table-wrap">
        <table>
            <thead><tr><th><?= e(t('catalog.col_category')) ?></th><th><?= e(t('catalog.col_linked_services')) ?></th><th><?= e(t('catalog.col_state')) ?></th><th><?= e(t('common.actions')) ?></th></tr></thead>
            <tbody>
            <?php if (empty($categories)): ?>
                <tr><td colspan="4" class="empty-state"><?= e(t('catalog.no_category')) ?></td></tr>
            <?php else: ?>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?= e($category['name']) ?></td>
                        <td><?= (int) $category['service_count'] ?></td>
                        <td><?= (int) $category['is_active'] === 1 ? e(t('catalog.state_active_f')) : e(t('catalog.state_inactive_f')) ?></td>
                        <td>
                            <a href="<?= e($base_url) ?>gestion/categories/<?= (int) $category['id'] ?>/modifier"><?= e(t('common.edit')) ?></a>
                            <?php if ((int) $category['is_active'] === 1): ?>
                                <form class="inline confirm-submit" data-confirm="<?= e(t('catalog.remove_category_confirm')) ?>" method="post" action="<?= e($base_url) ?>gestion/categories/<?= (int) $category['id'] ?>/retirer">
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
