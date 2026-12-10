<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Auth;
use flight\Engine;

/** Exige une connexion. Sinon redirection vers /login. */
class AuthMiddleware
{
    protected Engine $app;
    protected Auth $auth;

    public function __construct(Engine $app, Auth $auth)
    {
        $this->app = $app;
        $this->auth = $auth;
    }

    /** @param array<string,mixed> $params */
    public function before(array $params): void
    {
        if (!$this->auth->check()) {
            $this->app->redirect('/login');
            exit; // @codeCoverageIgnore
        }
    }
}
