<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use App\Utils\LoginThrottle;
use flight\database\SimplePdo;
use flight\Engine;

class AuthController
{
    /** Durée de vie d'un jeton de réinitialisation de mot de passe. */
    private const RESET_TOKEN_TTL = 1800; // 30 minutes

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

    public function forgotPasswordForm(): void
    {
        $this->app->render('auth/forgot_password', $this->auth->view(['sent' => false, 'token' => null]));
    }

    /**
     * Génère un jeton de réinitialisation à usage unique, stocké haché.
     * Limitation de démonstration (pas d'envoi d'e-mail réel) : le jeton en clair
     * est renvoyé à la vue et journalisé, pour pouvoir tester le flux complet.
     */
    public function forgotPassword(): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
        }
        $email = strtolower(trim((string) ($d->email ?? '')));

        $token = null;
        $row = $email !== '' ? $this->db->fetchRow(
            'SELECT id FROM users WHERE email = ? AND deleted_at IS NULL',
            [$email]
        ) : null;
        if ($row !== null) {
            $userId = (int) $row['id'];
            // Un seul jeton valide à la fois : les précédents, non utilisés, sont invalidés.
            $this->db->runQuery('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL', [$userId]);

            $token = bin2hex(random_bytes(32));
            $this->db->insert('password_resets', [
                'user_id' => $userId,
                'token_hash' => hash('sha256', $token),
                'expires_at' => time() + self::RESET_TOKEN_TTL,
            ]);

            error_log('[DEMO reinitialisation mot de passe] email=' . $email . ' token=' . $token);
        }

        $this->app->render('auth/forgot_password', $this->auth->view(['sent' => true, 'token' => $token]));
    }

    public function resetPasswordForm(): void
    {
        $token = (string) ($this->app->request()->query->token ?? '');
        $this->app->render('auth/reset_password', $this->auth->view([
            'token' => $token,
            'valid' => $this->findResetUserId($token) !== null,
            'errors' => [],
        ]));
    }

    public function resetPassword(): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
        }
        $token = (string) ($d->token ?? '');
        $new = (string) ($d->new_password ?? '');
        $confirm = (string) ($d->new_password_confirm ?? '');

        $userId = $this->findResetUserId($token);
        if ($userId === null) {
            $this->app->render('auth/reset_password', $this->auth->view(['token' => $token, 'valid' => false, 'errors' => []]));
            return;
        }

        $errors = [];
        if (strlen($new) < 8) {
            $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }
        if ($new !== $confirm) {
            $errors['new_password_confirm'] = 'Les mots de passe ne correspondent pas.';
        }
        if ($errors !== []) {
            $this->app->render('auth/reset_password', $this->auth->view(['token' => $token, 'valid' => true, 'errors' => $errors]));
            return;
        }

        $user = $this->db->fetchRow('SELECT email, role FROM users WHERE id = ?', [$userId]);
        $this->db->update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], 'id = ?', [$userId]);
        $this->db->runQuery('UPDATE password_resets SET used_at = ? WHERE token_hash = ?', [date('c'), hash('sha256', $token)]);

        if ($user !== null) {
            // Auth::login() régénère l'identifiant de session (nouveau privilège de fait).
            $this->auth->login($userId, (string) $user['email'], (string) $user['role']);
        }
        $this->auth->flash('ok', 'Mot de passe réinitialisé.');
        $this->app->redirect('/');
    }

    /** Jeton valide, non expiré, non utilisé -> id de l'utilisateur concerné, sinon null. */
    private function findResetUserId(string $token): ?int
    {
        if ($token === '') {
            return null;
        }
        $row = $this->db->fetchRow(
            'SELECT user_id FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?',
            [hash('sha256', $token), time()]
        );
        return $row !== null ? (int) $row['user_id'] : null;
    }
}
