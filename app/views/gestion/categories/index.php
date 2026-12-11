<?php $title = 'Catégories des services'; ?>

<div class="card">
    <p class="muted"><a href="<?= e($base_url) ?>gestion/services">&larr; Retour au catalogue</a></p>
    <h1>Catégories des services</h1>
    <p><a class="btn" href="<?= e($base_url) ?>gestion/categories/nouveau">+ Nouvelle catégorie</a></p>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Catégorie</th><th>Services associés</th><th>État</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($categories)): ?>
                <tr><td colspan="4" class="empty-state">Aucune catégorie.</td></tr>
            <?php else: ?>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?= e($category['name']) ?></td>
                        <td><?= (int) $category['service_count'] ?></td>
                        <td><?= (int) $category['is_active'] === 1 ? 'Active' : 'Inactive' ?></td>
                        <td>
                            <a href="<?= e($base_url) ?>gestion/categories/<?= (int) $category['id'] ?>/modifier">Modifier</a>
                            <?php if ((int) $category['is_active'] === 1): ?>
                                <form class="inline confirm-submit" data-confirm="Retirer cette catégorie du catalogue ?" method="post" action="<?= e($base_url) ?>gestion/categories/<?= (int) $category['id'] ?>/retirer">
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
