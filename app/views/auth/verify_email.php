<?php $title = 'Vérification de l\'adresse e-mail'; ?>

<div class="card" style="max-width:480px">
    <h1>Vérification de l'adresse e-mail</h1>
    <?php if ($verified): ?>
        <p>Votre adresse e-mail est déjà vérifiée.</p>
    <?php elseif ($sent): ?>
        <p>Un nouveau lien de vérification a été créé.</p>
        <?php if (!empty($token)): ?>
            <p class="flash">
                <strong>Limitation de démonstration :</strong> pas d'envoi d'e-mail réel, voici le lien
                (valable 24 heures) :<br>
                <a href="<?= e($base_url) ?>verifier-email/confirmer?token=<?= e($token) ?>"><?= e($base_url) ?>verifier-email/confirmer?token=<?= e($token) ?></a>
            </p>
        <?php endif; ?>
    <?php else: ?>
        <p>Votre adresse e-mail n'est pas encore vérifiée. Certaines fonctionnalités restent limitées en attendant.</p>
        <form method="post" action="<?= e($base_url) ?>verifier-email/renvoyer">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <button type="submit">Renvoyer le lien de vérification</button>
        </form>
    <?php endif; ?>
    <p><a href="<?= e($base_url) ?>profil">Retour à mon profil</a></p>
</div>
