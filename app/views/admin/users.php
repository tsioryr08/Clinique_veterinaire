<?php
$title = 'Comptes';
$roleLabels = ['user' => 'Utilisateur', 'manager' => 'Gestionnaire', 'admin' => 'Administrateur'];
?>

<div class="card">
    <h1>Comptes</h1>
    <p class="muted">Liste en lecture seule : aucune création ni modification de rôle pour l'instant.</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th>E-mail</th><th>Rôle</th><th>Créé le</th></tr></thead>
        <tbody>
        <?php if (empty($accounts)): ?>
            <tr><td colspan="3" class="muted">Aucun compte trouvé.</td></tr>
        <?php else: ?>
            <?php foreach ($accounts as $a): ?>
                <tr>
                    <td><?= e($a['email']) ?></td>
                    <td><?= e($roleLabels[$a['role']] ?? $a['role']) ?></td>
                    <td><?= e(substr((string) $a['created_at'], 0, 10)) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
