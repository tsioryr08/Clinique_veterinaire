<?php $title = $customer['first_name'] . ' ' . $customer['last_name']; ?>

<?= breadcrumb([
    ['label' => t('nav.home'), 'url' => $base_url],
    ['label' => t('customers.title'), 'url' => $base_url . 'clients'],
    ['label' => $customer['first_name'] . ' ' . $customer['last_name']],
]) ?>

<div class="card" style="max-width:640px">
    <h1><?= e($customer['first_name']) ?> <?= e($customer['last_name']) ?></h1>
    <p><strong><?= e(t('common.field_phone')) ?> :</strong> <?= e($customer['phone']) ?></p>
    <p><strong><?= e(t('customers.email_label')) ?></strong> <?= e($customer['email'] ?? '—') ?></p>
    <p><strong><?= e(t('customers.address_label')) ?></strong> <?= e($customer['address'] ?? '—') ?></p>
    <p><strong><?= e(t('customers.since_label')) ?></strong> <?= e(substr((string) $customer['created_at'], 0, 10)) ?></p>

    <h2><?= e(t('customers.animals_title')) ?></h2>
    <?php if (empty($animals)): ?>
        <p class="muted"><?= e(t('customers.no_animals')) ?></p>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th><?= e(t('common.field_name')) ?></th><th><?= e(t('common.field_species')) ?></th><th><?= e(t('common.field_breed')) ?></th><th><?= e(t('common.field_birth_date')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($animals as $a): ?>
                <tr>
                    <td><a href="<?= e($base_url) ?>animaux/<?= (int) $a['id'] ?>"><?= e($a['name']) ?></a></td>
                    <td><?= e($a['species']) ?></td>
                    <td><?= e($a['breed'] ?? '—') ?></td>
                    <td><?= e($a['birth_date'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>

    <h2><?= e(t('customers.orders_history_title')) ?></h2>
    <?php if (empty($orders)): ?>
        <p class="muted"><?= e(t('customers.no_orders')) ?></p>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th><?= e(t('customers.col_appointment')) ?></th><th><?= e(t('common.field_date')) ?></th><th><?= e(t('customers.col_services')) ?></th><th><?= e(t('common.field_status')) ?></th><th><?= e(t('customers.col_total')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><a href="<?= e($base_url) ?>commandes/<?= (int) $o['id'] ?>">#<?= (int) $o['id'] ?></a></td>
                    <td><?= e(substr((string) ($o['starts_at'] ?? $o['created_at']), 0, 16)) ?></td>
                    <td><?= e($o['service_names'] ?? '—') ?></td>
                    <td><?= e(['draft' => t('status.draft'), 'validated' => t('status.validated'), 'delivered' => t('status.delivered'), 'cancelled' => t('status.cancelled')][$o['status'] ?? ''] ?? t('status.legacy')) ?></td>
                    <td><?= mga((int) $o['total_amount']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>

    <p><a class="btn" href="<?= e($base_url) ?>clients/<?= (int) $customer['id'] ?>/supprimer"><?= e(t('customers.delete_this')) ?></a></p>
</div>
