<?php
$title = $service['name'] . ' — ' . $clinic_name;

$duration = null;
if (!empty($service['duration_minutes'])) {
    $minutes = (int) $service['duration_minutes'];
    $duration = $minutes >= 60
        ? rtrim(rtrim(number_format($minutes / 60, 1, ',', ''), '0'), ',') . ' h'
        : $minutes . ' min';
}
?>

<div class="service-detail">
    <p class="muted"><a href="<?= e($base_url) ?>#services"><?= t('service_detail.back_link') ?></a></p>

    <?php if (!empty($service['image'])): ?>
        <img class="thumb" src="<?= e($base_url) ?>img/<?= e($service['image']) ?>" alt="<?= e($service['name']) ?>, photo illustrant ce service">
    <?php else: ?>
        <div class="img-placeholder thumb" role="img" aria-label="<?= e($service['name']) ?> <?= e(t('service_detail.photo_missing')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M3 17l5-5 4 4 3-3 6 6"/></svg>
        </div>
    <?php endif; ?>

    <h1><?= e($service['name']) ?></h1>

    <?php if (!empty($service['category_name'])): ?><p class="muted"><?= e($service['category_name']) ?></p><?php endif; ?>

    <div class="service-meta">
        <span><strong><?= e(t('service_detail.price_from')) ?> <?= mga((int) $service['price_from']) ?></strong></span>
        <?php if ($duration !== null): ?><span><?= e(t('service_detail.duration_label')) ?> <?= e($duration) ?></span><?php endif; ?>
    </div>

    <p><?= nl2br(e($service['description'])) ?></p>

    <?php if (!empty($options)): ?>
        <h2><?= e(t('service_detail.pricing_title')) ?></h2>
        <div class="table-wrap">
        <table class="options-table">
            <tbody>
                <?php foreach ($options as $opt): ?>
                    <tr>
                        <td><?= e($opt['label']) ?></td>
                        <td><?= mga((int) $opt['price']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>

    <?php if (!$user || $user['role'] !== 'admin'): ?>
        <div class="cta-block">
            <h2><?= e(t('service_detail.book_title')) ?></h2>
            <p class="muted"><?= e(t('service_detail.book_hint')) ?></p>
            <a class="btn btn-accent" href="<?= e($base_url) ?>rdv?service=<?= rawurlencode($service['slug']) ?>"><?= e(t('booking.rdv_title')) ?></a>
        </div>
    <?php endif; ?>
</div>
