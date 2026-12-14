<?php $title = t('auth.register_title'); ?>

<div class="card" style="max-width:420px">
    <h1><?= e(t('auth.register_title')) ?></h1>
    <form method="post" action="<?= e($base_url) ?>register">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <label><?= e(t('auth.email_label')) ?> <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" required></label>
        <?php if (isset($errors['email'])): ?><span class="err"><?= e($errors['email']) ?></span><?php endif; ?>
        <label><?= e(t('auth.password_hint')) ?> <input type="password" name="password" required></label>
        <?php if (isset($errors['password'])): ?><span class="err"><?= e($errors['password']) ?></span><?php endif; ?>
        <label><?= e(t('auth.password_confirm_label')) ?> <input type="password" name="password_confirm" required></label>
        <?php if (isset($errors['password_confirm'])): ?><span class="err"><?= e($errors['password_confirm']) ?></span><?php endif; ?>
        <p><button type="submit"><?= e(t('auth.submit_register')) ?></button></p>
    </form>
</div>
