<?php

declare(strict_types=1);

namespace App\Middleware;

/** Réservé au Gestionnaire (et à l'Administrateur). Sinon 403. Défaut = refus. */
class ManagerMiddleware extends AuthMiddleware
{
    /** @param array<string,mixed> $params */
    public function before(array $params): void
    {
        parent::before($params);
        if (!$this->auth->hasRole('manager', 'admin')) {
            $this->app->halt(403, 'Accès interdit : droits insuffisants.');
        }
    }
}
