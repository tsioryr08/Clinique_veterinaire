<?php
$title = t('prefs.title');
?>

<?= breadcrumb([
    ['label' => t('nav.home'), 'url' => $base_url],
    ['label' => t('profile.title'), 'url' => $base_url . 'profil'],
    ['label' => t('prefs.title')],
]) ?>

<div class="card" style="max-width:520px">
    <h1><?= e(t('prefs.title')) ?></h1>
    <form method="post" action="<?= e($base_url) ?>profil/preferences">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

        <label><?= e(t('prefs.language_label')) ?>
            <select name="locale">
                <?php foreach (\App\Utils\Translator::LOCALES as $code => $label): ?>
                    <option value="<?= e($code) ?>" <?= $selectedLocale === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if (isset($errors['locale'])): ?><span class="err"><?= e($errors['locale']) ?></span><?php endif; ?>

        <p>
            <label>
                <input type="checkbox" name="notifications_enabled" value="1" <?= $notificationsChecked ? 'checked' : '' ?>>
                <?= e(t('prefs.notifications_label')) ?>
            </label>
            <br><span class="muted"><?= e(t('prefs.notifications_hint')) ?></span>
        </p>

        <p><button type="submit"><?= e(t('prefs.save')) ?></button></p>
    </form>
    <p><a href="<?= e($base_url) ?>profil"><?= e(t('prefs.back_to_profile')) ?></a></p>
</div>
