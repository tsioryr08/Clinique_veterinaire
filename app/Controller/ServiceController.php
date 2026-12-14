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
    public static function activeServices(SimplePdo $db, string $categorySlug = ''): array
    {
        $sql = 'SELECT s.id, s.slug, s.name, s.short_description,
                       CASE WHEN (SELECT MIN(so.price) FROM service_options so WHERE so.service_id = s.id) < s.price_from
                            THEN (SELECT MIN(so.price) FROM service_options so WHERE so.service_id = s.id)
                            ELSE s.price_from END AS price_from,
                       s.duration_minutes, s.image, c.name AS category_name, c.slug AS category_slug
                FROM services s
                LEFT JOIN service_category_links l ON l.service_id = s.id
                LEFT JOIN service_categories c ON c.id = l.category_id AND c.is_active = 1 AND c.deleted_at IS NULL
                WHERE s.is_active = 1 AND s.deleted_at IS NULL';
        $params = [];
        if ($categorySlug !== '') {
            $sql .= ' AND c.slug = ?';
            $params[] = $categorySlug;
        }
        $sql .= ' ORDER BY s.sort_order ASC, s.id ASC';
        $rows = $db->fetchAll($sql, $params);
        return array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $rows);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function activeCategories(SimplePdo $db): array
    {
        $rows = $db->fetchAll(
            'SELECT id, slug, name
             FROM service_categories
             WHERE is_active = 1 AND deleted_at IS NULL
             ORDER BY sort_order ASC, name ASC'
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
            'SELECT s.id, s.slug, s.name, s.short_description,
                    CASE WHEN (SELECT MIN(so.price) FROM service_options so WHERE so.service_id = s.id) < s.price_from
                         THEN (SELECT MIN(so.price) FROM service_options so WHERE so.service_id = s.id)
                         ELSE s.price_from END AS price_from
             FROM services s WHERE s.slug = ? AND s.is_active = 1 AND s.deleted_at IS NULL',
            [$slug]
        );
        return $row !== null ? $row->getData() : null;
    }

    public function show(string $slug): void
    {
        $service = $this->db->fetchRow(
            'SELECT s.*, c.name AS category_name,
                    CASE WHEN (SELECT MIN(so.price) FROM service_options so WHERE so.service_id = s.id) < s.price_from
                         THEN (SELECT MIN(so.price) FROM service_options so WHERE so.service_id = s.id)
                         ELSE s.price_from END AS display_price_from
             FROM services s
             LEFT JOIN service_category_links l ON l.service_id = s.id
             LEFT JOIN service_categories c ON c.id = l.category_id AND c.is_active = 1 AND c.deleted_at IS NULL
             WHERE s.slug = ? AND s.is_active = 1 AND s.deleted_at IS NULL',
            [$slug]
        );
        if ($service === null) {
            $this->app->halt(404, 'Service introuvable.');
            return;
        }
        $serviceData = $service->getData();
        $serviceData['price_from'] = (int) $serviceData['display_price_from'];
        unset($serviceData['display_price_from']);

        $options = $this->db->fetchAll(
            'SELECT label, price FROM service_options WHERE service_id = ? ORDER BY sort_order ASC',
            [(int) $service['id']]
        );

        $this->app->render('services/show', $this->auth->view([
            'service' => $serviceData,
            'options' => $options,
        ]));
    }
}
