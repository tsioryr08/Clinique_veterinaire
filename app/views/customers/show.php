<?php $title = $customer['first_name'] . ' ' . $customer['last_name']; ?>

<?= breadcrumb([
    ['label' => 'Accueil', 'url' => $base_url],
    ['label' => 'Clients', 'url' => $base_url . 'clients'],
    ['label' => $customer['first_name'] . ' ' . $customer['last_name']],
]) ?>

<div class="card" style="max-width:640px">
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
    <?php if (empty($orders)): ?>
        <p class="muted">Aucune commande enregistrée.</p>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Rendez-vous</th><th>Date</th><th>Services</th><th>Statut</th><th>Total</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><a href="<?= e($base_url) ?>commandes/<?= (int) $o['id'] ?>">#<?= (int) $o['id'] ?></a></td>
                    <td><?= e(substr((string) ($o['starts_at'] ?? $o['created_at']), 0, 16)) ?></td>
                    <td><?= e($o['service_names'] ?? '—') ?></td>
                    <td><?= e(['draft' => 'En attente', 'validated' => 'Confirmé', 'delivered' => 'Terminé', 'cancelled' => 'Annulé'][$o['status'] ?? ''] ?? 'Ancienne commande') ?></td>
                    <td><?= mga((int) $o['total_amount']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>

    <p><a class="btn" href="<?= e($base_url) ?>clients/<?= (int) $customer['id'] ?>/supprimer">Supprimer ce client</a></p>
</div>
