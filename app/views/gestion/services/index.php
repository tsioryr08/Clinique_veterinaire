<?php $title = 'Gestion du catalogue'; ?>

<div class="card">
    <h1>Catalogue des services</h1>
    <p><a class="btn" href="<?= e($base_url) ?>gestion/services/nouveau">+ Nouveau service</a>
       <a class="btn btn-outline" href="<?= e($base_url) ?>gestion/categories">Gérer les catégories</a></p>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Service</th><th>Catégorie</th><th>Prix à partir de</th><th>Durée</th><th>État</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($services)): ?>
                <tr><td colspan="6" class="empty-state">Aucun service.</td></tr>
            <?php else: ?>
                <?php foreach ($services as $service): ?>
                    <tr>
                        <td><?= e($service['name']) ?></td>
                        <td><?= e($service['category_name'] ?? 'Non classé') ?></td>
                        <td><?= mga((int) $service['price_from']) ?></td>
                        <td><?= $service['duration_minutes'] === null ? '—' : (int) $service['duration_minutes'] . ' min' ?></td>
                        <td><?= (int) $service['is_active'] === 1 ? 'Actif' : 'Retiré' ?></td>
                        <td>
                            <a href="<?= e($base_url) ?>gestion/services/<?= (int) $service['id'] ?>/modifier">Modifier</a>
                            <?php if ((int) $service['is_active'] === 1): ?>
                                <form class="inline confirm-submit" data-confirm="Retirer ce service du catalogue ?" method="post" action="<?= e($base_url) ?>gestion/services/<?= (int) $service['id'] ?>/retirer">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <button class="btn-link" type="submit">Retirer</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
