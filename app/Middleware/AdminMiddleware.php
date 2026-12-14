<?php

declare(strict_types=1);

namespace App\Middleware;

/** Réservé à l'Administrateur. Sinon 403. Défaut = refus. */
class AdminMiddleware extends AuthMiddleware
{
    /** @param array<string,mixed> $params */
    public function before(array $params): void
    {
        parent::before($params);
        if (!$this->auth->hasRole('admin')) {
            $this->app->halt(403, 'Accès interdit : droits insuffisants.');
        }
    }
}
