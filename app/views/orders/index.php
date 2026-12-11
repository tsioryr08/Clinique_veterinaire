<?php
$title = $isManager ? 'Gestion des rendez-vous' : 'Mes rendez-vous';
$filterQuery = array_filter([
    'q' => $search,
    'statut' => $status,
    'paiement' => $paymentStatus,
    'du' => $from,
    'au' => $to,
    'categorie' => $category,
], static fn ($value) => $value !== '');
$sortQuery = static function (string $key) use ($filterQuery, $tri, $ordre): string {
    $direction = $tri === $key && $ordre === 'asc' ? 'desc' : 'asc';
    return '?' . http_build_query(array_merge($filterQuery, ['tri' => $key, 'ordre' => $direction]));
};
?>

<div class="card">
    <h1><?= $isManager ? 'Rendez-vous' : 'Mes rendez-vous' ?></h1>
    <form class="order-filters" method="get" action="<?= e($base_url) ?>commandes" data-debounce-search>
        <label for="order-search">Recherche</label>
        <input id="order-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Client, animal, service" data-debounce-input>
        <input type="hidden" name="tri" value="<?= e($tri) ?>">
        <input type="hidden" name="ordre" value="<?= e($ordre) ?>">
        <?php if (isset($errors['q'])): ?><span class="err"><?= e($errors['q']) ?></span><?php endif; ?>
        <label for="order-status">Statut</label>
        <select id="order-status" name="statut">
            <option value="">Tous les statuts</option>
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Tous sauf annulés</option>
            <option value="retard" <?= $status === 'retard' ? 'selected' : '' ?>>En retard</option>
            <?php foreach (['draft' => 'En attente', 'validated' => 'Confirmé', 'delivered' => 'Terminé', 'cancelled' => 'Annulé'] as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['statut'])): ?><span class="err"><?= e($errors['statut']) ?></span><?php endif; ?>
        <label for="order-payment">Paiement</label>
        <select id="order-payment" name="paiement">
            <option value="">Tous les paiements</option>
            <option value="unpaid" <?= $paymentStatus === 'unpaid' ? 'selected' : '' ?>>À régler</option>
            <option value="paid" <?= $paymentStatus === 'paid' ? 'selected' : '' ?>>Payé</option>
        </select>
        <?php if (isset($errors['paiement'])): ?><span class="err"><?= e($errors['paiement']) ?></span><?php endif; ?>
        <label for="order-category">Catégorie</label>
        <select id="order-category" name="categorie">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $item): ?>
                <option value="<?= e($item['slug']) ?>" <?= $category === $item['slug'] ? 'selected' : '' ?>><?= e($item['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['categorie'])): ?><span class="err"><?= e($errors['categorie']) ?></span><?php endif; ?>
        <label for="order-from">Du</label>
        <input id="order-from" type="date" name="du" value="<?= e($from) ?>">
        <?php if (isset($errors['du'])): ?><span class="err"><?= e($errors['du']) ?></span><?php endif; ?>
        <label for="order-to">Au</label>
        <input id="order-to" type="date" name="au" value="<?= e($to) ?>">
        <?php if (isset($errors['au'])): ?><span class="err"><?= e($errors['au']) ?></span><?php endif; ?>
        <?php if (isset($errors['tri'])): ?><span class="err"><?= e($errors['tri']) ?></span><?php endif; ?>
        <?php if (isset($errors['ordre'])): ?><span class="err"><?= e($errors['ordre']) ?></span><?php endif; ?>
        <?php if (isset($errors['page'])): ?><span class="err"><?= e($errors['page']) ?></span><?php endif; ?>
        <button class="btn" type="submit">Appliquer</button>
    </form>

    <p class="muted"><?= (int) $totalCount ?> rendez-vous · Chiffre d'affaires encaissé dans ces résultats : <?= mga((int) $filteredRevenue) ?></p>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th><a href="<?= e($base_url) ?>commandes<?= e($sortQuery('date')) ?>">Date</a></th>
                    <?php if ($isManager): ?><th><a href="<?= e($base_url) ?>commandes<?= e($sortQuery('client')) ?>">Client</a></th><?php endif; ?>
                    <th><a href="<?= e($base_url) ?>commandes<?= e($sortQuery('animal')) ?>">Animal</a></th>
                    <th>Services</th>
                    <th><a href="<?= e($base_url) ?>commandes<?= e($sortQuery('statut')) ?>">Statut</a></th>
                    <th>Paiement</th>
                    <th><a href="<?= e($base_url) ?>commandes<?= e($sortQuery('total')) ?>">Total</a></th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td class="empty-state" colspan="<?= $isManager ? 8 : 7 ?>">
                        <?php if ($search !== '' || $status !== '' || $paymentStatus !== '' || $from !== '' || $to !== '' || $category !== ''): ?>
                            <p>Aucun rendez-vous ne correspond à ces filtres.</p>
                            <p>Essayez une autre recherche, ou élargissez les dates et le statut.</p>
                        <?php else: ?>
                            <p><?= $isManager ? 'Aucun rendez-vous enregistré pour le moment.' : "Vous n'avez pas encore de rendez-vous." ?></p>
                            <?php if (!$isManager): ?><p><a class="btn" href="<?= e($base_url) ?>rdv">Prendre rendez-vous</a></p><?php endif; ?>
                        <?php endif; ?>
                    </td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?= e(date('d/m/Y H:i', strtotime((string) $order['starts_at']))) ?></td>
                            <?php if ($isManager): ?><td><?= e($order['first_name'] . ' ' . $order['last_name']) ?></td><?php endif; ?>
                            <td><?= e($order['animal_name']) ?></td>
                            <td><?= e($order['service_names'] ?? '—') ?></td>
                            <td><?= e(['draft' => 'En attente', 'validated' => 'Confirmé', 'delivered' => 'Terminé', 'cancelled' => 'Annulé'][$order['status']] ?? $order['status']) ?></td>
                            <td><?= $order['payment_status'] === 'paid' ? 'Payé' : 'À régler' ?></td>
                            <td><?= mga((int) $order['total_amount']) ?></td>
                            <td><a href="<?= e($base_url) ?>commandes/<?= (int) $order['id'] ?>">Détail</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?><a href="<?= e($base_url) ?>commandes?<?= e(http_build_query(array_merge($filterQuery, ['tri' => $tri, 'ordre' => $ordre, 'page' => $page - 1]))) ?>">Précédent</a><?php endif; ?>
            <span>Page <?= (int) $page ?> sur <?= (int) $totalPages ?></span>
            <?php if ($page < $totalPages): ?><a href="<?= e($base_url) ?>commandes?<?= e(http_build_query(array_merge($filterQuery, ['tri' => $tri, 'ordre' => $ordre, 'page' => $page + 1]))) ?>">Suivant</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
