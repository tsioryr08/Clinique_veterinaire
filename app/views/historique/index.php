<?php
$title = t('history.title');
$typeLabels = \App\Controller\HistoriqueController::TYPES;
?>

<div class="card">
    <h1><?= e(t('history.heading')) ?></h1>

    <form method="get" action="<?= e($base_url) ?>historique">
        <label><?= e(t('history.animal_label')) ?>
            <select name="animal">
                <option value=""><?= e(t('admin.all_f')) ?></option>
                <?php foreach ($animals as $a): ?>
                    <option value="<?= (int) $a['id'] ?>" <?= $animalFilter === (int) $a['id'] ? 'selected' : '' ?>>
                        <?= e($a['name']) ?><?= $manager ? ' (' . e($a['owner_first_name'] . ' ' . $a['owner_last_name']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?= e(t('history.type_label')) ?>
            <select name="type">
                <option value=""><?= e(t('admin.all_f')) ?></option>
                <?php foreach ($typeLabels as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $typeFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?= e(t('common.field_from')) ?> <input type="date" name="du" value="<?= e($from) ?>"></label>
        <label><?= e(t('common.field_to')) ?> <input type="date" name="au" value="<?= e($to) ?>"></label>
        <button type="submit"><?= e(t('common.filter')) ?></button>
        <a href="<?= e($base_url) ?>historique"><?= e(t('common.reset')) ?></a>
    </form>

    <div class="table-wrap">
    <table>
        <thead><tr>
            <th><?= e(t('common.field_date')) ?></th><th><?= e(t('common.field_animal')) ?></th><?php if ($manager): ?><th><?= e(t('common.field_owner')) ?></th><?php endif; ?>
            <th><?= e(t('history.type_label')) ?></th><th><?= e(t('history.col_description')) ?></th>
        </tr></thead>
        <tbody>
        <?php if (empty($events)): ?>
            <tr><td colspan="<?= $manager ? 5 : 4 ?>" class="muted"><?= e(t('history.no_event_found')) ?></td></tr>
        <?php else: ?>
            <?php foreach ($events as $ev): ?>
                <tr>
                    <td><?= e($ev['event_date']) ?></td>
                    <td><a href="<?= e($base_url) ?>animaux/<?= (int) $ev['animal_id'] ?>"><?= e($ev['animal_name']) ?></a></td>
                    <?php if ($manager): ?><td><?= e($ev['owner_first_name'] . ' ' . $ev['owner_last_name']) ?></td><?php endif; ?>
                    <td><?= e($typeLabels[$ev['type']] ?? $ev['type']) ?></td>
                    <td><?= e($ev['description']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>

    <?php
    $pageParams = ['animal' => $animalFilter ?: null, 'type' => $typeFilter ?: null, 'du' => $from ?: null, 'au' => $to ?: null];
    $pageParams = array_filter($pageParams, static fn ($v) => $v !== null && $v !== '');
    $pageUrl = static fn (int $p): string => $base_url . 'historique?' . http_build_query($pageParams + ['page' => $p]);
    ?>
    <p class="muted"><?= e(t('common.pagination_page')) ?> <?= (int) $page ?> <?= e(t('common.pagination_of')) ?> <?= (int) $totalPages ?> — <?= (int) $totalCount ?> <?= $totalCount > 1 ? e(t('history.event_plural')) : e(t('history.event_singular')) ?></p>
    <nav class="pagination" aria-label="<?= e(t('history.pagination_aria')) ?>">
        <?php if ($page > 1): ?>
            <a href="<?= e($pageUrl($page - 1)) ?>"><?= e(t('common.pagination_prev')) ?></a>
        <?php endif; ?>
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <?php if ($p === $page): ?>
                <span class="current" aria-current="page"><?= $p ?></span>
            <?php else: ?>
                <a href="<?= e($pageUrl($p)) ?>"><?= $p ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
            <a href="<?= e($pageUrl($page + 1)) ?>"><?= e(t('common.pagination_next')) ?></a>
        <?php endif; ?>
    </nav>
</div>
