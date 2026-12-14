<?php
$title = t('booking.rdv_title');
$returnPath = $service !== null
    ? $base_url . 'rdv?service=' . rawurlencode((string) $service['slug'])
    : $base_url . 'rdv';
?>

<div class="card" style="max-width:520px">
    <h1><?= e(t('booking.rdv_title')) ?></h1>
    <?php if ($service !== null): ?>
        <p class="muted"><?= e(t('booking.rdv_for')) ?> <strong><?= e($service['name']) ?></strong></p>
    <?php endif; ?>

    <?php if ($user): ?>
        <p><?= e(t('booking.logged_in_hint')) ?></p>
        <p><a class="btn btn-accent" href="<?= e($returnPath) ?>"><?= e(t('booking.continue_my_booking')) ?></a>
           <a href="<?= e($base_url) ?>profil"><?= e(t('booking.check_my_details')) ?></a></p>
    <?php else: ?>
        <p><?= e(t('booking.guest_hint')) ?></p>
        <p>
            <a class="btn" href="<?= e($base_url) ?>login"><?= e(t('auth.submit_login')) ?></a>
            &nbsp;
            <a class="btn" href="<?= e($base_url) ?>register"><?= e(t('booking.create_account')) ?></a>
        </p>
    <?php endif; ?>
</div>
