<?php $title = t('auth.forgot_title'); ?>

<div class="card" style="max-width:480px">
    <h1><?= e(t('auth.forgot_title')) ?></h1>
    <?php if (!($sent ?? false)): ?>
        <form method="post" action="<?= e($base_url) ?>mot-de-passe-oublie">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <label><?= e(t('auth.email_label')) ?> <input type="email" name="email" required></label>
            <p><button type="submit"><?= e(t('auth.forgot_send')) ?></button></p>
        </form>
    <?php else: ?>
        <?php $token = $token ?? null; ?>
        <p><?= e(t('auth.forgot_sent_text')) ?></p>
        <p>
            <a class="btn" href="<?= e($base_url) ?>reinitialiser-mot-de-passe?token=<?= e($token ?? '') ?>"><?= e(t('auth.forgot_reset_button')) ?></a>
        </p>
        <p class="muted"><?= e(t('auth.forgot_expiry_note')) ?></p>
        <p><a href="<?= e($base_url) ?>login"><?= e(t('auth.back_to_login')) ?></a></p>
    <?php endif; ?>
</div>
