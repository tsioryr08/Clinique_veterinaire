<?php $title = t('profile.change_password_title'); ?>

<?= breadcrumb([
    ['label' => t('nav.home'), 'url' => $base_url],
    ['label' => t('profile.title'), 'url' => $base_url . 'profil'],
    ['label' => t('profile.change_password_title')],
]) ?>

<div class="card" style="max-width:520px">
    <h1><?= e(t('profile.change_password_title')) ?></h1>
    <?php if (isset($errors['global'])): ?><p class="err"><?= e($errors['global']) ?></p><?php endif; ?>
    <form method="post" action="<?= e($base_url) ?>profil/mot-de-passe">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

        <label><?= e(t('profile.old_password_label')) ?> <input type="password" name="current_password" autocomplete="current-password"></label>
        <?php if (isset($errors['current_password'])): ?><span class="err"><?= e($errors['current_password']) ?></span><?php endif; ?>

        <label><?= e(t('profile.new_password_label')) ?> <input type="password" name="new_password" autocomplete="new-password"></label>
        <?php if (isset($errors['new_password'])): ?><span class="err"><?= e($errors['new_password']) ?></span><?php endif; ?>

        <label><?= e(t('profile.new_password_confirm_label')) ?> <input type="password" name="new_password_confirm" autocomplete="new-password"></label>
        <?php if (isset($errors['new_password_confirm'])): ?><span class="err"><?= e($errors['new_password_confirm']) ?></span><?php endif; ?>

        <p><button type="submit"><?= e(t('profile.change_password_title')) ?></button></p>
    </form>
</div>
