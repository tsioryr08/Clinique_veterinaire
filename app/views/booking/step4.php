<?php $title = t('booking.step4_title'); ?>

<div class="card booking-card">
    <p class="step-indicator"><?= e(t('booking.step4_indicator')) ?></p>
    <h1><?= e(t('booking.step4_heading')) ?></h1>
    <?php if (isset($errors['confirmation_token'])): ?><p class="flash err"><?= e($errors['confirmation_token']) ?></p><?php endif; ?>
    <dl class="booking-summary">
        <dt><?= e(t('booking.animal_label')) ?></dt><dd><?= e($animal['name']) ?> (<?= e($animal['species']) ?>)</dd>
        <dt><?= e(t('booking.datetime_label')) ?></dt><dd><?= e(date('d/m/Y', strtotime($startsAt))) ?> <?= e(t('common.datetime_separator')) ?> <?= e(date('H:i', strtotime($startsAt))) ?></dd>
        <dt><?= e(t('booking.duration_label')) ?></dt><dd><?= (int) $duration ?> min</dd>
    </dl>
    <div class="table-wrap">
        <table>
            <thead><tr><th><?= e(t('booking.service_col')) ?></th><th><?= e(t('booking.unit_price_col')) ?></th><th><?= e(t('booking.duration_col')) ?></th></tr></thead>
            <tbody>
                <?php foreach ($lines as $line): ?>
                    <tr>
                        <td><?= e($line['service_name']) ?><?= $line['option_label'] !== null ? ' — ' . e($line['option_label']) : '' ?></td>
                        <td><?= mga((int) $line['unit_price']) ?></td>
                        <td><?= (int) $line['duration_minutes'] ?> min</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="2"><?= e(t('booking.total_estimated')) ?></th><th><?= mga((int) $total) ?></th></tr></tfoot>
        </table>
    </div>
    <p class="muted"><?= e(t('booking.step4_hint')) ?></p>
    <form method="post" action="<?= e($base_url) ?>rdv">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="step" value="4">
        <input type="hidden" name="confirmation_token" value="<?= e($token) ?>">
        <p><a href="<?= e($base_url) ?>rdv?step=3"><?= e(t('booking.back')) ?></a> <button class="btn btn-accent" type="submit"><?= e(t('booking.confirm_submit')) ?></button></p>
    </form>
</div>
