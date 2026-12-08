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
    <p class="muted"><a href="<?= e($base_url) ?>#services">&larr; Tous les services</a></p>

    <img class="thumb" src="<?= e($base_url) ?>img/<?= e($service['image'] ?? 'services/placeholder.jpg') ?>" alt="<?= e($service['name']) ?>">

    <h1><?= e($service['name']) ?></h1>

    <div class="service-meta">
        <span><strong>À partir de <?= mga((int) $service['price_from']) ?></strong></span>
        <?php if ($duration !== null): ?><span>Durée indicative : <?= e($duration) ?></span><?php endif; ?>
    </div>

    <p><?= nl2br(e($service['description'])) ?></p>

    <?php if (!empty($options)): ?>
        <h2>Tarifs détaillés</h2>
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
    <?php endif; ?>

    <div class="cta-block">
        <h2>Prendre rendez-vous pour ce service</h2>
        <p class="muted">Réservation en ligne : connexion ou création de compte nécessaire.</p>
        <a class="btn btn-accent" href="<?= e($base_url) ?>rdv?service=<?= rawurlencode($service['slug']) ?>">Prendre rendez-vous</a>
    </div>
</div>
