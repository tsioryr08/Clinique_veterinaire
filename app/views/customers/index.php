<?php
$title = t('customers.title');
$sortColumns = ['nom' => t('common.field_last_name'), 'prenom' => t('customers.col_firstname'), 'tel' => t('customers.col_phone'), 'animaux' => t('customers.col_animals'), 'date' => t('customers.col_created')];
?>

<div class="card">
    <h1><?= e(t('customers.title')) ?></h1>
    <form method="get" action="<?= e($base_url) ?>clients">
        <input name="q" value="<?= e($search) ?>" placeholder="<?= e(t('customers.search_placeholder')) ?>" style="width:60%">
        <button type="submit"><?= e(t('common.filter')) ?></button>
        <a class="btn" href="<?= e($base_url) ?>clients/nouveau"><?= e(t('customers.new')) ?></a>
    </form>
    <div class="table-wrap">
    <table>
        <thead><tr>
        <?php foreach ($sortColumns as $key => $label): ?>
            <?php $nextOrder = ($tri === $key && $ordre === 'asc') ? 'desc' : 'asc'; ?>
            <th><a href="<?= e($base_url) ?>clients?q=<?= urlencode($search) ?>&tri=<?= e($key) ?>&ordre=<?= e($nextOrder) ?>"><?= e($label) ?><?php if ($tri === $key): ?> <?= $ordre === 'asc' ? '▲' : '▼' ?><?php endif; ?></a></th>
        <?php endforeach; ?>
        <th></th></tr></thead>
        <tbody>
        <?php if (empty($customers)): ?>
            <tr><td colspan="6" class="empty-state">
                <?php if ($search !== ''): ?>
                    <p><?= e(t('customers.no_match')) ?> <?= e($search) ?> ».</p>
                    <p><?= e(t('customers.try_other')) ?></p>
                <?php else: ?>
                    <p><?= e(t('customers.none')) ?></p>
                    <p><a class="btn" href="<?= e($base_url) ?>clients/nouveau"><?= e(t('customers.create_first')) ?></a></p>
                <?php endif; ?>
            </td></tr>
        <?php else: ?>
            <?php foreach ($customers as $c): ?>
            <tr>
                <td><?= e($c['last_name']) ?></td><td><?= e($c['first_name']) ?></td><td><?= e($c['phone']) ?></td>
                <td><?= e($c['nb_animaux']) ?></td><td><?= e(substr((string) $c['created_at'], 0, 10)) ?></td>
                <td>
                    <a href="<?= e($base_url) ?>clients/<?= (int) $c['id'] ?>"><?= e(t('common.view')) ?></a> ·
                    <a href="<?= e($base_url) ?>clients/<?= (int) $c['id'] ?>/supprimer"><?= e(t('common.delete')) ?></a>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>

    <?php
    $pageParams = ['q' => $search, 'tri' => $tri, 'ordre' => $ordre];
    $pageUrl = static fn (int $p): string => $base_url . 'clients?' . http_build_query($pageParams + ['page' => $p]);
    ?>
    <p class="muted"><?= e(t('common.pagination_page')) ?> <?= (int) $page ?> <?= e(t('common.pagination_of')) ?> <?= (int) $totalPages ?> — <?= (int) $totalCount ?> <?= $totalCount > 1 ? e(t('customers.page_count_plural')) : e(t('customers.page_count_singular')) ?></p>
    <nav class="pagination" aria-label="<?= e(t('customers.pagination_aria')) ?>">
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
