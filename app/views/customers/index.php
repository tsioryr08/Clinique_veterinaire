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
    <table>
        <thead><tr>
        <?php foreach ($sortColumns as $key => $label): ?>
            <?php $nextOrder = ($tri === $key && $ordre === 'asc') ? 'desc' : 'asc'; ?>
            <th><a href="<?= e($base_url) ?>clients?q=<?= urlencode($search) ?>&tri=<?= e($key) ?>&ordre=<?= e($nextOrder) ?>"><?= e($label) ?><?php if ($tri === $key): ?> <?= $ordre === 'asc' ? '▲' : '▼' ?><?php endif; ?></a></th>
        <?php endforeach; ?>
        <th></th></tr></thead>
        <tbody>
        <?php if (empty($customers)): ?>
            <tr><td colspan="6" class="muted">Aucun client.</td></tr>
        <?php else: ?>
            <?php foreach ($customers as $c): ?>
            <tr>
                <td><?= e($c['last_name']) ?></td><td><?= e($c['first_name']) ?></td><td><?= e($c['phone']) ?></td>
                <td><?= e($c['nb_animaux']) ?></td><td><?= e(substr((string) $c['created_at'], 0, 10)) ?></td>
                <td><a href="<?= e($base_url) ?>clients/<?= (int) $c['id'] ?>/supprimer">Supprimer</a></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
