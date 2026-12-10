<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use App\Utils\LoginThrottle;
use flight\database\SimplePdo;
use flight\Engine;

class AuthController
{
    private Engine $app;
    private Auth $auth;
    private SimplePdo $db;
    private LoginThrottle $throttle;

    public function __construct(Engine $app, Auth $auth, SimplePdo $db, LoginThrottle $throttle)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->db = $db;
        $this->throttle = $throttle;
    }

    public function loginForm(): void
    {
        $this->app->render('auth/login', $this->auth->view(['errors' => [], 'old' => []]));
    }

    public function login(): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
        }
        $email = substr(strtolower(trim((string) ($d->email ?? ''))), 0, 190);
        $password = (string) ($d->password ?? '');
        $ip = (string) ($this->app->request()->ip ?? '');

        // Trop d'échecs récents : on refuse sans même vérifier le mot de passe.
        $wait = $this->throttle->secondsLeft($email, $ip);
        if ($wait > 0) {
            $minutes = (int) ceil($wait / 60);
            $this->app->response()->status(429);
            $this->app->render('auth/login', $this->auth->view([
                'errors' => ['global' => 'Trop de tentatives de connexion. Réessayez dans '
                    . $minutes . ' minute' . ($minutes > 1 ? 's' : '') . '.'],
                'old' => ['email' => $email],
            ]));
            return;
        }

        $row = $this->db->fetchRow(
            'SELECT id, email, password_hash, role FROM users WHERE email = ? AND deleted_at IS NULL',
            [$email]
        );
        // Message neutre : on ne dit pas si c'est l'email ou le mot de passe.
        $hash = $row !== null ? (string) $row['password_hash'] : password_hash('x', PASSWORD_DEFAULT);
        $ok = password_verify($password, $hash) && $row !== null;

        if (!$ok) {
            $this->throttle->recordFailure($email, $ip);
            $this->app->render('auth/login', $this->auth->view([
                'errors' => ['global' => 'Identifiants invalides.'],
                'old' => ['email' => $email],
            ]));
            return;
        }
        $this->throttle->clear($email);
        $this->auth->login((int) $row['id'], (string) $row['email'], (string) $row['role']);
        $this->auth->flash('ok', 'Connexion réussie.');
        $this->app->redirect('/');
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
