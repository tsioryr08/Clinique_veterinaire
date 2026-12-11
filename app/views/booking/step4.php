<?php $title = 'Rendez-vous — Confirmation'; ?>

<div class="card booking-card">
    <p class="step-indicator">Étape 4 sur 4 — Vérifier et confirmer</p>
    <h1>Récapitulatif du rendez-vous</h1>
    <?php if (isset($errors['confirmation_token'])): ?><p class="flash err"><?= e($errors['confirmation_token']) ?></p><?php endif; ?>
    <dl class="booking-summary">
        <dt>Animal</dt><dd><?= e($animal['name']) ?> (<?= e($animal['species']) ?>)</dd>
        <dt>Date et heure</dt><dd><?= e(date('d/m/Y à H:i', strtotime($startsAt))) ?></dd>
        <dt>Durée estimée</dt><dd><?= (int) $duration ?> min</dd>
    </dl>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Service</th><th>Prix unitaire</th><th>Durée</th></tr></thead>
            <tbody>
                <?php foreach ($lines as $line): ?>
                    <tr>
                        <td><?= e($line['service_name']) ?><?= $line['option_label'] !== null ? ' — ' . e($line['option_label']) : '' ?></td>
                        <td><?= mga((int) $line['unit_price']) ?></td>
                        <td><?= (int) $line['duration_minutes'] ?> min</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="2">Total estimé</th><th><?= mga((int) $total) ?></th></tr></tfoot>
        </table>
    </div>
    <p class="muted">Votre demande sera enregistrée en brouillon et devra être confirmée par la clinique. Paiement sur place, après les soins.</p>
    <form method="post" action="<?= e($base_url) ?>rdv">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="step" value="4">
        <input type="hidden" name="confirmation_token" value="<?= e($token) ?>">
        <p><a href="<?= e($base_url) ?>rdv?step=3">Retour</a> <button class="btn btn-accent" type="submit">Confirmer la demande</button></p>
    </form>
</div>
