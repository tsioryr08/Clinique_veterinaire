<?php $title = 'Changer mon mot de passe'; ?>

<?= breadcrumb([
    ['label' => 'Accueil', 'url' => $base_url],
    ['label' => 'Mon profil', 'url' => $base_url . 'profil'],
    ['label' => 'Changer mon mot de passe'],
]) ?>

<div class="card" style="max-width:520px">
    <h1>Changer mon mot de passe</h1>
    <?php if (isset($errors['global'])): ?><p class="err"><?= e($errors['global']) ?></p><?php endif; ?>
    <form method="post" action="<?= e($base_url) ?>profil/mot-de-passe">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

        <label>Ancien mot de passe <input type="password" name="current_password" autocomplete="current-password"></label>
        <?php if (isset($errors['current_password'])): ?><span class="err"><?= e($errors['current_password']) ?></span><?php endif; ?>

        <label>Nouveau mot de passe (8 caractères minimum) <input type="password" name="new_password" autocomplete="new-password"></label>
        <?php if (isset($errors['new_password'])): ?><span class="err"><?= e($errors['new_password']) ?></span><?php endif; ?>

        <label>Confirmation du nouveau mot de passe <input type="password" name="new_password_confirm" autocomplete="new-password"></label>
        <?php if (isset($errors['new_password_confirm'])): ?><span class="err"><?= e($errors['new_password_confirm']) ?></span><?php endif; ?>

        <p><button type="submit">Changer mon mot de passe</button></p>
    </form>
</div>
