<?php
$title = t('admin.accounts_title');
$roleLabels = ['user' => t('admin.role_user'), 'manager' => t('admin.role_manager'), 'admin' => t('admin.role_admin')];
?>

<div class="card">
    <h1><?= e(t('admin.accounts_title')) ?></h1>
    <p class="muted"><?= e(t('admin.accounts_intro')) ?></p>
    <div class="table-wrap">
    <table>
        <thead><tr><th><?= e(t('common.field_email')) ?></th><th><?= e(t('admin.col_role')) ?></th><th><?= e(t('common.field_created_at')) ?></th><th><?= e(t('admin.col_change_role')) ?></th></tr></thead>
        <tbody>
        <?php if (empty($accounts)): ?>
            <tr><td colspan="4" class="muted"><?= e(t('admin.no_account_found')) ?></td></tr>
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
                                <button type="submit"><?= e(t('common.validate')) ?></button>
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
