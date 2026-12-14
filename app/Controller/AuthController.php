<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use App\Utils\AuditLog;
use App\Utils\LoginThrottle;
use flight\database\SimplePdo;
use flight\Engine;

class AuthController
{
    /** Durée de vie d'un jeton de réinitialisation de mot de passe. */
    private const RESET_TOKEN_TTL = 300; // 5 minutes
    /** Durée de vie d'un jeton de vérification d'adresse e-mail. */
    private const VERIFY_TOKEN_TTL = 86400; // 24 heures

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
            return;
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
            // Jamais le mot de passe saisi : seulement l'adresse tentée et pourquoi ça a échoué,
            // utile pour un admin qui enquête sur une attaque par force brute.
            AuditLog::record(
                $this->db,
                AuditLog::LOGIN_FAILED,
                $row !== null ? 'user' : null,
                $row !== null ? (int) $row['id'] : null,
                $email,
                null,
                null,
                ($row !== null ? 'Mot de passe incorrect' : 'Adresse inconnue') . ' (IP ' . $ip . ')'
            );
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
            return;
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
        $this->createEmailVerificationToken($id, $email);
        $this->auth->login($id, $email, 'user');
        $this->auth->flash(
            'ok',
            'Compte créé. Un lien de vérification a été envoyé à votre adresse (voir /verifier-email). '
                . 'Renseignez maintenant vos coordonnées.'
        );
        $this->app->redirect('/profil');
    }

    public function logout(): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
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
     * Le jeton en clair est transmis à la vue (pour que le bouton de
     * confirmation pointe vers un lien réellement fonctionnel, utile en
     * démonstration), mais la vue ne doit jamais l'afficher en texte lisible
     * à l'écran — seulement dans l'attribut href d'un bouton au texte neutre.
     * Journalisé en plus (limitation de démonstration, pas d'envoi d'e-mail
     * réel). La réponse ('sent' + bouton toujours affiché) est strictement
     * identique que le compte existe ou non, pour ne jamais révéler si une
     * adresse est enregistrée.
     */
    public function forgotPassword(): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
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
            return;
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

    /** Statut de vérification + bouton pour renvoyer le lien si besoin. */
    public function verifyEmailForm(): void
    {
        $user = $this->auth->user();
        $row = $this->db->fetchRow('SELECT email_verified_at FROM users WHERE id = ?', [(int) ($user['id'] ?? 0)]);
        $this->app->render('auth/verify_email', $this->auth->view([
            'verified' => $row !== null && $row['email_verified_at'] !== null,
            'sent' => false,
            'token' => null,
        ]));
    }

    /**
     * Renvoie un lien de vérification pour l'adresse actuelle du compte connecté.
     * Limitation de démonstration (pas d'envoi d'e-mail réel) : le jeton en clair
     * est renvoyé à la vue et journalisé.
     */
    public function resendVerification(): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }
        $user = $this->auth->user();
        $userId = (int) ($user['id'] ?? 0);
        $email = (string) ($user['email'] ?? '');

        $token = $this->createEmailVerificationToken($userId, $email);

        $this->app->render('auth/verify_email', $this->auth->view([
            'verified' => false,
            'sent' => true,
            'token' => $token,
        ]));
    }

    /**
     * Confirme un jeton de vérification : adresse de l'inscription (même adresse
     * que users.email) ou nouvelle adresse demandée via /profil/email. Dans ce
     * second cas, users.email n'est remplacé qu'ici, au moment de la confirmation
     * (l'ancienne adresse reste donc active jusque-là).
     */
    public function confirmEmail(): void
    {
        $token = (string) ($this->app->request()->query->token ?? '');
        $row = $token !== '' ? $this->db->fetchRow(
            'SELECT user_id, email FROM email_verifications
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?',
            [hash('sha256', $token), time()]
        ) : null;

        if ($row === null) {
            $this->auth->flash('err', 'Ce lien de vérification est invalide, expiré ou déjà utilisé.');
            $this->app->redirect('/verifier-email');
            return;
        }

        $userId = (int) $row['user_id'];
        $newEmail = (string) $row['email'];
        $user = $this->db->fetchRow('SELECT email, role FROM users WHERE id = ?', [$userId]);
        if ($user === null) {
            $this->app->halt(404, 'Compte introuvable.');
            return;
        }

        if ($newEmail !== (string) $user['email']) {
            // Changement d'adresse : on revérifie l'unicité au moment de la confirmation
            // (une autre personne aurait pu entre-temps prendre cette adresse).
            $taken = $this->db->fetchRow('SELECT id FROM users WHERE email = ? AND id != ?', [$newEmail, $userId]);
            if ($taken !== null) {
                $this->auth->flash('err', 'Cette adresse est désormais utilisée par un autre compte ; la vérification a échoué.');
                $this->app->redirect('/verifier-email');
                return;
            }
            $this->db->update('users', ['email' => $newEmail, 'email_verified_at' => date('c')], 'id = ?', [$userId]);
        } else {
            $this->db->update('users', ['email_verified_at' => date('c')], 'id = ?', [$userId]);
        }
        $this->db->runQuery('UPDATE email_verifications SET used_at = ? WHERE token_hash = ?', [date('c'), hash('sha256', $token)]);

        // Si la personne est déjà connectée (même compte), on rafraîchit sa session
        // avec la nouvelle adresse (Auth::login() régénère aussi l'identifiant de session).
        $current = $this->auth->user();
        if ($current !== null && (int) $current['id'] === $userId) {
            $this->auth->login($userId, $newEmail, (string) $user['role']);
        }

        $this->auth->flash('ok', 'Adresse e-mail vérifiée.');
        $this->app->redirect($current !== null ? '/profil' : '/login');
    }

    /**
     * Génère et stocke (haché) un jeton de vérification pour $email, et le
     * journalise en clair (limitation de démonstration). Invalide les jetons
     * non utilisés précédents du même compte.
     */
    private function createEmailVerificationToken(int $userId, string $email): string
    {
        $this->db->runQuery('DELETE FROM email_verifications WHERE user_id = ? AND used_at IS NULL', [$userId]);

        $token = bin2hex(random_bytes(32));
        $this->db->insert('email_verifications', [
            'user_id' => $userId,
            'email' => $email,
            'token_hash' => hash('sha256', $token),
            'expires_at' => time() + self::VERIFY_TOKEN_TTL,
        ]);
        error_log('[DEMO verification email] user_id=' . $userId . ' email=' . $email . ' token=' . $token);

        return $token;
    }
}
