<?php $title = t('customers.delete_title'); ?>

<?= breadcrumb([
    ['label' => t('nav.home'), 'url' => $base_url],
    ['label' => t('customers.title'), 'url' => $base_url . 'clients'],
    ['label' => $customer['first_name'] . ' ' . $customer['last_name'], 'url' => $base_url . 'clients/' . (int) $customer['id']],
    ['label' => t('common.delete')],
]) ?>

<div class="card" style="max-width:520px">
    <h1><?= e(t('customers.delete_heading')) ?></h1>
    <p><?= e(t('customers.delete_confirm_prefix')) ?> <strong><?= e($customer['first_name']) ?> <?= e($customer['last_name']) ?></strong> ?</p>
    <?php if ($blocked): ?>
        <p class="flash err"><?= e(t('customers.delete_blocked')) ?></p>
        <p><a href="<?= e($base_url) ?>clients"><?= e(t('common.back')) ?></a></p>
    <?php else: ?>
        <form method="post" action="<?= e($base_url) ?>clients/<?= (int) $customer['id'] ?>/supprimer">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <button class="btn-danger" type="submit"><?= e(t('common.confirm_yes_delete')) ?></button>
            <a href="<?= e($base_url) ?>clients"><?= e(t('common.cancel')) ?></a>
        </form>
    <?php endif; ?>
</div>
