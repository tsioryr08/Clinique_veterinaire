<?php
$title = 'Prendre rendez-vous';
$returnPath = $service !== null
    ? $base_url . 'rdv?service=' . rawurlencode((string) $service['slug'])
    : $base_url . 'rdv';
?>

<div class="card" style="max-width:520px">
    <h1>Prendre rendez-vous</h1>
    <?php if ($service !== null): ?>
        <p class="muted">Rendez-vous pour : <strong><?= e($service['name']) ?></strong></p>
    <?php endif; ?>

    <?php if ($user): ?>
        <p>Vous êtes connecté. Vérifiez vos coordonnées, puis choisissez les services et le créneau souhaités.</p>
        <p><a class="btn btn-accent" href="<?= e($returnPath) ?>">Continuer ma réservation</a>
           <a href="<?= e($base_url) ?>profil">Vérifier mes coordonnées</a></p>
    <?php else: ?>
        <p>Pour réserver, connectez-vous ou créez votre compte. Cela nous permet de suivre vos animaux et vos rendez-vous.</p>
        <p>
            <a class="btn" href="<?= e($base_url) ?>login?redirect=<?= urlencode($returnPath) ?>">Se connecter</a>
            &nbsp;
            <a class="btn" href="<?= e($base_url) ?>register">Créer un compte</a>
        </p>
    <?php endif; ?>
</div>
