<?php $title = 'Nouveau client'; ?>

<?= breadcrumb([
    ['label' => 'Accueil', 'url' => $base_url],
    ['label' => 'Clients', 'url' => $base_url . 'clients'],
    ['label' => 'Nouveau client'],
]) ?>

<div class="card" style="max-width:520px">
    <h1>Nouveau client</h1>
    <form method="post" action="<?= e($base_url) ?>clients" data-autosave="client">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <label>Prénom <input name="first_name" value="<?= e($old['first_name'] ?? '') ?>"></label>
        <?php if (isset($errors['first_name'])): ?><span class="err"><?= e($errors['first_name']) ?></span><?php endif; ?>
        <label>Nom <input name="last_name" value="<?= e($old['last_name'] ?? '') ?>"></label>
        <?php if (isset($errors['last_name'])): ?><span class="err"><?= e($errors['last_name']) ?></span><?php endif; ?>
        <label>Téléphone <input name="phone" value="<?= e($old['phone'] ?? '') ?>"></label>
        <?php if (isset($errors['phone'])): ?><span class="err"><?= e($errors['phone']) ?></span><?php endif; ?>
        <label>Adresse <input name="address" value="<?= e($old['address'] ?? '') ?>"></label>
        <?php if (isset($errors['address'])): ?><span class="err"><?= e($errors['address']) ?></span><?php endif; ?>
        <p><button type="submit">Créer</button> <a href="<?= e($base_url) ?>clients">Annuler</a></p>
    </form>
</div>
