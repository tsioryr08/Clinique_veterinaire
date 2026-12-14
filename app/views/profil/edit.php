<?php
$title = t('profile.title');
$emailErrors = $emailErrors ?? [];
$emailToken = $emailToken ?? null;
?>

<?= breadcrumb([
    ['label' => t('nav.home'), 'url' => $base_url],
    ['label' => t('profile.title')],
]) ?>

<div class="card" style="max-width:520px">
    <h1><?= e(t('profile.login_email_title')) ?></h1>
    <p><?= e(t('profile.current_address')) ?> <strong><?= e($user['email'] ?? '') ?></strong></p>
    <?php if ($emailToken !== null): ?>
        <p class="flash">
            <?= e(t('profile.email_change_pending')) ?> <strong><?= e($newEmail ?? '') ?></strong>.
            <?= e(t('profile.email_change_note')) ?><br>
            <strong><?= e(t('common.demo_limitation_label')) ?></strong> <?= e(t('auth.verify_demo_text')) ?><br>
            <a href="<?= e($base_url) ?>verifier-email/confirmer?token=<?= e($emailToken) ?>"><?= e($base_url) ?>verifier-email/confirmer?token=<?= e($emailToken) ?></a>
        </p>
    <?php else: ?>
        <form method="post" action="<?= e($base_url) ?>profil/email">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <label><?= e(t('profile.new_email_label')) ?> <input type="email" name="new_email" required></label>
            <?php if (isset($emailErrors['new_email'])): ?><span class="err"><?= e($emailErrors['new_email']) ?></span><?php endif; ?>
            <p><button type="submit"><?= e(t('profile.change_email_submit')) ?></button></p>
        </form>
    <?php endif; ?>
    <p class="muted"><a href="<?= e($base_url) ?>verifier-email"><?= e(t('profile.verify_email_link')) ?></a></p>
</div>

<div class="card" style="max-width:520px">
    <h1><?= e(t('profile.contact_details_title')) ?></h1>
    <form method="post" action="<?= e($base_url) ?>profil">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <label><?= e(t('common.field_first_name')) ?> <input name="first_name" value="<?= e($old['first_name'] ?? '') ?>"></label>
        <?php if (isset($errors['first_name'])): ?><span class="err"><?= e($errors['first_name']) ?></span><?php endif; ?>
        <label><?= e(t('common.field_last_name')) ?> <input name="last_name" value="<?= e($old['last_name'] ?? '') ?>"></label>
        <?php if (isset($errors['last_name'])): ?><span class="err"><?= e($errors['last_name']) ?></span><?php endif; ?>
        <label><?= e(t('common.field_phone')) ?> <input name="phone" value="<?= e($old['phone'] ?? '') ?>"></label>
        <?php if (isset($errors['phone'])): ?><span class="err"><?= e($errors['phone']) ?></span><?php endif; ?>
        <label><?= e(t('common.field_address')) ?> <input name="address" value="<?= e($old['address'] ?? '') ?>"></label>
        <?php if (isset($errors['address'])): ?><span class="err"><?= e($errors['address']) ?></span><?php endif; ?>
        <p><button type="submit"><?= e(t('common.save')) ?></button></p>
    </form>
    <p><a href="<?= e($base_url) ?>profil/mot-de-passe"><?= e(t('profile.change_password_link')) ?></a></p>
    <p><a href="<?= e($base_url) ?>profil/preferences"><?= e(t('prefs.link_from_profile')) ?></a></p>
</div>
