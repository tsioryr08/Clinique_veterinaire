<?php $title = t('auth.login_title'); ?>

<div class="card" style="max-width:420px">
    <h1><?= e(t('auth.login_title')) ?></h1>
    <?php if (isset($errors['global'])): ?><p class="err"><?= e($errors['global']) ?></p><?php endif; ?>
    <form method="post" action="<?= e($base_url) ?>login">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <label><?= e(t('auth.email_label')) ?> <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" required></label>
        <label><?= e(t('auth.password_label')) ?> <input type="password" name="password" required></label>
        <p><button type="submit"><?= e(t('auth.submit_login')) ?></button></p>
    </form>
    <p class="muted"><a href="<?= e($base_url) ?>mot-de-passe-oublie"><?= e(t('auth.forgot_password_link')) ?></a></p>
    <p class="muted"><?= e(t('auth.no_account')) ?> <a href="<?= e($base_url) ?>register"><?= e(t('auth.register_link')) ?></a></p>
</div>
