<?php $title = $customer['first_name'] . ' ' . $customer['last_name']; ?>

<div class="card" style="max-width:640px">
    <p class="muted"><a href="<?= e($base_url) ?>clients">&larr; Retour à la liste</a></p>
    <h1><?= e($customer['first_name']) ?> <?= e($customer['last_name']) ?></h1>
    <p><strong>Téléphone :</strong> <?= e($customer['phone']) ?></p>
    <p><strong>E-mail :</strong> <?= e($customer['email'] ?? '—') ?></p>
    <p><strong>Adresse :</strong> <?= e($customer['address'] ?? '—') ?></p>
    <p><strong>Client depuis :</strong> <?= e(substr((string) $customer['created_at'], 0, 10)) ?></p>

    <h2>Animaux</h2>
    <?php if (empty($animals)): ?>
        <p class="muted">Aucun animal enregistré.</p>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Nom</th><th>Espèce</th><th>Race</th><th>Date de naissance</th></tr></thead>
            <tbody>
            <?php foreach ($animals as $a): ?>
                <tr>
                    <td><a href="<?= e($base_url) ?>animaux/<?= (int) $a['id'] ?>"><?= e($a['name']) ?></a></td>
                    <td><?= e($a['species']) ?></td>
                    <td><?= e($a['breed'] ?? '—') ?></td>
                    <td><?= e($a['birth_date'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>

    <h2>Historique des commandes</h2>
    <p class="muted">Le détail des commandes (produits, montants) dépend du module catalogue, pas encore livré ; seule la date est disponible pour l'instant.</p>
    <?php if (empty($orders)): ?>
        <p class="muted">Aucune commande enregistrée.</p>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Commande</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr><td>#<?= (int) $o['id'] ?></td><td><?= e(substr((string) $o['created_at'], 0, 10)) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>

    <p><a class="btn" href="<?= e($base_url) ?>clients/<?= (int) $customer['id'] ?>/supprimer">Supprimer ce client</a></p>
</div>
