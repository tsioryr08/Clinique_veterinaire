<?php
$isEdit = $animal !== null;
$title = $isEdit ? 'Modifier ' . $animal['name'] : 'Nouvel animal';
$action = $isEdit ? e($base_url) . 'animaux/' . (int) $animal['id'] . '/modifier' : e($base_url) . 'animaux';
$manager = $user && ($user['role'] === 'manager' || $user['role'] === 'admin');
?>

<?= breadcrumb([
    ['label' => 'Accueil', 'url' => $base_url],
    ['label' => 'Animaux', 'url' => $base_url . 'animaux'],
    ['label' => $isEdit ? $animal['name'] : 'Nouvel animal', 'url' => $isEdit ? $base_url . 'animaux/' . (int) $animal['id'] : null],
    ...($isEdit ? [['label' => 'Modifier']] : []),
]) ?>

<div class="card" style="max-width:520px">
    <h1><?= e($title) ?></h1>

    <?php if ($isEdit): ?>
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
                                <button type="submit" class="btn-link">Supprimer</button>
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
            <label>Client
                <select name="customer_id">
                    <option value="">— Choisir —</option>
                    <?php foreach ($customers as $c): ?>
                        <?php $selected = ((int) ($old['customer_id'] ?? 0)) === (int) $c['id']; ?>
                        <option value="<?= (int) $c['id'] ?>" <?= $selected ? 'selected' : '' ?>><?= e($c['last_name'] . ' ' . $c['first_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if (isset($errors['customer_id'])): ?><span class="err"><?= e($errors['customer_id']) ?></span><?php endif; ?>
        <?php endif; ?>

        <label>Nom <input name="name" maxlength="80" value="<?= e($old['name'] ?? '') ?>"></label>
        <?php if (isset($errors['name'])): ?><span class="err"><?= e($errors['name']) ?></span><?php endif; ?>

        <label>Espèce
            <select name="species">
                <option value="">— Choisir —</option>
                <?php foreach (\App\Controller\AnimalController::SPECIES as $sp): ?>
                    <option value="<?= e($sp) ?>" <?= ($old['species'] ?? '') === $sp ? 'selected' : '' ?>><?= e($sp) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if (isset($errors['species'])): ?><span class="err"><?= e($errors['species']) ?></span><?php endif; ?>

        <label>Race (optionnel) <input name="breed" maxlength="80" value="<?= e($old['breed'] ?? '') ?>"></label>
        <?php if (isset($errors['breed'])): ?><span class="err"><?= e($errors['breed']) ?></span><?php endif; ?>

        <label>Date de naissance (optionnel, AAAA-MM-JJ) <input name="birth_date" placeholder="AAAA-MM-JJ" value="<?= e($old['birth_date'] ?? '') ?>"></label>
        <?php if (isset($errors['birth_date'])): ?><span class="err"><?= e($errors['birth_date']) ?></span><?php endif; ?>

        <label>Photo(s) de l'animal (optionnel, JPEG/PNG/WebP, 5 Mo max par photo, 3 photos max)
            <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp">
        </label>

        <p><button type="submit"><?= $isEdit ? 'Enregistrer' : 'Ajouter' ?></button></p>
    </form>
</div>
