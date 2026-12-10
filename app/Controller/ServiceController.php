<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use flight\database\SimplePdo;
use flight\Engine;

/** Vitrine publique des services (lecture seule). */
class ServiceController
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

    /**
     * Services actifs pour la page d'accueil / la grille publique.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function activeServices(SimplePdo $db): array
    {
        $rows = $db->fetchAll(
            'SELECT id, slug, name, short_description, price_from, image
             FROM services WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
        );
        return array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $rows);
    }

    /**
     * Un seul service actif par slug, ou null si absent/désactivé.
     * Sert aussi de liste blanche pour le paramètre ?service= de /rdv.
     *
     * @return array<string,mixed>|null
     */
    public static function findActiveBySlug(SimplePdo $db, string $slug): ?array
    {
        if (preg_match('/^[a-z0-9-]+$/', $slug) !== 1) {
            return null;
        }
        $row = $db->fetchRow(
            'SELECT id, slug, name, short_description, price_from FROM services WHERE slug = ? AND is_active = 1',
            [$slug]
        );
        return $row !== null ? $row->getData() : null;
    }

    public function show(string $slug): void
    {
        $service = $this->db->fetchRow(
            'SELECT * FROM services WHERE slug = ? AND is_active = 1',
            [$slug]
        );
        if ($service === null) {
            $this->app->halt(404, 'Service introuvable.');
            return;
        }

        $options = $this->db->fetchAll(
            'SELECT label, price FROM service_options WHERE service_id = ? ORDER BY sort_order ASC',
            [(int) $service['id']]
        );

        $this->app->render('services/show', $this->auth->view([
            'service' => $service->getData(),
            'options' => $options,
        ]));
    }
}
