<?php $title = t('booking.step1_title'); ?>

<div class="card booking-card">
    <p class="step-indicator"><?= e(t('booking.step1_indicator')) ?></p>
    <h1><?= e(t('booking.step1_heading')) ?></h1>
    <p class="muted"><?= e(t('booking.step1_hint')) ?></p>
    <?php if (isset($errors['services'])): ?><p class="flash err"><?= e($errors['services']) ?></p><?php endif; ?>
    <form method="post" action="<?= e($base_url) ?>rdv" data-autosave="rdv-services">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="step" value="1">
        <?php if (empty($services)): ?>
            <p class="empty-state"><?= e(t('booking.no_services')) ?></p>
        <?php else: ?>
            <div class="booking-service-list">
                <?php foreach ($services as $service): ?>
                    <?php $serviceId = (int) $service['id']; ?>
                    <label class="booking-service">
                        <input type="checkbox" name="service_ids[]" value="<?= $serviceId ?>" <?= in_array($serviceId, $selectedServices, true) ? 'checked' : '' ?>>
                        <span>
                            <strong><?= e($service['name']) ?></strong>
                            <?php if (!empty($service['category_name'])): ?><span class="muted"><?= e($service['category_name']) ?></span><?php endif; ?>
                            <span><?= e($service['short_description']) ?></span>
                            <span class="muted"><?= (int) $service['duration_minutes'] ?> min · <?= e(t('common.price_from_lower')) ?> <?= mga((int) $service['price_from']) ?></span>
                            <?php if (!empty($optionsByService[$serviceId])): ?>
                                <span><?= e(t('booking.option_label')) ?>
                                    <select name="option_ids[<?= $serviceId ?>]" aria-label="<?= e(t('booking.option_for')) ?> <?= e($service['name']) ?>">
                                        <option value=""><?= e(t('booking.base_rate')) ?> <?= mga((int) $service['price_from']) ?></option>
                                        <?php foreach ($optionsByService[$serviceId] as $option): ?>
                                            <option value="<?= (int) $option['id'] ?>" <?= (string) ($selectedOptions[$serviceId] ?? '') === (string) $option['id'] ? 'selected' : '' ?>>
                                                <?= e($option['label']) ?> — <?= mga((int) $option['price']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </span>
                            <?php endif; ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p><button class="btn btn-accent" type="submit" <?= empty($services) ? 'disabled' : '' ?>><?= e(t('booking.continue')) ?></button></p>
    </form>
</div>
