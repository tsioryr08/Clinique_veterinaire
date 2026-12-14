<?php $title = t('auth.reset_title'); ?>

<div class="card" style="max-width:480px">
    <h1><?= e(t('auth.reset_title')) ?></h1>
    <?php if (!($valid ?? false)): ?>
        <p class="err"><?= e(t('auth.reset_invalid')) ?></p>
        <p><a href="<?= e($base_url) ?>mot-de-passe-oublie"><?= e(t('auth.reset_request_new')) ?></a></p>
    <?php else: ?>
        <form method="post" action="<?= e($base_url) ?>reinitialiser-mot-de-passe">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <label><?= e(t('auth.new_password_label')) ?> <input type="password" name="new_password" required></label>
            <?php if (isset($errors['new_password'])): ?><span class="err"><?= e($errors['new_password']) ?></span><?php endif; ?>
            <label><?= e(t('auth.password_confirm_label')) ?> <input type="password" name="new_password_confirm" required></label>
            <?php if (isset($errors['new_password_confirm'])): ?><span class="err"><?= e($errors['new_password_confirm']) ?></span><?php endif; ?>
            <p><button type="submit"><?= e(t('auth.submit_reset')) ?></button></p>
        </form>
    <?php endif; ?>
</div>
