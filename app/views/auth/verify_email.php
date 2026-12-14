<?php $title = t('auth.verify_title'); ?>

<div class="card" style="max-width:480px">
    <h1><?= e(t('auth.verify_title')) ?></h1>
    <?php if ($verified): ?>
        <p><?= e(t('auth.verify_already')) ?></p>
    <?php elseif ($sent): ?>
        <p><?= e(t('auth.verify_sent')) ?></p>
        <?php if (!empty($token)): ?>
            <p class="flash">
                <strong><?= e(t('common.demo_limitation_label')) ?></strong> <?= e(t('auth.verify_demo_text')) ?><br>
                <a href="<?= e($base_url) ?>verifier-email/confirmer?token=<?= e($token) ?>"><?= e($base_url) ?>verifier-email/confirmer?token=<?= e($token) ?></a>
            </p>
        <?php endif; ?>
    <?php else: ?>
        <p><?= e(t('auth.verify_pending')) ?></p>
        <form method="post" action="<?= e($base_url) ?>verifier-email/renvoyer">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <button type="submit"><?= e(t('auth.resend_verification')) ?></button>
        </form>
    <?php endif; ?>
    <p><a href="<?= e($base_url) ?>profil"><?= e(t('auth.back_to_profile')) ?></a></p>
</div>
