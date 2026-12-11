<?php $title = 'Supprimer un client'; ?>

<?= breadcrumb([
    ['label' => 'Accueil', 'url' => $base_url],
    ['label' => 'Clients', 'url' => $base_url . 'clients'],
    ['label' => $customer['first_name'] . ' ' . $customer['last_name'], 'url' => $base_url . 'clients/' . (int) $customer['id']],
    ['label' => 'Supprimer'],
]) ?>

<div class="card" style="max-width:520px">
    <h1>Confirmer la suppression</h1>
    <p>Supprimer le client <strong><?= e($customer['first_name']) ?> <?= e($customer['last_name']) ?></strong> ?</p>
    <?php if ($blocked): ?>
        <p class="flash err">Ce client a des animaux ou des commandes enregistrées, il ne peut pas être supprimé.</p>
        <p><a href="<?= e($base_url) ?>clients">Retour</a></p>
    <?php else: ?>
        <form method="post" action="<?= e($base_url) ?>clients/<?= (int) $customer['id'] ?>/supprimer">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <button class="btn-danger" type="submit">Oui, supprimer</button>
            <a href="<?= e($base_url) ?>clients">Annuler</a>
        </form>
    <?php endif; ?>
</div>
