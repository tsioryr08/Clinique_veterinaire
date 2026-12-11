<?php $title = 'Rendez-vous — Choisir un créneau'; ?>

<div class="card booking-card">
    <p class="step-indicator">Étape 3 sur 4 — Choisir un créneau</p>
    <h1>Quand souhaitez-vous venir ?</h1>
    <p class="muted">Durée estimée : <?= (int) $duration ?> min. Un seul rendez-vous peut occuper un créneau à la fois.</p>
    <?php if (isset($errors['starts_at'])): ?><p class="flash err"><?= e($errors['starts_at']) ?></p><?php endif; ?>
    <form method="get" action="<?= e($base_url) ?>rdv" class="date-picker">
        <input type="hidden" name="step" value="3">
        <label for="booking-date">Date</label>
        <input id="booking-date" type="date" name="date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($date) ?>" required>
        <button type="submit">Voir les créneaux</button>
    </form>
    <?php if (empty($slots)): ?>
        <p class="empty-state">Aucun créneau disponible ce jour-là. Choisissez une autre date.</p>
    <?php else: ?>
        <form method="post" action="<?= e($base_url) ?>rdv">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="step" value="3">
            <label for="starts_at">Créneau disponible</label>
            <select id="starts_at" name="starts_at" required>
                <?php foreach ($slots as $slot): ?>
                    <option value="<?= e($slot) ?>"><?= e(substr($slot, 11, 5)) ?></option>
                <?php endforeach; ?>
            </select>
            <p><a href="<?= e($base_url) ?>rdv?step=2">Retour</a> <button class="btn btn-accent" type="submit">Continuer</button></p>
        </form>
    <?php endif; ?>
</div>
