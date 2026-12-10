<?php $title = 'Supprimer un client'; ?>

<div class="card" style="max-width:520px">
    <h1>Confirmer la suppression</h1>
    <p>Supprimer le client <strong><?= e($customer['first_name']) ?> <?= e($customer['last_name']) ?></strong> ?</p>
    <form method="post" action="<?= e($base_url) ?>clients/<?= (int) $customer['id'] ?>/supprimer">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <button class="btn-danger" type="submit">Oui, supprimer</button>
        <a href="<?= e($base_url) ?>clients">Annuler</a>
    </form>
</div>
