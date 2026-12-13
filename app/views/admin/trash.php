<?php $title = t('admin.trash_title'); ?>

<div class="card">
    <h1><?= e(t('admin.trash_title')) ?></h1>
    <p class="muted">
        <?= e(t('admin.trash_intro')) ?>
    </p>

    <h2><?= e(t('admin.trash_customers')) ?></h2>
    <?php if (empty($customers)): ?>
        <div class="empty-state"><p><?= e(t('admin.trash_no_customers')) ?></p></div>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th><?= e(t('common.field_name')) ?></th><th><?= e(t('common.field_phone')) ?></th><th><?= e(t('admin.col_deleted_at')) ?></th><th><?= e(t('common.actions')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td><?= e($c['last_name'] . ' ' . $c['first_name']) ?></td>
                    <td><?= e($c['phone']) ?></td>
                    <td><?= e(substr((string) $c['deleted_at'], 0, 10)) ?></td>
                    <td>
                        <form class="inline" method="post" action="<?= e($base_url) ?>admin/corbeille/clients/<?= (int) $c['id'] ?>/restaurer">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button class="btn-link" type="submit"><?= e(t('common.restore')) ?></button>
                        </form>
                        ·
                        <form class="inline confirm-submit" data-confirm="<?= e(t('admin.delete_forever_confirm_customer')) ?>" method="post" action="<?= e($base_url) ?>admin/corbeille/clients/<?= (int) $c['id'] ?>/definitif">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button class="btn-link" type="submit" style="color:var(--color-err-text)"><?= e(t('common.delete_forever')) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>

    <h2><?= e(t('admin.trash_animals')) ?></h2>
    <?php if (empty($animals)): ?>
        <div class="empty-state"><p><?= e(t('admin.trash_no_animals')) ?></p></div>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th><?= e(t('common.field_name')) ?></th><th><?= e(t('common.field_species')) ?></th><th><?= e(t('common.field_owner')) ?></th><th><?= e(t('admin.col_deleted_at')) ?></th><th><?= e(t('common.actions')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($animals as $a): ?>
                <tr>
                    <td><?= e($a['name']) ?></td>
                    <td><?= e($a['species']) ?></td>
                    <td><?= e($a['owner_first_name'] . ' ' . $a['owner_last_name']) ?></td>
                    <td><?= e(substr((string) $a['deleted_at'], 0, 10)) ?></td>
                    <td>
                        <form class="inline" method="post" action="<?= e($base_url) ?>admin/corbeille/animaux/<?= (int) $a['id'] ?>/restaurer">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button class="btn-link" type="submit"><?= e(t('common.restore')) ?></button>
                        </form>
                        ·
                        <form class="inline confirm-submit" data-confirm="<?= e(t('admin.delete_forever_confirm_animal')) ?>" method="post" action="<?= e($base_url) ?>admin/corbeille/animaux/<?= (int) $a['id'] ?>/definitif">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button class="btn-link" type="submit" style="color:var(--color-err-text)"><?= e(t('common.delete_forever')) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>

    <h2><?= e(t('admin.trash_orders')) ?></h2>
    <?php if (empty($orders)): ?>
        <div class="empty-state"><p><?= e(t('admin.trash_no_orders')) ?></p></div>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th><?= e(t('common.field_client')) ?></th><th><?= e(t('common.field_animal')) ?></th><th><?= e(t('customers.col_appointment')) ?></th><th><?= e(t('admin.col_deleted_at')) ?></th><th><?= e(t('common.actions')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><?= e($o['first_name'] . ' ' . $o['last_name']) ?></td>
                    <td><?= e($o['animal_name'] ?? '—') ?></td>
                    <td><?= $o['starts_at'] !== null ? e(date('d/m/Y H:i', strtotime((string) $o['starts_at']))) : '—' ?></td>
                    <td><?= e(substr((string) $o['deleted_at'], 0, 10)) ?></td>
                    <td>
                        <form class="inline" method="post" action="<?= e($base_url) ?>admin/corbeille/commandes/<?= (int) $o['id'] ?>/restaurer">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button class="btn-link" type="submit"><?= e(t('common.restore')) ?></button>
                        </form>
                        ·
                        <form class="inline confirm-submit" data-confirm="<?= e(t('admin.delete_forever_confirm_order')) ?>" method="post" action="<?= e($base_url) ?>admin/corbeille/commandes/<?= (int) $o['id'] ?>/definitif">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button class="btn-link" type="submit" style="color:var(--color-err-text)"><?= e(t('common.delete_forever')) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>
