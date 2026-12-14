<?php $title = $animal['name'] . ' — ' . t('animals.card_title'); ?>

<?= breadcrumb([
    ['label' => t('nav.home'), 'url' => $base_url],
    ['label' => t('animals.title_manager'), 'url' => $base_url . 'animaux'],
    ['label' => $animal['name']],
]) ?>

<div class="card" style="max-width:520px">
    <h1><?= e($animal['name']) ?></h1>
    <p><strong><?= e(t('common.field_species')) ?> :</strong> <?= e($animal['species']) ?></p>
    <p><strong><?= e(t('animals.breed_label')) ?></strong> <?= e($animal['breed'] ?? '—') ?></p>
    <p><strong><?= e(t('animals.birth_date_label')) ?></strong> <?= e($animal['birth_date'] ?? '—') ?></p>
    <?php if ($user && ($user['role'] === 'manager' || $user['role'] === 'admin')): ?>
        <p><strong><?= e(t('animals.owner_label')) ?></strong> <?= e($animal['owner_first_name'] . ' ' . $animal['owner_last_name']) ?></p>
    <?php endif; ?>

    <h2><?= e(t('animals.photos_title')) ?></h2>
    <?php if (empty($photos)): ?>
        <p class="muted"><?= e(t('animals.no_photo_yet')) ?></p>
    <?php else: ?>
        <div class="photo-gallery">
            <?php foreach ($photos as $p): ?>
                <figure>
                    <img src="<?= e($base_url) ?>animaux/photos/<?= (int) $p['id'] ?>" alt="<?= e(t('animals.photo_of_prefix')) ?> <?= e($animal['name']) ?> (<?= e($p['original_name']) ?>)" loading="lazy">
                    <figcaption>
                        <form class="inline confirm-submit" data-confirm="<?= e(t('animals.delete_photo_confirm')) ?>" method="post" action="<?= e($base_url) ?>animaux/photos/<?= (int) $p['id'] ?>/supprimer">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button type="submit" class="btn-link"><?= e(t('animals.delete_photo')) ?></button>
                        </form>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p>
        <a class="btn" href="<?= e($base_url) ?>animaux/<?= (int) $animal['id'] ?>/modifier"><?= e(t('common.edit')) ?></a>
        <a class="btn btn-danger" href="<?= e($base_url) ?>animaux/<?= (int) $animal['id'] ?>/supprimer"><?= e(t('common.delete')) ?></a>
    </p>
</div>
