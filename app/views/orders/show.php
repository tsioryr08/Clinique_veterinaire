<?php
$title = 'Rendez-vous #' . (int) $order['id'];
$statusLabels = ['draft' => 'En attente', 'validated' => 'Confirmé', 'delivered' => 'Terminé', 'cancelled' => 'Annulé'];
?>

<?= breadcrumb([
    ['label' => 'Accueil', 'url' => $base_url],
    ['label' => $isManager ? 'Commandes' : 'Mes rendez-vous', 'url' => $base_url . 'commandes'],
    ['label' => '#' . (int) $order['id']],
]) ?>

<div class="card">
    <h1>Rendez-vous #<?= (int) $order['id'] ?></h1>
    <dl class="booking-summary">
        <dt>Client</dt><dd><?= e($order['first_name'] . ' ' . $order['last_name']) ?></dd>
        <dt>Animal</dt><dd><?= e($order['animal_name']) ?> (<?= e($order['species']) ?>)</dd>
        <dt>Date et heure</dt><dd><?= e(date('d/m/Y à H:i', strtotime((string) $order['starts_at']))) ?></dd>
        <dt>Statut</dt><dd><?= e($statusLabels[$order['status']] ?? $order['status']) ?></dd>
        <dt>Paiement</dt><dd><?= $order['payment_status'] === 'paid' ? 'Payé' : 'À régler sur place' ?></dd>
        <dt>Créé le</dt><dd><?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></dd>
    </dl>

    <h2>Prestations réservées</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Service</th><th>Prix unitaire</th><th>Durée</th><th>Quantité</th><th>Total</th></tr></thead>
            <tbody>
                <?php foreach ($lines as $line): ?>
                    <tr>
                        <td><?= e($line['service_name']) ?><?= $line['option_label'] !== null ? ' — ' . e($line['option_label']) : '' ?></td>
                        <td><?= mga((int) $line['unit_price']) ?></td>
                        <td><?= (int) $line['duration_minutes'] ?> min</td>
                        <td><?= (int) $line['quantity'] ?></td>
                        <td><?= mga((int) $line['unit_price'] * (int) $line['quantity']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="4">Total</th><th><?= mga((int) $order['total_amount']) ?></th></tr></tfoot>
        </table>
    </div>

    <?php if ($isManager): ?>
        <section class="manager-actions" aria-label="Actions de gestion">
            <h2>Actions du gestionnaire</h2>
            <?php
            $nextStatuses = ['draft' => ['validated' => 'Confirmer', 'cancelled' => 'Annuler'], 'validated' => ['delivered' => 'Terminer', 'cancelled' => 'Annuler'], 'delivered' => [], 'cancelled' => []];
            ?>
            <?php foreach ($nextStatuses[$order['status']] ?? [] as $status => $label): ?>
                <form class="inline confirm-submit" data-confirm="<?= e($label === 'Annuler' ? 'Annuler ce rendez-vous ?' : $label . ' ce rendez-vous ?') ?>" method="post" action="<?= e($base_url) ?>gestion/commandes/<?= (int) $order['id'] ?>/statut">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="status" value="<?= e($status) ?>">
                    <button class="btn <?= $status === 'cancelled' ? 'btn-danger' : '' ?>" type="submit"><?= e($label) ?></button>
                </form>
            <?php endforeach; ?>
            <?php if ($order['payment_status'] !== 'paid' && $order['status'] !== 'cancelled'): ?>
                <form class="inline" method="post" action="<?= e($base_url) ?>gestion/commandes/<?= (int) $order['id'] ?>/paiement">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="payment_status" value="paid">
                    <button class="btn btn-outline" type="submit">Marquer comme payé</button>
                </form>
            <?php endif; ?>
            <form class="confirm-submit" data-confirm="Archiver ce rendez-vous ? L'historique sera conservé." method="post" action="<?= e($base_url) ?>gestion/commandes/<?= (int) $order['id'] ?>/supprimer">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <button class="btn btn-danger" type="submit">Archiver</button>
            </form>
        </section>
    <?php endif; ?>

    <h2>Historique des statuts</h2>
    <?php if (empty($statusHistory)): ?>
        <div class="empty-state"><p>Aucun changement de statut enregistré pour l'instant.</p></div>
    <?php else: ?>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Ancien statut</th><th>Nouveau statut</th><th>Changé par</th></tr></thead>
            <tbody>
                <?php foreach ($statusHistory as $h): ?>
                    <tr>
                        <td><?= e(date('d/m/Y H:i', strtotime((string) $h['changed_at']))) ?></td>
                        <td><?= e($statusLabels[$h['old_status']] ?? $h['old_status']) ?></td>
                        <td><?= e($statusLabels[$h['new_status']] ?? $h['new_status']) ?></td>
                        <td><?= e($h['changed_by_email'] ?? 'Inconnu') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>
