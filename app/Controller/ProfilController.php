<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use flight\database\SimplePdo;
use flight\Engine;

/** Coordonnées de l'utilisateur connecté (sa propre fiche client uniquement). */
class ProfilController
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

    public function show(): void
    {
        $uid = (int) ($this->auth->user()['id'] ?? 0);
        $row = $this->db->fetchRow(
            'SELECT first_name, last_name, phone, address FROM customers WHERE user_id = ? AND deleted_at IS NULL',
            [$uid]
        );
        $this->app->render('profil/edit', $this->auth->view([
            'errors' => [],
            'old' => $row !== null ? $row->getData() : [],
        ]));
    }

    public function save(): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
        }
        $user = $this->auth->user();
        $uid = (int) ($user['id'] ?? 0);

        $old = [
            'first_name' => trim((string) ($d->first_name ?? '')),
            'last_name' => trim((string) ($d->last_name ?? '')),
            'phone' => trim((string) ($d->phone ?? '')),
            'address' => trim((string) ($d->address ?? '')),
        ];
        $errors = CustomerController::validate($old);
        if ($errors !== []) {
            $this->app->render('profil/edit', $this->auth->view(['errors' => $errors, 'old' => $old]));
            return;
        }

        // La clause user_id = ? garantit qu'on ne modifie QUE sa propre fiche.
        $exists = $this->db->fetchRow('SELECT id FROM customers WHERE user_id = ?', [$uid]);
        if ($exists === null) {
            $this->db->insert('customers', $old + ['user_id' => $uid, 'email' => (string) ($user['email'] ?? '')]);
        } else {
            $this->db->update('customers', $old, 'user_id = ?', [$uid]);
        }
        $this->auth->flash('ok', 'Coordonnées enregistrées.');
        $this->app->redirect('/profil');
    }
}
