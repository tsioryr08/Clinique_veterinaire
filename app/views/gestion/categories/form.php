<?php $title = $title ?? t('catalog.col_category'); $editing = isset($category['id']); ?>

<?= breadcrumb([
    ['label' => t('nav.home'), 'url' => $base_url],
    ['label' => t('catalog.categories_title'), 'url' => $base_url . 'gestion/categories'],
    ['label' => $title],
]) ?>

<div class="card form-card">
    <h1><?= e($title) ?></h1>
    <form method="post" action="<?= e($base_url) ?>gestion/categories<?= $editing ? '/' . (int) $category['id'] . '/modifier' : '' ?>">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <label for="slug"><?= e(t('catalog.slug_label')) ?></label>
        <input id="slug" name="slug" value="<?= e($category['slug'] ?? '') ?>" required maxlength="120">
        <?php if (isset($errors['slug'])): ?><span class="err"><?= e($errors['slug']) ?></span><?php endif; ?>
        <label for="name"><?= e(t('common.field_name')) ?></label>
        <input id="name" name="name" value="<?= e($category['name'] ?? '') ?>" required maxlength="120">
        <?php if (isset($errors['name'])): ?><span class="err"><?= e($errors['name']) ?></span><?php endif; ?>
        <label for="sort_order"><?= e(t('catalog.sort_order_label')) ?></label>
        <input id="sort_order" type="number" name="sort_order" step="1" value="<?= e($category['sort_order'] ?? '0') ?>">
        <?php if (isset($errors['sort_order'])): ?><span class="err"><?= e($errors['sort_order']) ?></span><?php endif; ?>
        <?php if ($editing): ?>
            <label class="checkbox-label"><input type="checkbox" name="is_active" value="1" <?= (int) ($category['is_active'] ?? 0) === 1 ? 'checked' : '' ?>> <?= e(t('catalog.active_in_catalog')) ?></label>
        <?php else: ?>
            <input type="hidden" name="is_active" value="1">
        <?php endif; ?>
        <p><button class="btn btn-accent" type="submit"><?= e(t('common.save')) ?></button> <a href="<?= e($base_url) ?>gestion/categories"><?= e(t('common.cancel')) ?></a></p>
    </form>
</div>
