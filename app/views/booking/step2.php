<?php $title = t('booking.step2_title'); ?>

<div class="card booking-card">
    <p class="step-indicator"><?= e(t('booking.step2_indicator')) ?></p>
    <h1><?= e(t('booking.step2_heading')) ?></h1>
    <?php if (isset($errors['animal_id'])): ?><p class="flash err"><?= e($errors['animal_id']) ?></p><?php endif; ?>
    <?php if (!$hasCustomer): ?>
        <p><?= e(t('booking.step2_no_customer')) ?></p>
        <p><a class="btn btn-accent" href="<?= e($base_url) ?>profil"><?= e(t('booking.step2_complete_profile')) ?></a></p>
    <?php elseif (empty($animals)): ?>
        <p><?= e(t('booking.step2_no_animals')) ?></p>
        <p><a class="btn btn-accent" href="<?= e($base_url) ?>animaux/nouveau"><?= e(t('booking.step2_add_animal')) ?></a></p>
    <?php else: ?>
        <form method="post" action="<?= e($base_url) ?>rdv">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="step" value="2">
            <div class="choice-list">
                <?php foreach ($animals as $animal): ?>
                    <label class="choice-card">
                        <input type="radio" name="animal_id" value="<?= (int) $animal['id'] ?>" <?= (string) $selectedAnimal === (string) $animal['id'] ? 'checked' : '' ?> required>
                        <span><strong><?= e($animal['name']) ?></strong> — <?= e($animal['species']) ?><?= !empty($animal['breed']) ? ', ' . e($animal['breed']) : '' ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p><a href="<?= e($base_url) ?>rdv?step=1"><?= e(t('booking.back')) ?></a> <button class="btn btn-accent" type="submit"><?= e(t('booking.continue')) ?></button></p>
        </form>
    <?php endif; ?>
</div>
