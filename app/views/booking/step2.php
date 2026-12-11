<?php $title = 'Rendez-vous — Choisir un animal'; ?>

<div class="card booking-card">
    <p class="step-indicator">Étape 2 sur 4 — Choisir votre animal</p>
    <h1>Quel animal souhaitez-vous faire examiner ?</h1>
    <?php if (isset($errors['animal_id'])): ?><p class="flash err"><?= e($errors['animal_id']) ?></p><?php endif; ?>
    <?php if (!$hasCustomer): ?>
        <p>Complétez d’abord vos coordonnées pour associer un animal à votre réservation.</p>
        <p><a class="btn btn-accent" href="<?= e($base_url) ?>profil">Compléter mon profil</a></p>
    <?php elseif (empty($animals)): ?>
        <p>Vous n’avez pas encore enregistré d’animal.</p>
        <p><a class="btn btn-accent" href="<?= e($base_url) ?>animaux/nouveau">Ajouter un animal</a></p>
    <?php else: ?>
        <form method="post" action="<?= e($base_url) ?>rdv">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="step" value="2">
            <div class="choice-list">
                <?php foreach ($animals as $animal): ?>
                    <label class="choice-card">
                        <input type="radio" name="animal_id" value="<?= (int) $animal['id'] ?>" <?= (string) $selectedAnimal === (string) $animal['id'] ? 'checked' : '' ?> required>
                        <span><strong><?= e($animal['name']) ?></strong> — <?= e($animal['species']) ?><?= !empty($animal['breed']) ? ', ' . e($animal['breed']) : '' ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <p><a href="<?= e($base_url) ?>rdv?step=1">Retour</a> <button class="btn btn-accent" type="submit">Continuer</button></p>
        </form>
    <?php endif; ?>
</div>
