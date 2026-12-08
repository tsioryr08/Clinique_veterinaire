<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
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

        $sql = 'SELECT c.id, c.first_name, c.last_name, c.phone, c.address, c.created_at,
                       (SELECT COUNT(*) FROM animals a WHERE a.customer_id = c.id AND a.deleted_at IS NULL) AS nb_animaux
                FROM customers c WHERE c.deleted_at IS NULL';
        $params = [];
        if ($search !== '') {
            $sql .= " AND (c.first_name LIKE ? ESCAPE '\\' OR c.last_name LIKE ? ESCAPE '\\' OR c.phone LIKE ? ESCAPE '\\')";
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $params = [$like, $like, $like];
        }
        $sql .= " ORDER BY $col $dir, c.id ASC";

        $this->app->render('customers/index', $this->auth->view([
            'customers' => $this->db->fetchAll($sql, $params),
            'search' => $search,
            'tri' => array_key_exists($sortKey, self::SORTS) ? $sortKey : 'nom',
            'ordre' => strtolower($dir),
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
        $this->app->render('customers/delete', $this->auth->view(['customer' => $c->getData()]));
    }

    public function delete(string $id): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
        }
        // Suppression logique (traçabilité) ; la suppression définitive est réservée à l'admin (module ultérieur).
        $n = $this->db->update('customers', ['deleted_at' => date('c')], 'id = ? AND deleted_at IS NULL', [(int) $id]);
        if ($n === 0) {
            $this->app->halt(404, 'Client introuvable.');
        }
        $this->auth->flash('ok', 'Client supprimé.');
        $this->app->redirect('/clients');
    }
}
