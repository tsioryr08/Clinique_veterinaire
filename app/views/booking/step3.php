<?php $title = t('booking.step3_title'); ?>

<div class="card booking-card">
    <p class="step-indicator"><?= e(t('booking.step3_indicator')) ?></p>
    <h1><?= e(t('booking.step3_heading')) ?></h1>
    <p class="muted"><?= e(t('booking.step3_duration_prefix')) ?> <?= (int) $duration ?> <?= e(t('booking.step3_duration_suffix')) ?></p>
    <?php if (isset($errors['starts_at'])): ?><p class="flash err"><?= e($errors['starts_at']) ?></p><?php endif; ?>
    <form method="get" action="<?= e($base_url) ?>rdv" class="date-picker">
        <input type="hidden" name="step" value="3">
        <label for="booking-date"><?= e(t('booking.step3_date_label')) ?></label>
        <input id="booking-date" type="date" name="date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($date) ?>" required>
        <button type="submit"><?= e(t('booking.step3_view_slots')) ?></button>
    </form>
    <?php if (empty($slots)): ?>
        <p class="empty-state"><?= e(t('booking.step3_no_slots')) ?></p>
    <?php else: ?>
        <form method="post" action="<?= e($base_url) ?>rdv">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="step" value="3">
            <label for="starts_at"><?= e(t('booking.step3_slot_label')) ?></label>
            <select id="starts_at" name="starts_at" required>
                <?php foreach ($slots as $slot): ?>
                    <option value="<?= e($slot) ?>"><?= e(substr($slot, 11, 5)) ?></option>
                <?php endforeach; ?>
            </select>
            <p><a href="<?= e($base_url) ?>rdv?step=2"><?= e(t('booking.back')) ?></a> <button class="btn btn-accent" type="submit"><?= e(t('booking.continue')) ?></button></p>
        </form>
    <?php endif; ?>
</div>
