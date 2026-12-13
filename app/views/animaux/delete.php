<?php $title = t('common.delete') . ' ' . $animal['name']; ?>

<?= breadcrumb([
    ['label' => t('nav.home'), 'url' => $base_url],
    ['label' => t('animals.title_manager'), 'url' => $base_url . 'animaux'],
    ['label' => $animal['name'], 'url' => $base_url . 'animaux/' . (int) $animal['id']],
    ['label' => t('common.delete')],
]) ?>

<div class="card" style="max-width:520px">
    <h1><?= e(t('animals.delete_heading')) ?></h1>
    <p><?= e(t('animals.delete_confirm_prefix')) ?> <strong><?= e($animal['name']) ?></strong> (<?= e($animal['species']) ?>) ?
        <?= e(t('animals.delete_confirm_suffix')) ?></p>
    <form method="post" action="<?= e($base_url) ?>animaux/<?= (int) $animal['id'] ?>/supprimer">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <button class="btn-danger" type="submit"><?= e(t('common.confirm_yes_delete')) ?></button>
        <a href="<?= e($base_url) ?>animaux/<?= (int) $animal['id'] ?>"><?= e(t('common.cancel')) ?></a>
    </form>
</div>
