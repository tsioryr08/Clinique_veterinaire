<?php $title = 'Journal des actions'; ?>

<div class="card">
    <h1>Journal des actions sensibles</h1>
    <p class="muted">
        Connexions échouées, suppressions (logiques et définitives), restaurations et changements de rôle.
        Réservé à l'Administrateur. Ne contient jamais de mot de passe ni de jeton.
    </p>

    <form method="get" action="<?= e($base_url) ?>admin/journal">
        <label>Action
            <select name="action">
                <option value="">— Toutes —</option>
                <?php foreach ($actions as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $actionFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Utilisateur <input type="text" name="utilisateur" value="<?= e($userFilter) ?>" placeholder="e-mail ou nom"></label>
        <label>Du <input type="date" name="du" value="<?= e($from) ?>"></label>
        <label>Au <input type="date" name="au" value="<?= e($to) ?>"></label>
        <button type="submit">Filtrer</button>
        <a href="<?= e($base_url) ?>admin/journal">Réinitialiser</a>
    </form>

    <div class="table-wrap">
    <table>
        <thead><tr>
            <th>Date</th><th>Action</th><th>Concerne</th><th>Auteur</th><th>Détails</th>
        </tr></thead>
        <tbody>
        <?php if (empty($entries)): ?>
            <tr><td colspan="5" class="muted">Aucune entrée trouvée.</td></tr>
        <?php else: ?>
            <?php foreach ($entries as $entry): ?>
                <tr>
                    <td><?= e(str_replace('T', ' ', substr((string) $entry['created_at'], 0, 19))) ?></td>
                    <td><?= e($actions[$entry['action']] ?? $entry['action']) ?></td>
                    <td><?= e($entry['target_label'] ?? '—') ?></td>
                    <td><?= e($entry['actor_email'] ?? 'Anonyme') ?></td>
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
    <p class="muted">Page <?= (int) $page ?> sur <?= (int) $totalPages ?> — <?= (int) $totalCount ?> entrée<?= $totalCount > 1 ? 's' : '' ?></p>
    <nav class="pagination" aria-label="Pagination du journal">
        <?php if ($page > 1): ?>
            <a href="<?= e($pageUrl($page - 1)) ?>">&laquo; Précédent</a>
        <?php endif; ?>
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <?php if ($p === $page): ?>
                <span class="current" aria-current="page"><?= $p ?></span>
            <?php else: ?>
                <a href="<?= e($pageUrl($p)) ?>"><?= $p ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
            <a href="<?= e($pageUrl($page + 1)) ?>">Suivant &raquo;</a>
        <?php endif; ?>
    </nav>
</div>
