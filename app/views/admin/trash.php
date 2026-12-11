<?php $title = 'Corbeille'; ?>

<div class="card">
    <h1>Corbeille</h1>
    <p class="muted">
        Éléments supprimés (suppression logique), réservé à l'Administrateur. « Restaurer » les remet en
        service ; « Supprimer définitivement » efface la ligne pour de bon, après confirmation.
    </p>

    <h2>Clients</h2>
    <?php if (empty($customers)): ?>
        <div class="empty-state"><p>Aucun client dans la corbeille.</p></div>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Nom</th><th>Téléphone</th><th>Supprimé le</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td><?= e($c['last_name'] . ' ' . $c['first_name']) ?></td>
                    <td><?= e($c['phone']) ?></td>
                    <td><?= e(substr((string) $c['deleted_at'], 0, 10)) ?></td>
                    <td>
                        <form class="inline" method="post" action="<?= e($base_url) ?>admin/corbeille/clients/<?= (int) $c['id'] ?>/restaurer">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button class="btn-link" type="submit">Restaurer</button>
                        </form>
                        ·
                        <form class="inline confirm-submit" data-confirm="Supprimer définitivement ce client ? Cette action est irréversible." method="post" action="<?= e($base_url) ?>admin/corbeille/clients/<?= (int) $c['id'] ?>/definitif">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button class="btn-link" type="submit" style="color:var(--color-err-text)">Supprimer définitivement</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>

    <h2>Animaux</h2>
    <?php if (empty($animals)): ?>
        <div class="empty-state"><p>Aucun animal dans la corbeille.</p></div>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Nom</th><th>Espèce</th><th>Propriétaire</th><th>Supprimé le</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($animals as $a): ?>
                <tr>
                    <td><?= e($a['name']) ?></td>
                    <td><?= e($a['species']) ?></td>
                    <td><?= e($a['owner_first_name'] . ' ' . $a['owner_last_name']) ?></td>
                    <td><?= e(substr((string) $a['deleted_at'], 0, 10)) ?></td>
                    <td>
                        <form class="inline" method="post" action="<?= e($base_url) ?>admin/corbeille/animaux/<?= (int) $a['id'] ?>/restaurer">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button class="btn-link" type="submit">Restaurer</button>
                        </form>
                        ·
                        <form class="inline confirm-submit" data-confirm="Supprimer définitivement cet animal ? Cette action est irréversible." method="post" action="<?= e($base_url) ?>admin/corbeille/animaux/<?= (int) $a['id'] ?>/definitif">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button class="btn-link" type="submit" style="color:var(--color-err-text)">Supprimer définitivement</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>

    <h2>Commandes</h2>
    <?php if (empty($orders)): ?>
        <div class="empty-state"><p>Aucune commande dans la corbeille.</p></div>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Client</th><th>Animal</th><th>Rendez-vous</th><th>Supprimé le</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><?= e($o['first_name'] . ' ' . $o['last_name']) ?></td>
                    <td><?= e($o['animal_name'] ?? '—') ?></td>
                    <td><?= $o['starts_at'] !== null ? e(date('d/m/Y H:i', strtotime((string) $o['starts_at']))) : '—' ?></td>
                    <td><?= e(substr((string) $o['deleted_at'], 0, 10)) ?></td>
                    <td>
                        <form class="inline" method="post" action="<?= e($base_url) ?>admin/corbeille/commandes/<?= (int) $o['id'] ?>/restaurer">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button class="btn-link" type="submit">Restaurer</button>
                        </form>
                        ·
                        <form class="inline confirm-submit" data-confirm="Supprimer définitivement cette commande ? Cette action est irréversible." method="post" action="<?= e($base_url) ?>admin/corbeille/commandes/<?= (int) $o['id'] ?>/definitif">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <button class="btn-link" type="submit" style="color:var(--color-err-text)">Supprimer définitivement</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>
