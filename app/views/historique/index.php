<?php
$title = 'Historique';
$typeLabels = \App\Controller\HistoriqueController::TYPES;
?>

<div class="card">
    <h1>Historique des animaux</h1>

    <form method="get" action="<?= e($base_url) ?>historique">
        <label>Animal
            <select name="animal">
                <option value="">— Tous —</option>
                <?php foreach ($animals as $a): ?>
                    <option value="<?= (int) $a['id'] ?>" <?= $animalFilter === (int) $a['id'] ? 'selected' : '' ?>>
                        <?= e($a['name']) ?><?= $manager ? ' (' . e($a['owner_first_name'] . ' ' . $a['owner_last_name']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Type
            <select name="type">
                <option value="">— Tous —</option>
                <?php foreach ($typeLabels as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $typeFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Du <input type="date" name="du" value="<?= e($from) ?>"></label>
        <label>Au <input type="date" name="au" value="<?= e($to) ?>"></label>
        <button type="submit">Filtrer</button>
        <a href="<?= e($base_url) ?>historique">Réinitialiser</a>
    </form>

    <div class="table-wrap">
    <table>
        <thead><tr>
            <th>Date</th><th>Animal</th><?php if ($manager): ?><th>Propriétaire</th><?php endif; ?>
            <th>Type</th><th>Description</th>
        </tr></thead>
        <tbody>
        <?php if (empty($events)): ?>
            <tr><td colspan="<?= $manager ? 5 : 4 ?>" class="muted">Aucun événement trouvé.</td></tr>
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
    <p class="muted">Page <?= (int) $page ?> sur <?= (int) $totalPages ?> — <?= (int) $totalCount ?> événement<?= $totalCount > 1 ? 's' : '' ?></p>
    <nav class="pagination" aria-label="Pagination de l'historique">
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
