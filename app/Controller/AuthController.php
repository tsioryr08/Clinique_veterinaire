<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use flight\database\SimplePdo;
use flight\Engine;

class AuthController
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

    public function loginForm(): void
    {
        $redirect = self::sanitizeRedirect($this->app->request()->query->redirect ?? null);
        $this->app->render('auth/login', $this->auth->view(['errors' => [], 'old' => [], 'redirect' => $redirect]));
    }

    public function login(): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
        }
        $email = strtolower(trim((string) ($d->email ?? '')));
        $password = (string) ($d->password ?? '');
        $redirect = self::sanitizeRedirect($d->redirect ?? null);

        $row = $this->db->fetchRow(
            'SELECT id, email, password_hash, role FROM users WHERE email = ? AND deleted_at IS NULL',
            [$email]
        );
        // Message neutre : on ne dit pas si c'est l'email ou le mot de passe.
        $hash = $row !== null ? (string) $row['password_hash'] : password_hash('x', PASSWORD_DEFAULT);
        $ok = password_verify($password, $hash) && $row !== null;

        if (!$ok) {
            $this->app->render('auth/login', $this->auth->view([
                'errors' => ['global' => 'Identifiants invalides.'],
                'old' => ['email' => $email],
                'redirect' => $redirect,
            ]));
            return;
        }
        $this->auth->login((int) $row['id'], (string) $row['email'], (string) $row['role']);
        $this->auth->flash('ok', 'Connexion réussie.');
        $this->app->redirect($redirect !== '' ? $redirect : '/');
    }

    /**
     * Ne garde que des chemins internes commençant par un seul "/" : jamais
     * de protocole, d'hôte externe ni de chemin protocole-relatif ("//hôte").
     */
    private static function sanitizeRedirect(mixed $path): string
    {
        $path = trim((string) $path);
        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//')) {
            return '';
        }
        if (str_contains($path, '://') || str_contains($path, '\\')) {
            return '';
        }
        return $path;
    }

    public function registerForm(): void
    {
        $this->app->render('auth/register', $this->auth->view(['errors' => [], 'old' => []]));
    }

    public function register(): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
        }
        $email = strtolower(trim((string) ($d->email ?? '')));
        $password = (string) ($d->password ?? '');
        $confirm = (string) ($d->password_confirm ?? '');

        $errors = [];
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif ($this->db->fetchRow('SELECT id FROM users WHERE email = ?', [$email]) !== null) {
            $errors['email'] = 'Cette adresse est déjà utilisée.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== $confirm) {
            $errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
        }
        if ($errors !== []) {
            $this->app->render('auth/register', $this->auth->view(['errors' => $errors, 'old' => ['email' => $email]]));
            return;
        }

        // Le rôle n'est jamais lu depuis le formulaire : toujours "user".
        $id = (int) $this->db->insert('users', [
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'user',
        ]);
        $this->auth->login($id, $email, 'user');
        $this->auth->flash('ok', 'Compte créé. Renseignez maintenant vos coordonnées.');
        $this->app->redirect('/profil');
    }

    public function logout(): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
        }
        $this->auth->logout();
        $this->app->redirect('/login');
    }
}
