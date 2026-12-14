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
        $rawCategory = $this->app->request()->query->category ?? '';
        $category = is_scalar($rawCategory) ? trim((string) $rawCategory) : '';
        if (preg_match('/^[a-z0-9-]{1,120}$/', $category) !== 1) {
            $category = '';
        }
        $this->app->render('accueil', $this->auth->view([
            'services' => ServiceController::activeServices($this->db, $category),
            'categories' => ServiceController::activeCategories($this->db),
            'selectedCategory' => $category,
            'firstName' => $this->firstNameForCurrentUser(),
        ]));
    }

    private function firstNameForCurrentUser(): ?string
    {
        $user = $this->auth->user();
        if ($user === null) {
            return null;
        }
        $row = $this->db->fetchRow(
            'SELECT first_name FROM customers WHERE user_id = ? AND deleted_at IS NULL',
            [(int) $user['id']]
        );
        if ($row === null) {
            return null;
        }
        return (string) $row->getData()['first_name'];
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
