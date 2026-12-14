<?php $title = t('admin.journal_title'); ?>

<div class="card">
    <h1><?= e(t('admin.journal_heading')) ?></h1>
    <p class="muted">
        <?= e(t('admin.journal_intro')) ?>
    </p>

    <form method="get" action="<?= e($base_url) ?>admin/journal">
        <label><?= e(t('admin.action_label')) ?>
            <select name="action">
                <option value=""><?= e(t('admin.all_f')) ?></option>
                <?php foreach ($actions as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $actionFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label><?= e(t('admin.user_label')) ?> <input type="text" name="utilisateur" value="<?= e($userFilter) ?>" placeholder="<?= e(t('admin.user_placeholder')) ?>"></label>
        <label><?= e(t('common.field_from')) ?> <input type="date" name="du" value="<?= e($from) ?>"></label>
        <label><?= e(t('common.field_to')) ?> <input type="date" name="au" value="<?= e($to) ?>"></label>
        <button type="submit"><?= e(t('common.filter')) ?></button>
        <a href="<?= e($base_url) ?>admin/journal"><?= e(t('common.reset')) ?></a>
    </form>

    <div class="table-wrap">
    <table>
        <thead><tr>
            <th><?= e(t('common.field_date')) ?></th><th><?= e(t('admin.action_label')) ?></th><th><?= e(t('admin.col_concerns')) ?></th><th><?= e(t('admin.col_author')) ?></th><th><?= e(t('admin.col_details')) ?></th>
        </tr></thead>
        <tbody>
        <?php if (empty($entries)): ?>
            <tr><td colspan="5" class="muted"><?= e(t('admin.no_entry_found')) ?></td></tr>
        <?php else: ?>
            <?php foreach ($entries as $entry): ?>
                <tr>
                    <td><?= e(str_replace('T', ' ', substr((string) $entry['created_at'], 0, 19))) ?></td>
                    <td><?= e($actions[$entry['action']] ?? $entry['action']) ?></td>
                    <td><?= e($entry['target_label'] ?? '—') ?></td>
                    <td><?= e($entry['actor_email'] ?? t('admin.anonymous')) ?></td>
                    <td><?= e($entry['details'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>

    <?php
    $pageParams = ['action' => $actionFilter ?: null, 'utilisateur' => $userFilter ?: null, 'du' => $from ?: null, 'au' => $to ?: null];
    $pageParams = array_filter($pageParams, static fn ($v) => $v !== null && $v !== '');
    $pageUrl = static fn (int $p): string => $base_url . 'admin/journal?' . http_build_query($pageParams + ['page' => $p]);
    ?>
    <p class="muted"><?= e(t('common.pagination_page')) ?> <?= (int) $page ?> <?= e(t('common.pagination_of')) ?> <?= (int) $totalPages ?> — <?= (int) $totalCount ?> <?= $totalCount > 1 ? e(t('admin.entry_plural')) : e(t('admin.entry_singular')) ?></p>
    <nav class="pagination" aria-label="<?= e(t('admin.pagination_aria')) ?>">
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
