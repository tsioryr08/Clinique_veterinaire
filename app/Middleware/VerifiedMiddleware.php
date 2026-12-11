<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Auth;
use flight\database\SimplePdo;
use flight\Engine;

/**
 * Exige une adresse e-mail vérifiée (users.email_verified_at). Le compte
 * existe et reste utilisable ailleurs ; seules les actions protégées par
 * cette garde sont bloquées. Gestionnaire/Administrateur : jamais concernés.
 */
class VerifiedMiddleware extends AuthMiddleware
{
    private SimplePdo $db;

    public function __construct(Engine $app, Auth $auth, SimplePdo $db)
    {
        parent::__construct($app, $auth);
        $this->db = $db;
    }

    /** @param array<string,mixed> $params */
    public function before(array $params): void
    {
        parent::before($params);
        if ($this->auth->hasRole('manager', 'admin')) {
            return;
        }
        $uid = (int) ($this->auth->user()['id'] ?? 0);
        $row = $this->db->fetchRow('SELECT email_verified_at FROM users WHERE id = ?', [$uid]);
        if ($row === null || $row['email_verified_at'] === null) {
            $this->app->halt(
                403,
                'Veuillez vérifier votre adresse e-mail avant d\'accéder à cette fonctionnalité (voir /verifier-email).'
            );
        }
    }
}
