<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use flight\database\SimplePdo;
use flight\Engine;

class AccueilController
{
    private Engine $app;
    private Auth $auth;
    private SimplePdo $db;

    public function __construct(Engine $app, Auth $auth, SimplePdo $db)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->db = $db;
    }

    public function index(): void
    {
        $this->app->render('accueil', $this->auth->view([
            'services' => ServiceController::activeServices($this->db),
        ]));
    }

    /** Prendre rendez-vous : choix connexion / inscription pour un visiteur. */
    public function rdv(): void
    {
        $slug = (string) ($this->app->request()->query->service ?? '');
        $service = $slug !== '' ? ServiceController::findActiveBySlug($this->db, $slug) : null;

        $this->app->render('rdv', $this->auth->view([
            'service' => $service,
        ]));
    }
}
