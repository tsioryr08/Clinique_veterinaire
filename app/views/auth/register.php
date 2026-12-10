<?php $title = 'Inscription'; ?>

<div class="card" style="max-width:420px">
    <h1>Inscription</h1>
    <form method="post" action="<?= e($base_url) ?>register">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <label>E-mail <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" required></label>
        <?php if (isset($errors['email'])): ?><span class="err"><?= e($errors['email']) ?></span><?php endif; ?>
        <label>Mot de passe (8 caractères min.) <input type="password" name="password" required></label>
        <?php if (isset($errors['password'])): ?><span class="err"><?= e($errors['password']) ?></span><?php endif; ?>
        <label>Confirmation <input type="password" name="password_confirm" required></label>
        <?php if (isset($errors['password_confirm'])): ?><span class="err"><?= e($errors['password_confirm']) ?></span><?php endif; ?>
        <p><button type="submit">Créer mon compte</button></p>
    </form>
</div>
