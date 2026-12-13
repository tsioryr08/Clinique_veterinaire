<?php $title = $title ?? t('catalog.service_label'); $editing = isset($service['id']); ?>

<?= breadcrumb([
    ['label' => t('nav.home'), 'url' => $base_url],
    ['label' => t('nav.catalog'), 'url' => $base_url . 'gestion/services'],
    ['label' => $title],
]) ?>

<div class="card form-card">
    <h1><?= e($title) ?></h1>
    <form method="post" action="<?= e($base_url) ?>gestion/services<?= $editing ? '/' . (int) $service['id'] . '/modifier' : '' ?>" data-autosave="service">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <label for="slug"><?= e(t('catalog.slug_label')) ?></label>
        <input id="slug" name="slug" value="<?= e($service['slug'] ?? '') ?>" required maxlength="120">
        <?php if (isset($errors['slug'])): ?><span class="err"><?= e($errors['slug']) ?></span><?php endif; ?>

        <label for="name"><?= e(t('common.field_name')) ?></label>
        <input id="name" name="name" value="<?= e($service['name'] ?? '') ?>" required maxlength="120">
        <?php if (isset($errors['name'])): ?><span class="err"><?= e($errors['name']) ?></span><?php endif; ?>

        <label for="category_id"><?= e(t('common.field_category')) ?></label>
        <select id="category_id" name="category_id" required>
            <option value=""><?= e(t('catalog.category_select')) ?></option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>" <?= (string) ($service['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
                    <?= e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['category_id'])): ?><span class="err"><?= e($errors['category_id']) ?></span><?php endif; ?>

        <label for="short_description"><?= e(t('catalog.summary_label')) ?></label>
        <textarea id="short_description" name="short_description" required maxlength="300"><?= e($service['short_description'] ?? '') ?></textarea>
        <?php if (isset($errors['short_description'])): ?><span class="err"><?= e($errors['short_description']) ?></span><?php endif; ?>

        <label for="description"><?= e(t('catalog.description_label')) ?></label>
        <textarea id="description" name="description" required maxlength="5000"><?= e($service['description'] ?? '') ?></textarea>
        <?php if (isset($errors['description'])): ?><span class="err"><?= e($errors['description']) ?></span><?php endif; ?>

        <label for="price_from"><?= e(t('catalog.price_from_label')) ?></label>
        <input id="price_from" type="number" name="price_from" min="0" step="1" value="<?= e($service['price_from'] ?? '') ?>" required>
        <?php if (isset($errors['price_from'])): ?><span class="err"><?= e($errors['price_from']) ?></span><?php endif; ?>

        <label for="duration_minutes"><?= e(t('catalog.duration_label')) ?></label>
        <input id="duration_minutes" type="number" name="duration_minutes" min="1" max="1440" step="1" value="<?= e($service['duration_minutes'] ?? '') ?>">
        <?php if (isset($errors['duration_minutes'])): ?><span class="err"><?= e($errors['duration_minutes']) ?></span><?php endif; ?>

        <label for="image"><?= e(t('catalog.image_label')) ?></label>
        <input id="image" name="image" value="<?= e($service['image'] ?? '') ?>" maxlength="255">
        <?php if (isset($errors['image'])): ?><span class="err"><?= e($errors['image']) ?></span><?php endif; ?>

        <label for="sort_order"><?= e(t('catalog.sort_order_label')) ?></label>
        <input id="sort_order" type="number" name="sort_order" step="1" value="<?= e($service['sort_order'] ?? '0') ?>">
        <?php if (isset($errors['sort_order'])): ?><span class="err"><?= e($errors['sort_order']) ?></span><?php endif; ?>

        <?php if ($editing): ?>
            <label class="checkbox-label"><input type="checkbox" name="is_active" value="1" <?= (int) ($service['is_active'] ?? 0) === 1 ? 'checked' : '' ?>> <?= e(t('catalog.visible_label')) ?></label>
        <?php else: ?>
            <input type="hidden" name="is_active" value="1">
        <?php endif; ?>
        <p><button class="btn btn-accent" type="submit"><?= e(t('common.save')) ?></button> <a href="<?= e($base_url) ?>gestion/services"><?= e(t('common.cancel')) ?></a></p>
    </form>
</div>
