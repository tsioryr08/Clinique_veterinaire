<?php $title = 'Réinitialiser le mot de passe'; ?>

<div class="card" style="max-width:480px">
    <h1>Réinitialiser le mot de passe</h1>
    <?php if (!($valid ?? false)): ?>
        <p class="err">Ce lien de réinitialisation est invalide, expiré ou déjà utilisé.</p>
        <p><a href="<?= e($base_url) ?>mot-de-passe-oublie">Demander un nouveau lien</a></p>
    <?php else: ?>
        <form method="post" action="<?= e($base_url) ?>reinitialiser-mot-de-passe">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <label>Nouveau mot de passe <input type="password" name="new_password" required></label>
            <?php if (isset($errors['new_password'])): ?><span class="err"><?= e($errors['new_password']) ?></span><?php endif; ?>
            <label>Confirmation <input type="password" name="new_password_confirm" required></label>
            <?php if (isset($errors['new_password_confirm'])): ?><span class="err"><?= e($errors['new_password_confirm']) ?></span><?php endif; ?>
            <p><button type="submit">Réinitialiser</button></p>
        </form>
    <?php endif; ?>
</div>
