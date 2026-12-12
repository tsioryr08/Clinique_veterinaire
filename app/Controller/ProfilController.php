<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use App\Utils\Translator;
use flight\database\SimplePdo;
use flight\Engine;

/** Coordonnées de l'utilisateur connecté (sa propre fiche client uniquement). */
class ProfilController
{
    /** Durée de vie d'un jeton de vérification d'adresse e-mail. */
    private const VERIFY_TOKEN_TTL = 86400; // 24 heures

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
            return;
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
            return;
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

    /**
     * Demande de changement d'adresse e-mail : ne modifie PAS users.email ici.
     * Un jeton est envoyé à la NOUVELLE adresse ; l'ancienne reste active tant
     * que ce jeton n'a pas été confirmé (voir AuthController::confirmEmail()).
     * Limitation de démonstration (pas d'envoi d'e-mail réel) : le jeton en
     * clair est renvoyé à la vue et journalisé.
     */
    public function changeEmail(): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }
        $user = $this->auth->user();
        $uid = (int) ($user['id'] ?? 0);
        $newEmail = strtolower(trim((string) ($d->new_email ?? '')));

        $errors = [];
        if (filter_var($newEmail, FILTER_VALIDATE_EMAIL) === false) {
            $errors['new_email'] = 'Adresse e-mail invalide.';
        } elseif ($newEmail === strtolower((string) ($user['email'] ?? ''))) {
            $errors['new_email'] = 'C\'est déjà votre adresse actuelle.';
        } elseif ($this->db->fetchRow('SELECT id FROM users WHERE email = ?', [$newEmail]) !== null) {
            $errors['new_email'] = 'Cette adresse est déjà utilisée par un autre compte.';
        }

        $customer = $this->db->fetchRow(
            'SELECT first_name, last_name, phone, address FROM customers WHERE user_id = ? AND deleted_at IS NULL',
            [$uid]
        );
        $old = $customer !== null ? $customer->getData() : [];

        if ($errors !== []) {
            $this->app->render('profil/edit', $this->auth->view([
                'errors' => $errors,
                'old' => $old,
                'emailErrors' => $errors,
                'emailToken' => null,
            ]));
            return;
        }

        $this->db->runQuery('DELETE FROM email_verifications WHERE user_id = ? AND used_at IS NULL', [$uid]);
        $token = bin2hex(random_bytes(32));
        $this->db->insert('email_verifications', [
            'user_id' => $uid,
            'email' => $newEmail,
            'token_hash' => hash('sha256', $token),
            'expires_at' => time() + self::VERIFY_TOKEN_TTL,
        ]);
        error_log('[DEMO changement email] user_id=' . $uid . ' nouvelle_adresse=' . $newEmail . ' token=' . $token);

        $this->app->render('profil/edit', $this->auth->view([
            'errors' => [],
            'old' => $old,
            'emailErrors' => [],
            'emailToken' => $token,
            'newEmail' => $newEmail,
        ]));
    }

    /**
     * Préférences utilisateur (langue, notifications) : voir
     * schema/04_user_preferences.sql et Auth::view() (qui les relit à
     * chaque page pour activer la bonne langue).
     */
    public function preferences(): void
    {
        $uid = (int) ($this->auth->user()['id'] ?? 0);
        $row = $this->db->fetchRow(
            'SELECT locale, notifications_enabled FROM user_preferences WHERE user_id = ?',
            [$uid]
        );
        $data = $row !== null ? $row->getData() : [];

        $this->app->render('profil/preferences', $this->auth->view([
            'errors' => [],
            'selectedLocale' => Translator::normalize((string) ($data['locale'] ?? Translator::DEFAULT_LOCALE)),
            'notificationsChecked' => $row === null ? true : (bool) $data['notifications_enabled'],
        ]));
    }

    public function savePreferences(): void
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }
        $uid = (int) ($this->auth->user()['id'] ?? 0);

        $locale = (string) ($d->locale ?? '');
        $errors = [];
        if (!array_key_exists($locale, Translator::LOCALES)) {
            $errors['locale'] = 'Langue invalide.';
        }
        // Case cochée => champ présent dans le POST ; décochée => absent.
        $notificationsEnabled = isset($d->notifications_enabled);

        if ($errors !== []) {
            $this->app->render('profil/preferences', $this->auth->view([
                'errors' => $errors,
                'selectedLocale' => Translator::DEFAULT_LOCALE,
                'notificationsChecked' => $notificationsEnabled,
            ]));
            return;
        }

        $values = [
            'locale' => $locale,
            'notifications_enabled' => $notificationsEnabled ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $exists = $this->db->fetchRow('SELECT user_id FROM user_preferences WHERE user_id = ?', [$uid]);
        if ($exists === null) {
            $this->db->insert('user_preferences', $values + ['user_id' => $uid]);
        } else {
            $this->db->update('user_preferences', $values, 'user_id = ?', [$uid]);
        }

        $this->auth->flash('ok', 'Préférences enregistrées.');
        $this->app->redirect('/profil/preferences');
    }
}
