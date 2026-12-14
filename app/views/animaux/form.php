<?php
$isEdit = $animal !== null;
$title = $isEdit ? t('animals.edit_prefix') . ' ' . $animal['name'] : t('animals.new_title');
$action = $isEdit ? e($base_url) . 'animaux/' . (int) $animal['id'] . '/modifier' : e($base_url) . 'animaux';
$manager = $user && ($user['role'] === 'manager' || $user['role'] === 'admin');
?>

<?= breadcrumb([
    ['label' => t('nav.home'), 'url' => $base_url],
    ['label' => t('animals.title_manager'), 'url' => $base_url . 'animaux'],
    ['label' => $isEdit ? $animal['name'] : t('animals.new_title'), 'url' => $isEdit ? $base_url . 'animaux/' . (int) $animal['id'] : null],
    ...($isEdit ? [['label' => t('common.edit')]] : []),
]) ?>

<div class="card" style="max-width:520px">
    <h1><?= e($title) ?></h1>

    <?php if ($isEdit): ?>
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
                                <button type="submit" class="btn-link"><?= e(t('common.delete')) ?></button>
                            </form>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <form method="post" action="<?= $action ?>" enctype="multipart/form-data" data-autosave="animal">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

        <?php if ($manager): ?>
            <label><?= e(t('common.field_client')) ?>
                <select name="customer_id">
                    <option value=""><?= e(t('common.choose')) ?></option>
                    <?php foreach ($customers as $c): ?>
                        <?php $selected = ((int) ($old['customer_id'] ?? 0)) === (int) $c['id']; ?>
                        <option value="<?= (int) $c['id'] ?>" <?= $selected ? 'selected' : '' ?>><?= e($c['last_name'] . ' ' . $c['first_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if (isset($errors['customer_id'])): ?><span class="err"><?= e($errors['customer_id']) ?></span><?php endif; ?>
        <?php endif; ?>

        <label><?= e(t('common.field_name')) ?> <input name="name" maxlength="80" value="<?= e($old['name'] ?? '') ?>"></label>
        <?php if (isset($errors['name'])): ?><span class="err"><?= e($errors['name']) ?></span><?php endif; ?>

        <label><?= e(t('common.field_species')) ?>
            <select name="species">
                <option value=""><?= e(t('common.choose')) ?></option>
                <?php foreach (\App\Controller\AnimalController::SPECIES as $sp): ?>
                    <option value="<?= e($sp) ?>" <?= ($old['species'] ?? '') === $sp ? 'selected' : '' ?>><?= e($sp) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if (isset($errors['species'])): ?><span class="err"><?= e($errors['species']) ?></span><?php endif; ?>

        <label><?= e(t('common.field_breed_optional')) ?> <input name="breed" maxlength="80" value="<?= e($old['breed'] ?? '') ?>"></label>
        <?php if (isset($errors['breed'])): ?><span class="err"><?= e($errors['breed']) ?></span><?php endif; ?>

        <label><?= e(t('common.field_birth_date_optional')) ?> <input type="date" name="birth_date" max="<?= e(date('Y-m-d')) ?>" value="<?= e($old['birth_date'] ?? '') ?>"></label>
        <?php if (isset($errors['birth_date'])): ?><span class="err"><?= e($errors['birth_date']) ?></span><?php endif; ?>

        <label><?= e(t('animals.photos_field_label')) ?>
            <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp">
        </label>

        <p><button type="submit"><?= $isEdit ? e(t('common.save')) : e(t('common.add')) ?></button></p>
    </form>
</div>
