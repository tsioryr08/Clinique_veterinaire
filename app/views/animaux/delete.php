<?php $title = 'Supprimer ' . $animal['name']; ?>

<?= breadcrumb([
    ['label' => 'Accueil', 'url' => $base_url],
    ['label' => 'Animaux', 'url' => $base_url . 'animaux'],
    ['label' => $animal['name'], 'url' => $base_url . 'animaux/' . (int) $animal['id']],
    ['label' => 'Supprimer'],
]) ?>

<div class="card" style="max-width:520px">
    <h1>Confirmer la suppression</h1>
    <p>Supprimer l'animal <strong><?= e($animal['name']) ?></strong> (<?= e($animal['species']) ?>) ?
        Son historique de rendez-vous est conservé et reste consultable ; l'animal n'apparaîtra plus dans les listes.</p>
    <form method="post" action="<?= e($base_url) ?>animaux/<?= (int) $animal['id'] ?>/supprimer">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <button class="btn-danger" type="submit">Oui, supprimer</button>
        <a href="<?= e($base_url) ?>animaux/<?= (int) $animal['id'] ?>">Annuler</a>
    </form>
</div>
