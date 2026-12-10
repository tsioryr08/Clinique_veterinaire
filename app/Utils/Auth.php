<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Engine;
use flight\Session;

/**
 * Authentification par session : utilisateur courant, rôles, flash, CSRF.
 */
class Auth
{
    public const ROLES = ['user', 'manager', 'admin'];

    /** Déconnexion après 30 minutes sans activité. */
    public const IDLE_TIMEOUT = 1800;
    /** Déconnexion forcée après 8 heures, même en cas d'activité. */
    public const ABSOLUTE_TIMEOUT = 28800;
    /** Mise à jour de l'horodatage d'activité au plus une fois par minute (évite une écriture par requête). */
    private const TOUCH_INTERVAL = 60;

    private Session $session;
    private Config $config;
    private Engine $app;

    public function __construct(Session $session, Config $config, Engine $app)
    {
        $this->session = $session;
        $this->config = $config;
        $this->app = $app;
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
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function view(array $data = []): array
    {
        return $data + [
            'user' => $this->user(),
            'csrf' => $this->csrf(),
            'flash' => $this->pullFlash(),
            'clinic_name' => 'Clinique vétérinaire', // nom provisoire, à remplacer ici
            'base_url' => $this->config->baseUrl(),
            'csp_nonce' => (string) $this->app->get('csp_nonce'),
        ];
    }
}
