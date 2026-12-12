<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use App\Utils\AuditLog;
use flight\database\SimplePdo;
use flight\Engine;

/** Gestion des clients : Gestionnaire / Administrateur uniquement (voir routes). */
class CustomerController
{
    private const SORTS = [
        'nom' => 'c.last_name',
        'prenom' => 'c.first_name',
        'tel' => 'c.phone',
        'animaux' => 'nb_animaux',
        'date' => 'c.created_at',
    ];

    private const PER_PAGE = 10;

    private Engine $app;
    private Auth $auth;
    private SimplePdo $db;

    public function __construct(Engine $app, Auth $auth, SimplePdo $db)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->db = $db;
    }

    /**
     * @param array<string,string> $f
     * @return array<string,string>
     */
    public static function validate(array $f): array
    {
        $e = [];
        if ($f['first_name'] === '' || mb_strlen($f['first_name']) > 80) {
            $e['first_name'] = 'Prénom obligatoire (80 caractères max).';
        }
        if ($f['last_name'] === '' || mb_strlen($f['last_name']) > 80) {
            $e['last_name'] = 'Nom obligatoire (80 caractères max).';
        }
        if (preg_match('/^[0-9 +()-]{6,20}$/', $f['phone']) !== 1) {
            $e['phone'] = 'Téléphone invalide (chiffres, espaces, +, -).';
        }
        if (mb_strlen($f['address']) > 200) {
            $e['address'] = 'Adresse trop longue (200 max).';
        }
        return $e;
    }

    public function index(): void
    {
        $q = $this->app->request()->query;
        $search = trim((string) ($q->q ?? ''));
        $sortKey = (string) ($q->tri ?? 'nom');
        $col = self::SORTS[$sortKey] ?? self::SORTS['nom']; // liste blanche : jamais d'entrée brute dans le SQL
        $dir = ((string) ($q->ordre ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $tri = array_key_exists($sortKey, self::SORTS) ? $sortKey : 'nom';
        $ordre = strtolower($dir);

        $where = 'c.deleted_at IS NULL';
        $params = [];
        if ($search !== '') {
            $where .= " AND (c.first_name LIKE ? ESCAPE '\\' OR c.last_name LIKE ? ESCAPE '\\' OR c.phone LIKE ? ESCAPE '\\')";
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $params = [$like, $like, $like];
        }

        // Même filtre pour le COUNT que pour la page affichée : la pagination reste cohérente avec la recherche.
        $total = (int) $this->db->fetchField("SELECT COUNT(*) FROM customers c WHERE $where", $params);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = max(1, (int) ($q->page ?? 1)); // page absente/invalide (0, négative, non numérique) => 1
        $page = min($page, $totalPages); // page trop grande => dernière page, jamais d'erreur
        $offset = ($page - 1) * self::PER_PAGE;

        $sql = "SELECT c.id, c.first_name, c.last_name, c.phone, c.address, c.created_at,
                       (SELECT COUNT(*) FROM animals a WHERE a.customer_id = c.id AND a.deleted_at IS NULL) AS nb_animaux
                FROM customers c WHERE $where
                ORDER BY $col $dir, c.id ASC
                LIMIT ? OFFSET ?";
        $rows = $this->db->fetchAll($sql, array_merge($params, [self::PER_PAGE, $offset]));

        $this->app->render('customers/index', $this->auth->view([
            'customers' => array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $rows),
            'search' => $search,
            'tri' => $tri,
            'ordre' => $ordre,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalCount' => $total,
        ]));
    }

    public function createForm(): void
    {
        $this->app->render('customers/form', $this->auth->view(['errors' => [], 'old' => []]));
    }

    public function store(): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }
        $f = [
            'first_name' => trim((string) ($d->first_name ?? '')),
            'last_name' => trim((string) ($d->last_name ?? '')),
            'phone' => trim((string) ($d->phone ?? '')),
            'address' => trim((string) ($d->address ?? '')),
        ];
        $errors = self::validate($f);
        if ($errors !== []) {
            $this->app->render('customers/form', $this->auth->view(['errors' => $errors, 'old' => $f]));
            return;
        }
        $this->db->insert('customers', $f);
        $this->auth->flash('ok', 'Client créé.');
        $this->app->redirect('/clients');
    }

    /** Détail d'un client : coordonnées, animaux, historique des commandes. Gestionnaire/Admin (voir routes). */
    public function show(string $id): void
    {
        $customerId = (int) $id;
        $customer = $this->db->fetchRow(
            'SELECT id, first_name, last_name, email, phone, address, created_at
             FROM customers WHERE id = ? AND deleted_at IS NULL',
            [$customerId]
        );
        if ($customer === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $animals = $this->db->fetchAll(
            'SELECT id, name, species, breed, birth_date FROM animals
             WHERE customer_id = ? AND deleted_at IS NULL ORDER BY name',
            [$customerId]
        );
        $orders = $this->db->fetchAll(
            'SELECT o.id, o.created_at, a.starts_at, a.status, a.payment_status,
                    COALESCE(SUM(ol.unit_price * ol.quantity), 0) AS total_amount,
                    GROUP_CONCAT(ol.service_name) AS service_names
             FROM orders o
             LEFT JOIN order_appointments a ON a.order_id = o.id
             LEFT JOIN order_lines ol ON ol.order_id = o.id
             WHERE o.customer_id = ? AND o.deleted_at IS NULL
             GROUP BY o.id, o.created_at, a.starts_at, a.status, a.payment_status
             ORDER BY COALESCE(a.starts_at, o.created_at) DESC',
            [$customerId]
        );

        $this->app->render('customers/show', $this->auth->view([
            'customer' => $customer->getData(),
            'animals' => array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $animals),
            'orders' => array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $orders),
        ]));
    }

    public function confirmDelete(string $id): void
    {
        $c = $this->db->fetchRow(
            'SELECT id, first_name, last_name FROM customers WHERE id = ? AND deleted_at IS NULL',
            [(int) $id]
        );
        if ($c === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }
        $this->app->render('customers/delete', $this->auth->view([
            'customer' => $c->getData(),
            'blocked' => $this->hasLinkedRecords((int) $id),
        ]));
    }

    public function delete(string $id): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }
        $customerId = (int) $id;
        // Revérifié côté serveur même si la vue masque déjà le bouton : jamais de confiance dans le client.
        if ($this->hasLinkedRecords($customerId)) {
            $this->auth->flash('err', 'Ce client a des animaux ou des commandes enregistrées, il ne peut pas être supprimé.');
            $this->app->redirect('/clients');
            return;
        }
        $before = $this->db->fetchRow('SELECT first_name, last_name FROM customers WHERE id = ?', [$customerId]);
        // Suppression logique (traçabilité) ; la suppression définitive se fait depuis la corbeille (Admin).
        $n = $this->db->update('customers', ['deleted_at' => date('c')], 'id = ? AND deleted_at IS NULL', [$customerId]);
        if ($n === 0) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }
        $actor = $this->auth->user();
        AuditLog::record(
            $this->db,
            AuditLog::CUSTOMER_SOFT_DELETED,
            'customer',
            $customerId,
            $before !== null ? $before['first_name'] . ' ' . $before['last_name'] : null,
            $actor !== null ? (int) $actor['id'] : null,
            $actor['email'] ?? null
        );
        $this->auth->flash('ok', 'Client supprimé.');
        $this->app->redirect('/clients');
    }

    /** Animaux (table animals) ou commandes (table orders) non supprimés, liés à ce client. */
    private function hasLinkedRecords(int $customerId): bool
    {
        $animals = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM animals WHERE customer_id = ? AND deleted_at IS NULL',
            [$customerId]
        );
        if ($animals > 0) {
            return true;
        }
        $orders = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM orders WHERE customer_id = ? AND deleted_at IS NULL',
            [$customerId]
        );
        return $orders > 0;
    }
}
