<?php $title = 'Accès refusé'; ?>

<div class="card" style="max-width:520px">
    <h1>403 — Accès refusé</h1>
    <p>Vous n'avez pas les droits nécessaires pour accéder à cette page.</p>
    <?php if (!empty($detail)): ?><p class="muted"><?= e($detail) ?></p><?php endif; ?>
    <p><a class="btn" href="<?= e($base_url) ?>">Retour à l'accueil</a></p>
</div>
