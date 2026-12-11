<?php
$title = 'Comptes';
$roleLabels = ['user' => 'Utilisateur', 'manager' => 'Gestionnaire', 'admin' => 'Administrateur'];
?>

<div class="card">
    <h1>Comptes</h1>
    <p class="muted">Le changement de rôle est journalisé. Vous ne pouvez pas changer votre propre rôle.</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th>E-mail</th><th>Rôle</th><th>Créé le</th><th>Changer le rôle</th></tr></thead>
        <tbody>
        <?php if (empty($accounts)): ?>
            <tr><td colspan="4" class="muted">Aucun compte trouvé.</td></tr>
        <?php else: ?>
            <?php foreach ($accounts as $a): ?>
                <tr>
                    <td><?= e($a['email']) ?></td>
                    <td><?= e($roleLabels[$a['role']] ?? $a['role']) ?></td>
                    <td><?= e(substr((string) $a['created_at'], 0, 10)) ?></td>
                    <td>
                        <?php if ($user && (int) $user['id'] === (int) $a['id']): ?>
                            <span class="muted">—</span>
                        <?php else: ?>
                            <form method="post" action="<?= e($base_url) ?>admin/comptes/<?= (int) $a['id'] ?>/role" class="inline">
                                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                <select name="role">
                                    <?php foreach ($roleLabels as $value => $label): ?>
                                        <option value="<?= e($value) ?>" <?= $value === $a['role'] ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit">Valider</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
