<?php
$title = 'Clients';
$sortColumns = ['nom' => 'Nom', 'prenom' => 'Prénom', 'tel' => 'Téléphone', 'animaux' => 'Animaux', 'date' => 'Créé le'];
?>

<div class="card">
    <h1>Clients</h1>
    <form method="get" action="<?= e($base_url) ?>clients">
        <input name="q" value="<?= e($search) ?>" placeholder="Rechercher (nom, prénom, téléphone)" style="width:60%">
        <button type="submit">Filtrer</button>
        <a class="btn" href="<?= e($base_url) ?>clients/nouveau">+ Nouveau client</a>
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
                    <p>Aucun client ne correspond à la recherche « <?= e($search) ?> ».</p>
                    <p>Essayez un autre nom, prénom ou numéro de téléphone.</p>
                <?php else: ?>
                    <p>Aucun client enregistré pour le moment.</p>
                    <p><a class="btn" href="<?= e($base_url) ?>clients/nouveau">+ Créer le premier client</a></p>
                <?php endif; ?>
            </td></tr>
        <?php else: ?>
            <?php foreach ($customers as $c): ?>
            <tr>
                <td><?= e($c['last_name']) ?></td><td><?= e($c['first_name']) ?></td><td><?= e($c['phone']) ?></td>
                <td><?= e($c['nb_animaux']) ?></td><td><?= e(substr((string) $c['created_at'], 0, 10)) ?></td>
                <td>
                    <a href="<?= e($base_url) ?>clients/<?= (int) $c['id'] ?>">Voir</a> ·
                    <a href="<?= e($base_url) ?>clients/<?= (int) $c['id'] ?>/supprimer">Supprimer</a>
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
    <p class="muted">Page <?= (int) $page ?> sur <?= (int) $totalPages ?> — <?= (int) $totalCount ?> client<?= $totalCount > 1 ? 's' : '' ?></p>
    <nav class="pagination" aria-label="Pagination des clients">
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
