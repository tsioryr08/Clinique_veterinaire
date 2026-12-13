<?php
$title = t('orders.title_detail') . (int) $order['id'];
$statusLabels = ['draft' => t('status.draft'), 'validated' => t('status.validated'), 'delivered' => t('status.delivered'), 'cancelled' => t('status.cancelled')];
?>

<?= breadcrumb([
    ['label' => t('nav.home'), 'url' => $base_url],
    ['label' => $isManager ? t('nav.orders') : t('orders.title_user'), 'url' => $base_url . 'commandes'],
    ['label' => '#' . (int) $order['id']],
]) ?>

<div class="card">
    <h1><?= e(t('orders.title_detail')) ?><?= (int) $order['id'] ?></h1>
    <dl class="booking-summary">
        <dt><?= e(t('orders.col_client_detail')) ?></dt><dd><?= e($order['first_name'] . ' ' . $order['last_name']) ?></dd>
        <dt><?= e(t('orders.animal_species_col')) ?></dt><dd><?= e($order['animal_name']) ?> (<?= e($order['species']) ?>)</dd>
        <dt><?= e(t('booking.datetime_label')) ?></dt><dd><?= e(date('d/m/Y', strtotime((string) $order['starts_at']))) ?> <?= e(t('common.datetime_separator')) ?> <?= e(date('H:i', strtotime((string) $order['starts_at']))) ?></dd>
        <dt><?= e(t('common.field_status')) ?></dt><dd><?= e($statusLabels[$order['status']] ?? $order['status']) ?></dd>
        <dt><?= e(t('orders.payment_col')) ?></dt><dd><?= $order['payment_status'] === 'paid' ? e(t('status.paid')) : e(t('status.unpaid_onsite')) ?></dd>
        <dt><?= e(t('orders.created_at_col')) ?></dt><dd><?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></dd>
    </dl>

    <h2><?= e(t('orders.bookings_title')) ?></h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th><?= e(t('booking.service_col')) ?></th><th><?= e(t('booking.unit_price_col')) ?></th><th><?= e(t('booking.duration_col')) ?></th><th><?= e(t('orders.col_quantity')) ?></th><th><?= e(t('orders.col_total')) ?></th></tr></thead>
            <tbody>
                <?php foreach ($lines as $line): ?>
                    <tr>
                        <td><?= e($line['service_name']) ?><?= $line['option_label'] !== null ? ' — ' . e($line['option_label']) : '' ?></td>
                        <td><?= mga((int) $line['unit_price']) ?></td>
                        <td><?= (int) $line['duration_minutes'] ?> min</td>
                        <td><?= (int) $line['quantity'] ?></td>
                        <td><?= mga((int) $line['unit_price'] * (int) $line['quantity']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="4"><?= e(t('orders.col_total')) ?></th><th><?= mga((int) $order['total_amount']) ?></th></tr></tfoot>
        </table>
    </div>

    <?php if ($isManager): ?>
        <section class="manager-actions" aria-label="<?= e(t('orders.manager_actions_aria')) ?>">
            <h2><?= e(t('orders.manager_actions_title')) ?></h2>
            <?php
            $nextStatuses = ['draft' => ['validated' => 'orders.action_confirm', 'cancelled' => 'orders.action_cancel'], 'validated' => ['delivered' => 'orders.action_complete', 'cancelled' => 'orders.action_cancel'], 'delivered' => [], 'cancelled' => []];
            ?>
            <?php foreach ($nextStatuses[$order['status']] ?? [] as $status => $labelKey): ?>
                <?php $label = t($labelKey); ?>
                <form class="inline confirm-submit" data-confirm="<?= $status === 'cancelled' ? e(t('orders.confirm_cancel_this')) : e($label . ' ' . t('orders.confirm_action_this')) ?>" method="post" action="<?= e($base_url) ?>gestion/commandes/<?= (int) $order['id'] ?>/statut">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="status" value="<?= e($status) ?>">
                    <button class="btn <?= $status === 'cancelled' ? 'btn-danger' : '' ?>" type="submit"><?= e($label) ?></button>
                </form>
            <?php endforeach; ?>
            <?php if ($order['payment_status'] !== 'paid' && $order['status'] !== 'cancelled'): ?>
                <form class="inline" method="post" action="<?= e($base_url) ?>gestion/commandes/<?= (int) $order['id'] ?>/paiement">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="payment_status" value="paid">
                    <button class="btn btn-outline" type="submit"><?= e(t('orders.mark_paid')) ?></button>
                </form>
            <?php endif; ?>
            <form class="confirm-submit" data-confirm="<?= e(t('orders.archive_confirm')) ?>" method="post" action="<?= e($base_url) ?>gestion/commandes/<?= (int) $order['id'] ?>/supprimer">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <button class="btn btn-danger" type="submit"><?= e(t('orders.archive')) ?></button>
            </form>
        </section>
    <?php endif; ?>

    <h2><?= e(t('orders.status_history_title')) ?></h2>
    <?php if (empty($statusHistory)): ?>
        <div class="empty-state"><p><?= e(t('orders.no_status_history')) ?></p></div>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th><?= e(t('common.field_date')) ?></th><th><?= e(t('orders.col_old_status')) ?></th><th><?= e(t('orders.col_new_status')) ?></th><th><?= e(t('orders.col_changed_by')) ?></th></tr></thead>
            <tbody>
                <?php foreach ($statusHistory as $h): ?>
                    <tr>
                        <td><?= e(date('d/m/Y H:i', strtotime((string) $h['changed_at']))) ?></td>
                        <td><?= e($statusLabels[$h['old_status']] ?? $h['old_status']) ?></td>
                        <td><?= e($statusLabels[$h['new_status']] ?? $h['new_status']) ?></td>
                        <td><?= e($h['changed_by_email'] ?? t('common.unknown')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>
