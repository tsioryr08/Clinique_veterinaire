<?php
$title = $manager ? 'Animaux' : 'Mes animaux';
$sortColumns = ['nom' => 'Nom', 'espece' => 'Espèce', 'date' => 'Date de naissance'];
?>

<div class="card">
    <h1><?= $manager ? 'Animaux' : 'Mes animaux' ?></h1>
    <form method="get" action="<?= e($base_url) ?>animaux">
        <input name="q" value="<?= e($search) ?>" placeholder="Rechercher (nom, espèce)" style="width:60%">
        <button type="submit">Filtrer</button>
        <a class="btn" href="<?= e($base_url) ?>animaux/nouveau">+ Nouvel animal</a>
    </form>
    <div class="table-wrap">
    <table>
        <thead><tr>
        <th>Photo</th>
        <?php foreach ($sortColumns as $key => $label): ?>
            <?php $nextOrder = ($tri === $key && $ordre === 'asc') ? 'desc' : 'asc'; ?>
            <th><a href="<?= e($base_url . 'animaux?' . http_build_query(['q' => $search, 'tri' => $key, 'ordre' => $nextOrder])) ?>"><?= e($label) ?><?php if ($tri === $key): ?> <?= $ordre === 'asc' ? '▲' : '▼' ?><?php endif; ?></a></th>
        <?php endforeach; ?>
        <th>Race</th>
        <?php if ($manager): ?><th>Propriétaire</th><?php endif; ?>
        <th></th></tr></thead>
        <tbody>
        <?php if (empty($animals)): ?>
            <tr><td colspan="<?= $manager ? 7 : 6 ?>" class="empty-state">
                <?php if ($search !== ''): ?>
                    <p>Aucun animal ne correspond à la recherche « <?= e($search) ?> ».</p>
                    <p>Essayez un autre nom ou une autre espèce.</p>
                <?php else: ?>
                    <p><?= $manager ? 'Aucun animal enregistré pour le moment.' : "Vous n'avez pas encore enregistré d'animal." ?></p>
                    <p><a class="btn" href="<?= e($base_url) ?>animaux/nouveau">+ Ajouter un animal</a></p>
                <?php endif; ?>
            </td></tr>
        <?php else: ?>
            <?php foreach ($animals as $a): ?>
            <tr>
                <td>
                    <?php if (!empty($a['first_photo_id'])): ?>
                        <img class="thumb-cell" src="<?= e($base_url) ?>animaux/photos/<?= (int) $a['first_photo_id'] ?>" alt="Photo de <?= e($a['name']) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="thumb-placeholder" role="img" aria-label="Pas de photo">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M3 17l5-5 4 4 3-3 6 6"/></svg>
                        </div>
                    <?php endif; ?>
                </td>
                <td><?= e($a['name']) ?></td>
                <td><?= e($a['species']) ?></td>
                <td><?= e($a['birth_date'] ?? '—') ?></td>
                <td><?= e($a['breed'] ?? '—') ?></td>
                <?php if ($manager): ?><td><?= e($a['owner_first_name'] . ' ' . $a['owner_last_name']) ?></td><?php endif; ?>
                <td><a href="<?= e($base_url) ?>animaux/<?= (int) $a['id'] ?>">Voir</a></td>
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
    <p class="muted">Page <?= (int) $page ?> sur <?= (int) $totalPages ?> — <?= (int) $totalCount ?> <?= $totalCount > 1 ? 'animaux' : 'animal' ?></p>
    <nav class="pagination" aria-label="Pagination des animaux">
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
