<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use App\Utils\AuditLog;
use flight\database\SimplePdo;
use flight\Engine;

/** Administration : réservé à l'Administrateur (voir routes / AdminMiddleware). */
class AdminController
{
    private const PER_PAGE = 20;

    private Engine $app;
    private Auth $auth;
    private SimplePdo $db;

    public function __construct(Engine $app, Auth $auth, SimplePdo $db)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->db = $db;
    }

    /** Liste des comptes (table users) : rôle et date de création, avec changement de rôle. */
    public function users(): void
    {
        $rows = $this->db->fetchAll(
            'SELECT id, email, role, created_at FROM users WHERE deleted_at IS NULL ORDER BY role, email'
        );

        $this->app->render('admin/users', $this->auth->view([
            'accounts' => array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $rows),
        ]));
    }

    /**
     * Changement de rôle d'un compte. Un Administrateur ne peut pas changer son
     * propre rôle (évite de se retrouver bloqué hors de /admin par erreur).
     */
    public function changeRole(string $id): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }
        $userId = (int) $id;
        $newRole = (string) ($d->role ?? '');
        if (!in_array($newRole, Auth::ROLES, true)) {
            $this->auth->flash('err', 'Rôle invalide.');
            $this->app->redirect('/admin/comptes');
            return;
        }
        $actor = $this->auth->user();
        if ($actor !== null && (int) $actor['id'] === $userId) {
            $this->auth->flash('err', 'Vous ne pouvez pas changer votre propre rôle.');
            $this->app->redirect('/admin/comptes');
            return;
        }
        $target = $this->db->fetchRow(
            'SELECT id, email, role FROM users WHERE id = ? AND deleted_at IS NULL',
            [$userId]
        );
        if ($target === null) {
            $this->app->halt(404, 'Compte introuvable.');
            return;
        }
        $oldRole = (string) $target['role'];
        if ($oldRole === $newRole) {
            $this->auth->flash('ok', 'Rôle inchangé.');
            $this->app->redirect('/admin/comptes');
            return;
        }
        $this->db->update('users', ['role' => $newRole], 'id = ?', [$userId]);
        AuditLog::record(
            $this->db,
            AuditLog::ROLE_CHANGED,
            'user',
            $userId,
            (string) $target['email'],
            $actor !== null ? (int) $actor['id'] : null,
            $actor['email'] ?? null,
            $oldRole . ' -> ' . $newRole
        );
        $this->auth->flash('ok', 'Rôle mis à jour.');
        $this->app->redirect('/admin/comptes');
    }

    /** Journal des actions sensibles : liste paginée, filtres par action, par utilisateur et par date. */
    public function journal(): void
    {
        $q = $this->app->request()->query;
        $isValidDate = static fn (string $d): bool => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1;

        $actionFilter = (string) ($q->action ?? '');
        $actionFilter = array_key_exists($actionFilter, AuditLog::ACTIONS) ? $actionFilter : ''; // liste blanche
        $userFilter = trim((string) ($q->utilisateur ?? ''));
        $from = trim((string) ($q->du ?? ''));
        $from = $isValidDate($from) ? $from : '';
        $to = trim((string) ($q->au ?? ''));
        $to = $isValidDate($to) ? $to : '';

        $where = '1 = 1';
        $params = [];
        if ($actionFilter !== '') {
            $where .= ' AND action = ?';
            $params[] = $actionFilter;
        }
        if ($userFilter !== '') {
            $where .= " AND (actor_email LIKE ? ESCAPE '\\' OR target_label LIKE ? ESCAPE '\\')";
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $userFilter) . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($from !== '') {
            $where .= ' AND created_at >= ?';
            $params[] = $from . ' 00:00:00';
        }
        if ($to !== '') {
            $where .= ' AND created_at <= ?';
            $params[] = $to . ' 23:59:59';
        }

        $total = (int) $this->db->fetchField("SELECT COUNT(*) FROM audit_log WHERE $where", $params);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = max(1, (int) ($q->page ?? 1));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * self::PER_PAGE;

        $rows = $this->db->fetchAll(
            "SELECT id, action, target_type, target_id, target_label, actor_user_id, actor_email, details, created_at
             FROM audit_log
             WHERE $where
             ORDER BY created_at DESC, id DESC
             LIMIT ? OFFSET ?",
            array_merge($params, [self::PER_PAGE, $offset])
        );

        $this->app->render('admin/journal', $this->auth->view([
            'entries' => array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $rows),
            'actions' => AuditLog::ACTIONS,
            'actionFilter' => $actionFilter,
            'userFilter' => $userFilter,
            'from' => $from,
            'to' => $to,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalCount' => $total,
        ]));
    }
}
