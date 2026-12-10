<?php $title = 'Page introuvable'; ?>

<div class="card" style="max-width:520px">
    <h1>404 — Page introuvable</h1>
    <p>La page que vous recherchez n'existe pas ou a été déplacée.</p>
    <?php if (!empty($detail)): ?><p class="muted"><?= e($detail) ?></p><?php endif; ?>
    <p><a class="btn" href="<?= e($base_url) ?>">Retour à l'accueil</a></p>
</div>
