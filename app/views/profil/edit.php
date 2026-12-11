<?php
$title = 'Mon profil';
$emailErrors = $emailErrors ?? [];
$emailToken = $emailToken ?? null;
?>

<?= breadcrumb([
    ['label' => 'Accueil', 'url' => $base_url],
    ['label' => 'Mon profil'],
]) ?>

<div class="card" style="max-width:520px">
    <h1>Adresse e-mail de connexion</h1>
    <p>Adresse actuelle : <strong><?= e($user['email'] ?? '') ?></strong></p>
    <?php if ($emailToken !== null): ?>
        <p class="flash">
            Un lien de confirmation a été créé pour <strong><?= e($newEmail ?? '') ?></strong>.
            Votre adresse actuelle reste active tant qu'il n'est pas confirmé.<br>
            <strong>Limitation de démonstration :</strong> pas d'envoi d'e-mail réel, voici le lien
            (valable 24 heures) :<br>
            <a href="<?= e($base_url) ?>verifier-email/confirmer?token=<?= e($emailToken) ?>"><?= e($base_url) ?>verifier-email/confirmer?token=<?= e($emailToken) ?></a>
        </p>
    <?php else: ?>
        <form method="post" action="<?= e($base_url) ?>profil/email">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <label>Nouvelle adresse <input type="email" name="new_email" required></label>
            <?php if (isset($emailErrors['new_email'])): ?><span class="err"><?= e($emailErrors['new_email']) ?></span><?php endif; ?>
            <p><button type="submit">Changer d'adresse</button></p>
        </form>
    <?php endif; ?>
    <p class="muted"><a href="<?= e($base_url) ?>verifier-email">Vérifier mon adresse e-mail</a></p>
</div>

<div class="card" style="max-width:520px">
    <h1>Mes coordonnées</h1>
    <form method="post" action="<?= e($base_url) ?>profil">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <label>Prénom <input name="first_name" value="<?= e($old['first_name'] ?? '') ?>"></label>
        <?php if (isset($errors['first_name'])): ?><span class="err"><?= e($errors['first_name']) ?></span><?php endif; ?>
        <label>Nom <input name="last_name" value="<?= e($old['last_name'] ?? '') ?>"></label>
        <?php if (isset($errors['last_name'])): ?><span class="err"><?= e($errors['last_name']) ?></span><?php endif; ?>
        <label>Téléphone <input name="phone" value="<?= e($old['phone'] ?? '') ?>"></label>
        <?php if (isset($errors['phone'])): ?><span class="err"><?= e($errors['phone']) ?></span><?php endif; ?>
        <label>Adresse <input name="address" value="<?= e($old['address'] ?? '') ?>"></label>
        <?php if (isset($errors['address'])): ?><span class="err"><?= e($errors['address']) ?></span><?php endif; ?>
        <p><button type="submit">Enregistrer</button></p>
    </form>
    <p><a href="<?= e($base_url) ?>profil/mot-de-passe">Changer mon mot de passe</a></p>
    <p><a href="<?= e($base_url) ?>profil/preferences"><?= e(t('prefs.link_from_profile')) ?></a></p>
</div>
