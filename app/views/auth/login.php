<?php $title = 'Connexion'; ?>

<div class="card" style="max-width:420px">
    <h1>Connexion</h1>
    <?php if (isset($errors['global'])): ?><p class="err"><?= e($errors['global']) ?></p><?php endif; ?>
    <form method="post" action="<?= e($base_url) ?>login">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <?php if (!empty($redirect)): ?><input type="hidden" name="redirect" value="<?= e($redirect) ?>"><?php endif; ?>
        <label>E-mail <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" required></label>
        <label>Mot de passe <input type="password" name="password" required></label>
        <p><button type="submit">Se connecter</button></p>
    </form>
    <p class="muted"><a href="<?= e($base_url) ?>mot-de-passe-oublie">Mot de passe oublié ?</a></p>
    <p class="muted">Pas de compte ? <a href="<?= e($base_url) ?>register">S'inscrire</a></p>
</div>
