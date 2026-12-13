<?php
$title = $isManager ? t('orders.title_manager_page') : t('orders.title_user');
$filterQuery = array_filter([
    'q' => $search,
    'statut' => $status,
    'paiement' => $paymentStatus,
    'du' => $from,
    'au' => $to,
    'categorie' => $category,
], static fn ($value) => $value !== '');
$sortQuery = static function (string $key) use ($filterQuery, $tri, $ordre): string {
    $direction = $tri === $key && $ordre === 'asc' ? 'desc' : 'asc';
    return '?' . http_build_query(array_merge($filterQuery, ['tri' => $key, 'ordre' => $direction]));
};
?>

<div class="card">
    <h1><?= e($isManager ? t('orders.title_manager') : t('orders.title_user')) ?></h1>
    <form class="order-filters" method="get" action="<?= e($base_url) ?>commandes" data-debounce-search>
        <label for="order-search"><?= e(t('orders.search_label')) ?></label>
        <input id="order-search" type="search" name="q" value="<?= e($search) ?>" placeholder="<?= e(t('orders.search_placeholder')) ?>" data-debounce-input>
        <input type="hidden" name="tri" value="<?= e($tri) ?>">
        <input type="hidden" name="ordre" value="<?= e($ordre) ?>">
        <?php if (isset($errors['q'])): ?><span class="err"><?= e($errors['q']) ?></span><?php endif; ?>
        <label for="order-status"><?= e(t('orders.status_label')) ?></label>
        <select id="order-status" name="statut">
            <option value=""><?= e(t('orders.status_all')) ?></option>
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>><?= e(t('orders.status_active')) ?></option>
            <option value="retard" <?= $status === 'retard' ? 'selected' : '' ?>><?= e(t('orders.status_late')) ?></option>
            <?php foreach (['draft' => t('status.draft'), 'validated' => t('status.validated'), 'delivered' => t('status.delivered'), 'cancelled' => t('status.cancelled')] as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['statut'])): ?><span class="err"><?= e($errors['statut']) ?></span><?php endif; ?>
        <label for="order-payment"><?= e(t('orders.payment_label')) ?></label>
        <select id="order-payment" name="paiement">
            <option value=""><?= e(t('orders.payment_all')) ?></option>
            <option value="unpaid" <?= $paymentStatus === 'unpaid' ? 'selected' : '' ?>><?= e(t('status.unpaid')) ?></option>
            <option value="paid" <?= $paymentStatus === 'paid' ? 'selected' : '' ?>><?= e(t('status.paid')) ?></option>
        </select>
        <?php if (isset($errors['paiement'])): ?><span class="err"><?= e($errors['paiement']) ?></span><?php endif; ?>
        <label for="order-category"><?= e(t('orders.category_label')) ?></label>
        <select id="order-category" name="categorie">
            <option value=""><?= e(t('orders.category_all')) ?></option>
            <?php foreach ($categories as $item): ?>
                <option value="<?= e($item['slug']) ?>" <?= $category === $item['slug'] ? 'selected' : '' ?>><?= e($item['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['categorie'])): ?><span class="err"><?= e($errors['categorie']) ?></span><?php endif; ?>
        <label for="order-from"><?= e(t('common.field_from')) ?></label>
        <input id="order-from" type="date" name="du" value="<?= e($from) ?>">
        <?php if (isset($errors['du'])): ?><span class="err"><?= e($errors['du']) ?></span><?php endif; ?>
        <label for="order-to"><?= e(t('common.field_to')) ?></label>
        <input id="order-to" type="date" name="au" value="<?= e($to) ?>">
        <?php if (isset($errors['au'])): ?><span class="err"><?= e($errors['au']) ?></span><?php endif; ?>
        <?php if (isset($errors['tri'])): ?><span class="err"><?= e($errors['tri']) ?></span><?php endif; ?>
        <?php if (isset($errors['ordre'])): ?><span class="err"><?= e($errors['ordre']) ?></span><?php endif; ?>
        <?php if (isset($errors['page'])): ?><span class="err"><?= e($errors['page']) ?></span><?php endif; ?>
        <button class="btn" type="submit"><?= e(t('orders.apply')) ?></button>
    </form>

    <p class="muted"><?= (int) $totalCount ?> <?= e(t('orders.count_suffix')) ?> <?= mga((int) $filteredRevenue) ?></p>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th><a href="<?= e($base_url) ?>commandes<?= e($sortQuery('date')) ?>"><?= e(t('common.field_date')) ?></a></th>
                    <?php if ($isManager): ?><th><a href="<?= e($base_url) ?>commandes<?= e($sortQuery('client')) ?>"><?= e(t('orders.col_client')) ?></a></th><?php endif; ?>
                    <th><a href="<?= e($base_url) ?>commandes<?= e($sortQuery('animal')) ?>"><?= e(t('common.field_animal')) ?></a></th>
                    <th><?= e(t('booking.service_col')) ?></th>
                    <th><a href="<?= e($base_url) ?>commandes<?= e($sortQuery('statut')) ?>"><?= e(t('common.field_status')) ?></a></th>
                    <th><?= e(t('orders.payment_col')) ?></th>
                    <th><a href="<?= e($base_url) ?>commandes<?= e($sortQuery('total')) ?>"><?= e(t('customers.col_total')) ?></a></th>
                    <th><?= e(t('common.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td class="empty-state" colspan="<?= $isManager ? 8 : 7 ?>">
                        <?php if ($search !== '' || $status !== '' || $paymentStatus !== '' || $from !== '' || $to !== '' || $category !== ''): ?>
                            <p><?= e(t('orders.no_match')) ?></p>
                            <p><?= e(t('orders.try_other')) ?></p>
                        <?php else: ?>
                            <p><?= e($isManager ? t('orders.none_manager') : t('orders.none_user')) ?></p>
                            <?php if (!$isManager): ?><p><a class="btn" href="<?= e($base_url) ?>rdv"><?= e(t('orders.book')) ?></a></p><?php endif; ?>
                        <?php endif; ?>
                    </td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?= e(date('d/m/Y H:i', strtotime((string) $order['starts_at']))) ?></td>
                            <?php if ($isManager): ?><td><?= e($order['first_name'] . ' ' . $order['last_name']) ?></td><?php endif; ?>
                            <td><?= e($order['animal_name']) ?></td>
                            <td><?= e($order['service_names'] ?? '—') ?></td>
                            <td><?= e(['draft' => t('status.draft'), 'validated' => t('status.validated'), 'delivered' => t('status.delivered'), 'cancelled' => t('status.cancelled')][$order['status']] ?? $order['status']) ?></td>
                            <td><?= $order['payment_status'] === 'paid' ? e(t('status.paid')) : e(t('status.unpaid')) ?></td>
                            <td><?= mga((int) $order['total_amount']) ?></td>
                            <td><a href="<?= e($base_url) ?>commandes/<?= (int) $order['id'] ?>"><?= e(t('common.detail')) ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?><a href="<?= e($base_url) ?>commandes?<?= e(http_build_query(array_merge($filterQuery, ['tri' => $tri, 'ordre' => $ordre, 'page' => $page - 1]))) ?>"><?= e(t('orders.pagination_prev')) ?></a><?php endif; ?>
            <span><?= e(t('common.pagination_page')) ?> <?= (int) $page ?> <?= e(t('common.pagination_of')) ?> <?= (int) $totalPages ?></span>
            <?php if ($page < $totalPages): ?><a href="<?= e($base_url) ?>commandes?<?= e(http_build_query(array_merge($filterQuery, ['tri' => $tri, 'ordre' => $ordre, 'page' => $page + 1]))) ?>"><?= e(t('orders.pagination_next')) ?></a><?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
