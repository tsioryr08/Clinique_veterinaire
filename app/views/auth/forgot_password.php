<?php $title = 'Mot de passe oublié'; ?>

<div class="card" style="max-width:480px">
    <h1>Mot de passe oublié</h1>
    <?php if (!($sent ?? false)): ?>
        <form method="post" action="<?= e($base_url) ?>mot-de-passe-oublie">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <label>E-mail <input type="email" name="email" required></label>
            <p><button type="submit">Envoyer le lien de réinitialisation</button></p>
        </form>
    <?php else: ?>
        <p>Si un compte existe avec cette adresse, un lien de réinitialisation a été généré.</p>
        <?php if (!empty($token)): ?>
            <p class="flash">
                <strong>Limitation de démonstration :</strong> ce projet n'envoie pas de véritable e-mail.
                Voici le lien (à usage unique, valable 30 minutes) :<br>
                <a href="<?= e($base_url) ?>reinitialiser-mot-de-passe?token=<?= e($token) ?>"><?= e($base_url) ?>reinitialiser-mot-de-passe?token=<?= e($token) ?></a>
            </p>
        <?php endif; ?>
        <p><a href="<?= e($base_url) ?>login">Retour à la connexion</a></p>
    <?php endif; ?>
</div>
