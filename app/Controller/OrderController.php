<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use App\Utils\AuditLog;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;

/** Appointment history and manager actions. */
class OrderController
{
    private const PER_PAGE = 10;

    private const SORTS = [
        'date' => 'a.starts_at',
        'client' => 'c.last_name',
        'animal' => 'an.name',
        'statut' => 'a.status',
        'total' => 'total_amount',
    ];

    private Engine $app;
    private Auth $auth;
    private SimplePdo $db;

    public function __construct(Engine $app, Auth $auth, SimplePdo $db)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->db = $db;
    }

    public function index(): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $this->app->redirect('/login?redirect=' . rawurlencode('/commandes'));
            return;
        }
        $query = $this->app->request()->query;
        $errors = [];
        $rawSearch = trim($this->queryString($query, 'q'));
        if (mb_strlen($rawSearch) > 100) {
            $errors['q'] = 'La recherche est limitée à 100 caractères.';
        }
        $search = mb_substr($rawSearch, 0, 100);
        $rawStatus = $this->queryString($query, 'statut');
        $status = $rawStatus;
        if (!in_array($status, ['active', 'draft', 'validated', 'delivered', 'cancelled', 'retard'], true)) {
            $status = '';
            if ($rawStatus !== '') {
                $errors['statut'] = 'Statut de filtre invalide.';
            }
        }
        $paymentStatus = $this->queryString($query, 'paiement');
        if (!in_array($paymentStatus, ['', 'unpaid', 'paid'], true)) {
            $paymentStatus = '';
            $errors['paiement'] = 'État de paiement invalide.';
        }
        $rawFrom = $this->queryString($query, 'du');
        $rawTo = $this->queryString($query, 'au');
        $from = $this->validDate($rawFrom);
        $to = $this->validDate($rawTo);
        if ($rawFrom !== '' && $from === '') {
            $errors['du'] = 'Date de début invalide.';
        }
        if ($rawTo !== '' && $to === '') {
            $errors['au'] = 'Date de fin invalide.';
        }
        $filterFrom = $from;
        $filterTo = $to;
        if ($from !== '' && $to !== '' && $from > $to) {
            $errors['du'] = 'La date de début doit précéder la date de fin.';
            $from = '';
            $to = '';
        }
        $category = trim($this->queryString($query, 'categorie'));
        if (preg_match('/^[a-z0-9-]{1,120}$/', $category) !== 1) {
            $category = '';
            if ($this->queryString($query, 'categorie') !== '') {
                $errors['categorie'] = 'Catégorie de filtre invalide.';
            }
        }
        $sortKey = $this->queryString($query, 'tri', 'date');
        $sortColumn = self::SORTS[$sortKey] ?? self::SORTS['date'];
        if (!array_key_exists($sortKey, self::SORTS) && $sortKey !== '') {
            $errors['tri'] = 'Tri invalide ; le tri par date est appliqué.';
        }
        $sortKey = array_key_exists($sortKey, self::SORTS) ? $sortKey : 'date';
        $rawDirection = strtolower($this->queryString($query, 'ordre', 'desc'));
        $direction = $rawDirection === 'asc' ? 'ASC' : 'DESC';
        if (!in_array($rawDirection, ['asc', 'desc'], true)) {
            $errors['ordre'] = 'Ordre de tri invalide ; le tri décroissant est appliqué.';
        }
        $order = strtolower($direction);

        $where = ['o.deleted_at IS NULL', 'c.deleted_at IS NULL'];
        $params = [];
        if (!in_array($user['role'], ['manager', 'admin'], true)) {
            $where[] = 'c.user_id = ?';
            $params[] = (int) $user['id'];
        }
        if ($status === 'active') {
            $where[] = "a.status <> 'cancelled'";
        } elseif ($status === 'retard') {
            // Rendez-vous passé dont le statut n'est ni "delivered" ni "cancelled"
            // (voir DashboardController, même critère pour l'alerte "commandes en retard").
            $where[] = "a.starts_at < ? AND a.status NOT IN ('delivered', 'cancelled')";
            $params[] = date('Y-m-d H:i:s');
        } elseif ($status !== '') {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }
        if ($paymentStatus !== '') {
            $where[] = 'a.payment_status = ?';
            $params[] = $paymentStatus;
        }
        if ($from !== '') {
            $where[] = 'a.starts_at >= ?';
            $params[] = $from . ' 00:00:00';
        }
        if ($to !== '') {
            $until = DateTimeImmutable::createFromFormat('!Y-m-d', $to);
            if ($until !== false) {
                $where[] = 'a.starts_at < ?';
                $params[] = $until->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
            }
        }
        if ($category !== '') {
            $where[] = 'EXISTS (
                SELECT 1 FROM order_lines ol
                JOIN service_category_links scl ON scl.service_id = ol.service_id
                JOIN service_categories sc ON sc.id = scl.category_id
                WHERE ol.order_id = o.id AND sc.slug = ? AND sc.is_active = 1 AND sc.deleted_at IS NULL
            )';
            $params[] = $category;
        }
        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $where[] = "(c.first_name LIKE ? ESCAPE '\\' OR c.last_name LIKE ? ESCAPE '\\'
                         OR an.name LIKE ? ESCAPE '\\'
                         OR EXISTS (SELECT 1 FROM order_lines ol WHERE ol.order_id = o.id AND ol.service_name LIKE ? ESCAPE '\\'))";
            array_push($params, $like, $like, $like, $like);
        }
        $fromSql = 'FROM orders o
                    JOIN customers c ON c.id = o.customer_id
                    JOIN order_appointments a ON a.order_id = o.id
                    JOIN animals an ON an.id = a.animal_id';
        $whereSql = implode(' AND ', $where);
        $totalCount = (int) $this->db->fetchField(
            "SELECT COUNT(DISTINCT o.id) {$fromSql} WHERE {$whereSql}",
            $params
        );
        $filteredRevenue = (int) $this->db->fetchField(
            "SELECT COALESCE(SUM(CASE WHEN a.payment_status = 'paid' AND a.status <> 'cancelled'
                                      THEN ol.unit_price * ol.quantity ELSE 0 END), 0)
             {$fromSql}
             LEFT JOIN order_lines ol ON ol.order_id = o.id
             WHERE {$whereSql}",
            $params
        );
        $totalPages = max(1, (int) ceil($totalCount / self::PER_PAGE));
        $rawPage = $this->queryString($query, 'page', '1');
        $pageValue = filter_var($rawPage, FILTER_VALIDATE_INT);
        if ($pageValue === false || $pageValue < 1) {
            $errors['page'] = 'Page invalide ; la première page est affichée.';
        }
        $page = max(1, $pageValue === false ? 1 : $pageValue);
        $page = min($page, $totalPages);
        $offset = ($page - 1) * self::PER_PAGE;

        $rows = $this->db->fetchAll(
            "SELECT o.id, o.created_at, c.first_name, c.last_name, an.name AS animal_name,
                    a.starts_at, a.ends_at, a.status, a.payment_status,
                    COALESCE(SUM(ol.unit_price * ol.quantity), 0) AS total_amount,
                    GROUP_CONCAT(ol.service_name) AS service_names
             {$fromSql}
             LEFT JOIN order_lines ol ON ol.order_id = o.id
             WHERE {$whereSql}
             GROUP BY o.id, o.created_at, c.first_name, c.last_name, an.name,
                      a.starts_at, a.ends_at, a.status, a.payment_status
             ORDER BY {$sortColumn} {$direction}, o.id DESC
             LIMIT ? OFFSET ?",
            array_merge($params, [self::PER_PAGE, $offset])
        );
        $categories = ServiceController::activeCategories($this->db);

        $this->app->render('orders/index', $this->auth->view([
            'orders' => array_map(static fn ($row) => is_array($row) ? $row : $row->getData(), $rows),
            'categories' => $categories,
            'errors' => $errors,
            'search' => $search,
            'status' => $status,
            'paymentStatus' => $paymentStatus,
            'from' => $filterFrom,
            'to' => $filterTo,
            'category' => $category,
            'tri' => $sortKey,
            'ordre' => $order,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalCount' => $totalCount,
            'filteredRevenue' => $filteredRevenue,
            'isManager' => in_array($user['role'], ['manager', 'admin'], true),
        ]));
    }

    public function show(string $id): void
    {
        $user = $this->auth->user();
        if ($user === null) {
            $this->app->redirect('/login?redirect=' . rawurlencode('/commandes/' . (int) $id));
            return;
        }
        $where = 'o.id = ? AND o.deleted_at IS NULL AND c.deleted_at IS NULL';
        $params = [(int) $id];
        $isManager = in_array($user['role'], ['manager', 'admin'], true);
        if (!$isManager) {
            $where .= ' AND c.user_id = ?';
            $params[] = (int) $user['id'];
        }
        $row = $this->db->fetchRow(
            "SELECT o.id, o.customer_id, o.created_at, c.first_name, c.last_name, c.phone,
                    an.id AS animal_id, an.name AS animal_name, an.species,
                    a.starts_at, a.ends_at, a.status, a.payment_method, a.payment_status,
                    u.email AS created_by_email,
                    COALESCE(SUM(ol.unit_price * ol.quantity), 0) AS total_amount
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             JOIN order_appointments a ON a.order_id = o.id
             JOIN animals an ON an.id = a.animal_id
             JOIN users u ON u.id = a.created_by
             LEFT JOIN order_lines ol ON ol.order_id = o.id
             WHERE {$where}
             GROUP BY o.id, o.customer_id, o.created_at, c.first_name, c.last_name, c.phone,
                      an.id, an.name, an.species, a.starts_at, a.ends_at, a.status,
                      a.payment_method, a.payment_status, u.email",
            $params
        );
        if ($row === null) {
            $this->app->halt(404, 'Rendez-vous introuvable.');
            return;
        }
        $lines = $this->db->fetchAll(
            'SELECT service_name, option_label, unit_price, duration_minutes, quantity
             FROM order_lines WHERE order_id = ? ORDER BY id',
            [(int) $id]
        );
        $statusHistory = $this->db->fetchAll(
            'SELECT h.old_status, h.new_status, h.changed_at, u.email AS changed_by_email
             FROM order_status_history h
             LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.order_id = ?
             ORDER BY h.changed_at ASC, h.id ASC',
            [(int) $id]
        );
        $this->app->render('orders/show', $this->auth->view([
            'order' => $row->getData(),
            'lines' => array_map(static fn ($line) => is_array($line) ? $line : $line->getData(), $lines),
            'statusHistory' => array_map(static fn ($h) => is_array($h) ? $h : $h->getData(), $statusHistory),
            'isManager' => $isManager,
        ]));
    }

    public function updateStatus(string $id): void
    {
        if (!$this->requireManager()) {
            return;
        }
        $data = $this->app->request()->data;
        if (!$this->auth->validCsrf($data->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }
        $next = $this->queryString($data, 'status');
        $order = $this->findForManager((int) $id);
        if ($order === null) {
            $this->app->halt(404, 'Rendez-vous introuvable.');
            return;
        }
        $allowed = [
            'draft' => ['validated', 'cancelled'],
            'validated' => ['delivered', 'cancelled'],
            'delivered' => [],
            'cancelled' => [],
        ];
        $current = (string) $order['status'];
        if (!in_array($next, $allowed[$current] ?? [], true)) {
            $this->auth->flash('err', 'Ce changement de statut n’est pas autorisé.');
            $this->app->redirect('/commandes/' . (int) $id);
            return;
        }
        $this->db->update('order_appointments', [
            'status' => $next,
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'order_id = ?', [(int) $id]);

        $actor = $this->auth->user();
        $actorId = $actor !== null ? (int) $actor['id'] : null;
        $this->db->insert('order_status_history', [
            'order_id' => (int) $id,
            'old_status' => $current,
            'new_status' => $next,
            'changed_by' => $actorId,
        ]);
        AuditLog::record(
            $this->db,
            AuditLog::ORDER_STATUS_CHANGED,
            'order',
            (int) $id,
            null,
            $actorId,
            $actor['email'] ?? null,
            $current . ' -> ' . $next
        );

        $this->auth->flash('ok', 'Statut du rendez-vous mis à jour.');
        $this->app->redirect('/commandes/' . (int) $id);
    }

    public function updatePayment(string $id): void
    {
        if (!$this->requireManager()) {
            return;
        }
        $data = $this->app->request()->data;
        if (!$this->auth->validCsrf($data->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }
        $paymentStatus = $this->queryString($data, 'payment_status');
        if (!in_array($paymentStatus, ['unpaid', 'paid'], true) || $this->findForManager((int) $id) === null) {
            $this->app->halt(400, 'État de paiement invalide.');
            return;
        }
        $this->db->update('order_appointments', [
            'payment_status' => $paymentStatus,
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'order_id = ?', [(int) $id]);
        $this->auth->flash('ok', 'Paiement mis à jour.');
        $this->app->redirect('/commandes/' . (int) $id);
    }

    public function softDelete(string $id): void
    {
        if (!$this->requireManager()) {
            return;
        }
        $data = $this->app->request()->data;
        if (!$this->auth->validCsrf($data->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }
        if ($this->findForManager((int) $id) === null) {
            $this->app->halt(404, 'Rendez-vous introuvable.');
            return;
        }
        $label = $this->db->fetchRow(
            'SELECT c.first_name, c.last_name, an.name AS animal_name
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             JOIN order_appointments a ON a.order_id = o.id
             JOIN animals an ON an.id = a.animal_id
             WHERE o.id = ?',
            [(int) $id]
        );
        $this->db->update('orders', ['deleted_at' => date('c')], 'id = ? AND deleted_at IS NULL', [(int) $id]);
        $actor = $this->auth->user();
        AuditLog::record(
            $this->db,
            AuditLog::ORDER_SOFT_DELETED,
            'order',
            (int) $id,
            $label !== null ? $label['first_name'] . ' ' . $label['last_name'] . ' / ' . $label['animal_name'] : null,
            $actor !== null ? (int) $actor['id'] : null,
            $actor['email'] ?? null
        );
        $this->auth->flash('ok', 'Rendez-vous archivé. Son historique est conservé.');
        $this->app->redirect('/commandes');
    }

    private function requireManager(): bool
    {
        if (!$this->auth->hasRole('manager', 'admin')) {
            $this->app->halt(403, 'Accès interdit : droits insuffisants.');
            return false;
        }
        return true;
    }

    /** @return array<string,mixed>|null */
    private function findForManager(int $id): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT a.order_id, a.status FROM order_appointments a
             JOIN orders o ON o.id = a.order_id
             WHERE a.order_id = ? AND o.deleted_at IS NULL',
            [$id]
        );
        return $row !== null ? $row->getData() : null;
    }

    private function validDate(string $date): string
    {
        if ($date === '') {
            return '';
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date ? $date : '';
    }

    private function queryString(object $query, string $key, string $default = ''): string
    {
        $value = $query->{$key} ?? $default;
        return is_scalar($value) ? (string) $value : $default;
    }
}
