<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use flight\database\SimplePdo;
use flight\Engine;

/** Administration : réservé à l'Administrateur (voir routes / AdminMiddleware). */
class AdminController
{
    private Engine $app;
    private Auth $auth;
    private SimplePdo $db;

    public function __construct(Engine $app, Auth $auth, SimplePdo $db)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->db = $db;
    }

    /** Liste des comptes (table users) : rôle et date de création, lecture seule. */
    public function users(): void
    {
        $rows = $this->db->fetchAll(
            'SELECT id, email, role, created_at FROM users WHERE deleted_at IS NULL ORDER BY role, email'
        );

        $this->app->render('admin/users', $this->auth->view([
            'accounts' => array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $rows),
        ]));
    }
}
