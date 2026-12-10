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

    public function passwordForm(): void
    {
        $this->app->render('profil/password', $this->auth->view(['errors' => []]));
    }

    public function updatePassword(): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
        }
        $user = $this->auth->user();
        $uid = (int) ($user['id'] ?? 0);

        // Seuls ces trois champs sont lus : un "role" ou "id" envoyé en plus est ignoré.
        $current = (string) ($d->current_password ?? '');
        $new = (string) ($d->new_password ?? '');
        $confirm = (string) ($d->new_password_confirm ?? '');

        $row = $this->db->fetchRow('SELECT password_hash FROM users WHERE id = ?', [$uid]);
        $hash = $row !== null ? (string) $row['password_hash'] : password_hash('x', PASSWORD_DEFAULT);

        $errors = [];
        if ($row === null || !password_verify($current, $hash)) {
            $errors['current_password'] = 'Ancien mot de passe incorrect.';
        }
        if (strlen($new) < 8) {
            $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }
        if ($new !== $confirm) {
            $errors['new_password_confirm'] = 'Les mots de passe ne correspondent pas.';
        }
        if ($errors !== []) {
            $this->app->render('profil/password', $this->auth->view(['errors' => $errors]));
            return;
        }

        $this->db->update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], 'id = ?', [$uid]);
        // Auth::login() régénère l'identifiant de session (nouveau privilège de fait).
        $this->auth->login($uid, (string) ($user['email'] ?? ''), (string) ($user['role'] ?? 'user'));
        $this->auth->flash('ok', 'Mot de passe modifié.');
        $this->app->redirect('/profil');
    }
}
