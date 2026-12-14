<?php
$title = $manager ? t('animals.title_manager') : t('animals.title_user');
$sortColumns = ['nom' => t('animals.col_name'), 'espece' => t('animals.col_species'), 'date' => t('animals.col_birth_date')];
?>

<div class="card">
    <h1><?= e($manager ? t('animals.title_manager') : t('animals.title_user')) ?></h1>
    <form method="get" action="<?= e($base_url) ?>animaux">
        <input name="q" value="<?= e($search) ?>" placeholder="<?= e(t('animals.search_placeholder')) ?>" style="width:60%">
        <button type="submit"><?= e(t('common.filter')) ?></button>
        <a class="btn" href="<?= e($base_url) ?>animaux/nouveau"><?= e(t('animals.new')) ?></a>
    </form>
    <div class="table-wrap">
    <table>
        <thead><tr>
        <th><?= e(t('animals.col_photo')) ?></th>
        <?php foreach ($sortColumns as $key => $label): ?>
            <?php $nextOrder = ($tri === $key && $ordre === 'asc') ? 'desc' : 'asc'; ?>
            <th><a href="<?= e($base_url . 'animaux?' . http_build_query(['q' => $search, 'tri' => $key, 'ordre' => $nextOrder])) ?>"><?= e($label) ?><?php if ($tri === $key): ?> <?= $ordre === 'asc' ? '▲' : '▼' ?><?php endif; ?></a></th>
        <?php endforeach; ?>
        <th><?= e(t('common.field_breed')) ?></th>
        <?php if ($manager): ?><th><?= e(t('common.field_owner')) ?></th><?php endif; ?>
        <th></th></tr></thead>
        <tbody>
        <?php if (empty($animals)): ?>
            <tr><td colspan="<?= $manager ? 7 : 6 ?>" class="empty-state">
                <?php if ($search !== ''): ?>
                    <p><?= e(t('animals.no_match')) ?> <?= e($search) ?> ».</p>
                    <p><?= e(t('animals.try_other')) ?></p>
                <?php else: ?>
                    <p><?= e($manager ? t('animals.none_manager') : t('animals.none_user')) ?></p>
                    <p><a class="btn" href="<?= e($base_url) ?>animaux/nouveau"><?= e(t('animals.add')) ?></a></p>
                <?php endif; ?>
            </td></tr>
        <?php else: ?>
            <?php foreach ($animals as $a): ?>
            <tr>
                <td>
                    <?php if (!empty($a['first_photo_id'])): ?>
                        <img class="thumb-cell" src="<?= e($base_url) ?>animaux/photos/<?= (int) $a['first_photo_id'] ?>" alt="<?= e(t('animals.photo_of_prefix')) ?> <?= e($a['name']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="thumb-placeholder" role="img" aria-label="<?= e(t('animals.no_photo_alt')) ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M3 17l5-5 4 4 3-3 6 6"/></svg>
                        </div>
                    <?php endif; ?>
                </td>
                <td><?= e($a['name']) ?></td>
                <td><?= e($a['species']) ?></td>
                <td><?= e($a['birth_date'] ?? '—') ?></td>
                <td><?= e($a['breed'] ?? '—') ?></td>
                <?php if ($manager): ?><td><?= e($a['owner_first_name'] . ' ' . $a['owner_last_name']) ?></td><?php endif; ?>
                <td><a href="<?= e($base_url) ?>animaux/<?= (int) $a['id'] ?>"><?= e(t('common.view')) ?></a></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>

    <?php
    $pageParams = ['q' => $search, 'tri' => $tri, 'ordre' => $ordre];
    $pageUrl = static fn (int $p): string => $base_url . 'animaux?' . http_build_query($pageParams + ['page' => $p]);
    ?>
    <p class="muted"><?= e(t('common.pagination_page')) ?> <?= (int) $page ?> <?= e(t('common.pagination_of')) ?> <?= (int) $totalPages ?> — <?= (int) $totalCount ?> <?= $totalCount > 1 ? e(t('animals.page_count_plural')) : e(t('animals.page_count_singular')) ?></p>
    <nav class="pagination" aria-label="<?= e(t('animals.pagination_aria')) ?>">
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
