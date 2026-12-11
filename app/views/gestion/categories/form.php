<?php $title = $title ?? 'Catégorie'; $editing = isset($category['id']); ?>

<?= breadcrumb([
    ['label' => 'Accueil', 'url' => $base_url],
    ['label' => 'Catégories', 'url' => $base_url . 'gestion/categories'],
    ['label' => $title],
]) ?>

<div class="card form-card">
    <h1><?= e($title) ?></h1>
    <form method="post" action="<?= e($base_url) ?>gestion/categories<?= $editing ? '/' . (int) $category['id'] . '/modifier' : '' ?>">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <label for="slug">Identifiant URL</label>
        <input id="slug" name="slug" value="<?= e($category['slug'] ?? '') ?>" required maxlength="120">
        <?php if (isset($errors['slug'])): ?><span class="err"><?= e($errors['slug']) ?></span><?php endif; ?>
        <label for="name">Nom</label>
        <input id="name" name="name" value="<?= e($category['name'] ?? '') ?>" required maxlength="120">
        <?php if (isset($errors['name'])): ?><span class="err"><?= e($errors['name']) ?></span><?php endif; ?>
        <label for="sort_order">Ordre d’affichage</label>
        <input id="sort_order" type="number" name="sort_order" step="1" value="<?= e($category['sort_order'] ?? '0') ?>">
        <?php if (isset($errors['sort_order'])): ?><span class="err"><?= e($errors['sort_order']) ?></span><?php endif; ?>
        <?php if ($editing): ?>
            <label class="checkbox-label"><input type="checkbox" name="is_active" value="1" <?= (int) ($category['is_active'] ?? 0) === 1 ? 'checked' : '' ?>> Active dans le catalogue</label>
        <?php else: ?>
            <input type="hidden" name="is_active" value="1">
        <?php endif; ?>
        <p><button class="btn btn-accent" type="submit">Enregistrer</button> <a href="<?= e($base_url) ?>gestion/categories">Annuler</a></p>
    </form>
</div>
