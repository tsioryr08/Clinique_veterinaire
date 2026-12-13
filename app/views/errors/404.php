<?php $title = t('errors.404_title'); ?>

<div class="card" style="max-width:520px">
    <h1><?= e(t('errors.404_heading')) ?></h1>
    <p><?= e(t('errors.404_text')) ?></p>
    <?php if (!empty($detail)): ?><p class="muted"><?= e($detail) ?></p><?php endif; ?>
    <p><a class="btn" href="<?= e($base_url) ?>"><?= e(t('errors.back_home')) ?></a></p>
</div>
