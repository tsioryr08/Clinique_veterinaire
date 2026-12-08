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
        /** @var array{id:int,email:string,role:string}|null $u */
        $u = $this->session->get('auth_user');
        return is_array($u) ? $u : null;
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
        /** @var array{type:string,message:string}|null $f */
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
