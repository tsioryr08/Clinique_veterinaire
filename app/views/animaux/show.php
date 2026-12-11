<?php $title = $animal['name'] . ' — Fiche animal'; ?>

<?= breadcrumb([
    ['label' => 'Accueil', 'url' => $base_url],
    ['label' => 'Animaux', 'url' => $base_url . 'animaux'],
    ['label' => $animal['name']],
]) ?>

<div class="card" style="max-width:520px">
    <h1><?= e($animal['name']) ?></h1>
    <p><strong>Espèce :</strong> <?= e($animal['species']) ?></p>
    <p><strong>Race :</strong> <?= e($animal['breed'] ?? '—') ?></p>
    <p><strong>Date de naissance :</strong> <?= e($animal['birth_date'] ?? '—') ?></p>
    <?php if ($user && ($user['role'] === 'manager' || $user['role'] === 'admin')): ?>
        <p><strong>Propriétaire :</strong> <?= e($animal['owner_first_name'] . ' ' . $animal['owner_last_name']) ?></p>
    <?php endif; ?>

    <h2>Photos</h2>
    <?php if (empty($photos)): ?>
        <p class="muted">Aucune photo pour le moment.</p>
    <?php else: ?>
        <div class="photo-gallery">
            <?php foreach ($photos as $p): ?>
                <figure>
                    <img src="<?= e($base_url) ?>animaux/photos/<?= (int) $p['id'] ?>" alt="Photo de <?= e($animal['name']) ?> (<?= e($p['original_name']) ?>)" loading="lazy">
                    <figcaption>
                        <form class="inline confirm-submit" data-confirm="Supprimer cette photo ?" method="post" action="<?= e($base_url) ?>animaux/photos/<?= (int) $p['id'] ?>/supprimer">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button type="submit" class="btn-link">Supprimer cette photo</button>
                        </form>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p>
        <a class="btn" href="<?= e($base_url) ?>animaux/<?= (int) $animal['id'] ?>/modifier">Modifier</a>
        <a class="btn btn-danger" href="<?= e($base_url) ?>animaux/<?= (int) $animal['id'] ?>/supprimer">Supprimer</a>
    </p>
</div>
