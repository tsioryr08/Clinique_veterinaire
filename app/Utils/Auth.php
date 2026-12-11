<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Authentification par session : utilisateur courant, rôles, flash, CSRF.
 */
class Auth
{
    public const ROLES = ['user', 'manager', 'admin'];

    /** Déconnexion après 30 minutes sans activité. */
    public const IDLE_TIMEOUT = 300;
    /** Déconnexion forcée après 8 heures, même en cas d'activité. */
    public const ABSOLUTE_TIMEOUT = 28800;
    /** Mise à jour de l'horodatage d'activité au plus une fois par minute (évite une écriture par requête). */
    private const TOUCH_INTERVAL = 60;

    private Session $session;
    private Config $config;
    private Engine $app;
    private SimplePdo $db;

    public function __construct(Session $session, Config $config, Engine $app, SimplePdo $db)
    {
        $this->session = $session;
        $this->config = $config;
        $this->app = $app;
        $this->db = $db;
    }

    /** @return array{id:int,email:string,role:string}|null */
    public function user(): ?array
    {
        $u = $this->session->get('auth_user');
        if (!is_array($u)) {
            return null;
        }

        $now = time();
        $start = (int) $this->session->get('auth_start', 0);
        $last = (int) $this->session->get('auth_last', 0);
        // Pas d'horodatage (ancienne session) ou délai dépassé : session expirée.
        if ($start === 0 || $last === 0
            || ($now - $last) > self::IDLE_TIMEOUT
            || ($now - $start) > self::ABSOLUTE_TIMEOUT
        ) {
            $this->expire();
            return null;
        }
        if (($now - $last) >= self::TOUCH_INTERVAL) {
            $this->session->set('auth_last', $now);
        }
        return $u;
    }

    private function expire(): void
    {
        $this->session->delete('auth_user');
        $this->session->delete('auth_start');
        $this->session->delete('auth_last');
        $this->session->regenerate(true);
        $this->flash('err', 'Votre session a expiré. Veuillez vous reconnecter.');
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function hasRole(string ...$roles): bool
    {
        $u = $this->user();
        return $u !== null && in_array($u['role'], $roles, true);
    }

    public function login(int $id, string $email, string $role): void
    {
        $this->session->regenerate(true); // nouvel identifiant après changement de privilège
        $this->session->set('auth_user', ['id' => $id, 'email' => $email, 'role' => $role]);
        $now = time();
        $this->session->set('auth_start', $now);
        $this->session->set('auth_last', $now);
    }

    public function logout(): void
    {
        $this->session->clear();
        $this->session->regenerate(true);
    }

    public function csrf(): string
    {
        $t = $this->session->get('csrf');
        if (!is_string($t) || $t === '') {
            $t = bin2hex(random_bytes(32));
            $this->session->set('csrf', $t);
        }
        return $t;
    }

    public function validCsrf(mixed $token): bool
    {
        $t = $this->session->get('csrf');
        return is_string($t) && is_string($token) && $token !== '' && hash_equals($t, $token);
    }

    public function flash(string $type, string $message): void
    {
        $this->session->set('flash', ['type' => $type, 'message' => $message]);
    }

    /** @return array{type:string,message:string}|null */
    public function pullFlash(): ?array
    {
        $f = $this->session->get('flash');
        $this->session->delete('flash');
        return is_array($f) ? $f : null;
    }

    /**
     * Données communes à toutes les vues.
     *
     * Active aussi le dictionnaire de libellés (App\Utils\Translator) selon
     * la préférence de langue de l'utilisateur connecté, pour que t() et
     * $locale soient prêts dès que layout.php s'exécute — sans que chaque
     * contrôleur n'ait à y penser.
     *
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function view(array $data = []): array
    {
        [$locale, $notificationsEnabled] = $this->preferences();
        Translator::activate($locale);

        return $data + [
            'user' => $this->user(),
            'csrf' => $this->csrf(),
            'flash' => $this->pullFlash(),
            'clinic_name' => 'Clinique vétérinaire', // nom provisoire, à remplacer ici
            'base_url' => $this->config->baseUrl(),
            'csp_nonce' => (string) $this->app->get('csp_nonce'),
            'locale' => $locale,
            'notificationsEnabled' => $notificationsEnabled,
        ];
    }

    /**
     * Préférences de l'utilisateur connecté : lues en base à chaque rendu de
     * page (coût négligeable, une seule ligne par clé primaire) pour que le
     * choix retrouve l'utilisateur après une déconnexion/reconnexion, y
     * compris depuis un autre navigateur ou un autre appareil — pas de
     * cookie ni de session pour stocker ce choix. Valeurs par défaut
     * (français, notifications activées) tant qu'aucune ligne n'existe
     * encore pour cet utilisateur (voir schema/04_user_preferences.sql).
     *
     * @return array{0:string,1:bool}
     */
    private function preferences(): array
    {
        $user = $this->user();
        if ($user === null) {
            return [Translator::DEFAULT_LOCALE, true];
        }

        $row = $this->db->fetchRow(
            'SELECT locale, notifications_enabled FROM user_preferences WHERE user_id = ?',
            [$user['id']]
        );
        if ($row === null) {
            return [Translator::DEFAULT_LOCALE, true];
        }

        $data = $row->getData();
        return [Translator::normalize((string) $data['locale']), (bool) $data['notifications_enabled']];
    }
}
