<?php $title = t('customers.new_title'); ?>

<?= breadcrumb([
    ['label' => t('nav.home'), 'url' => $base_url],
    ['label' => t('customers.title'), 'url' => $base_url . 'clients'],
    ['label' => t('customers.new_title')],
]) ?>

<div class="card" style="max-width:520px">
    <h1><?= e(t('customers.new_title')) ?></h1>
    <form method="post" action="<?= e($base_url) ?>clients" data-autosave="client">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <label><?= e(t('common.field_first_name')) ?> <input name="first_name" value="<?= e($old['first_name'] ?? '') ?>"></label>
        <?php if (isset($errors['first_name'])): ?><span class="err"><?= e($errors['first_name']) ?></span><?php endif; ?>
        <label><?= e(t('common.field_last_name')) ?> <input name="last_name" value="<?= e($old['last_name'] ?? '') ?>"></label>
        <?php if (isset($errors['last_name'])): ?><span class="err"><?= e($errors['last_name']) ?></span><?php endif; ?>
        <label><?= e(t('common.field_phone')) ?> <input name="phone" value="<?= e($old['phone'] ?? '') ?>"></label>
        <?php if (isset($errors['phone'])): ?><span class="err"><?= e($errors['phone']) ?></span><?php endif; ?>
        <label><?= e(t('common.field_address')) ?> <input name="address" value="<?= e($old['address'] ?? '') ?>"></label>
        <?php if (isset($errors['address'])): ?><span class="err"><?= e($errors['address']) ?></span><?php endif; ?>
        <p><button type="submit"><?= e(t('common.create')) ?></button> <a href="<?= e($base_url) ?>clients"><?= e(t('common.cancel')) ?></a></p>
    </form>
</div>
