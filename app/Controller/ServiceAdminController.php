<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use flight\database\SimplePdo;
use flight\Engine;

/** Gestion du catalogue de services par le Gestionnaire / Administrateur. */
class ServiceAdminController
{
    /**
     * Seuil de stock bas pour les articles de la pharmacie (voir
     * DashboardController, qui utilise le même seuil pour son alerte).
     * Choisi arbitrairement mais raisonnablement : une petite pharmacie de
     * clinique vend de faibles volumes, 5 unités restantes laisse encore le
     * temps de passer une commande de réapprovisionnement avant la rupture.
     */
    public const LOW_STOCK_THRESHOLD = 5;

    /**
     * Slug du seul service du catalogue où le stock a du sens : "Pharmacie et
     * alimentation" regroupe les produits physiques (médicaments,
     * antiparasitaires, croquettes, accessoires). Ce n'est pas une catégorie
     * de service_categories (les 4 catégories existantes — Consultation et
     * prévention, Soins et bien-être, Chirurgie, Services complémentaires —
     * sont génériques et ce service est classé dans la dernière) : on cible
     * donc directement ce service par son slug, le seul repère stable.
     */
    public const PHARMACY_SERVICE_SLUG = 'pharmacie-alimentation';

    private Engine $app;
    private Auth $auth;
    private SimplePdo $db;

    public function __construct(Engine $app, Auth $auth, SimplePdo $db)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->db = $db;
    }

    public function services(): void
    {
        $rows = $this->db->fetchAll(
            'SELECT s.id, s.slug, s.name,
                    CASE WHEN (SELECT MIN(so.price) FROM service_options so WHERE so.service_id = s.id) < s.price_from
                         THEN (SELECT MIN(so.price) FROM service_options so WHERE so.service_id = s.id)
                         ELSE s.price_from END AS price_from,
                    s.duration_minutes, s.is_active,
                    c.name AS category_name
             FROM services s
             LEFT JOIN service_category_links l ON l.service_id = s.id
             LEFT JOIN service_categories c ON c.id = l.category_id
             ORDER BY s.is_active DESC, s.sort_order ASC, s.name ASC'
        );
        $this->app->render('gestion/services/index', $this->auth->view([
            'services' => array_map(static fn ($row) => is_array($row) ? $row : $row->getData(), $rows),
        ]));
    }

    public function serviceForm(?string $id = null): void
    {
        $service = $id === null ? null : $this->findService((int) $id);
        if ($id !== null && $service === null) {
            $this->app->halt(404, 'Service introuvable.');
            return;
        }
        $this->renderServiceForm($service ?? [], [], $service === null ? 'Nouveau service' : 'Modifier le service');
    }

    public function saveService(?string $id = null): void
    {
        $data = $this->app->request()->data;
        if (!$this->auth->validCsrf($data->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $serviceId = $id === null ? null : (int) $id;
        $existing = $serviceId === null ? null : $this->findService($serviceId);
        if ($serviceId !== null && $existing === null) {
            $this->app->halt(404, 'Service introuvable.');
            return;
        }

        $fields = [
            'slug' => strtolower($this->inputString($data->slug ?? '')),
            'name' => $this->inputString($data->name ?? ''),
            'short_description' => $this->inputString($data->short_description ?? ''),
            'description' => $this->inputString($data->description ?? ''),
            'price_from' => $this->inputString($data->price_from ?? ''),
            'duration_minutes' => $this->inputString($data->duration_minutes ?? ''),
            'image' => $this->inputString($data->image ?? ''),
            'sort_order' => $this->inputString($data->sort_order ?? '0'),
            'category_id' => $this->inputString($data->category_id ?? ''),
            'is_active' => ($data->is_active ?? null) === '1' ? 1 : 0,
        ];
        $errors = self::validateService($fields, $serviceId, $this->db);
        if ($errors !== []) {
            $this->renderServiceForm($fields, $errors, $serviceId === null ? 'Nouveau service' : 'Modifier le service');
            return;
        }

        $serviceData = [
            'slug' => $fields['slug'],
            'name' => $fields['name'],
            'short_description' => $fields['short_description'],
            'description' => $fields['description'],
            'price_from' => (int) $fields['price_from'],
            'duration_minutes' => $fields['duration_minutes'] === '' ? null : (int) $fields['duration_minutes'],
            'image' => $fields['image'] === '' ? null : $fields['image'],
            'sort_order' => (int) $fields['sort_order'],
            'is_active' => $fields['is_active'],
            'deleted_at' => $fields['is_active'] === 1 ? null : ($existing['deleted_at'] ?? null),
        ];

        $this->db->beginTransaction();
        try {
            if ($serviceId === null) {
                $serviceId = (int) $this->db->insert('services', $serviceData);
            } else {
                $this->db->update('services', $serviceData, 'id = ?', [$serviceId]);
            }
            $this->db->delete('service_category_links', 'service_id = ?', [$serviceId]);
            $this->db->insert('service_category_links', [
                'service_id' => $serviceId,
                'category_id' => (int) $fields['category_id'],
            ]);
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $this->auth->flash('ok', 'Service enregistré.');
        $this->app->redirect('/gestion/services');
    }

    public function deactivateService(string $id): void
    {
        $data = $this->app->request()->data;
        if (!$this->auth->validCsrf($data->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }
        $service = $this->findService((int) $id);
        if ($service === null) {
            $this->app->halt(404, 'Service introuvable.');
            return;
        }
        $this->db->update('services', [
            'is_active' => 0,
            'deleted_at' => date('c'),
        ], 'id = ?', [(int) $id]);
        $this->auth->flash('ok', 'Service retiré du catalogue sans supprimer son historique.');
        $this->app->redirect('/gestion/services');
    }

    /**
     * Stock des articles de la pharmacie (service_options.stock_quantity).
     * Uniquement le service "Pharmacie et alimentation" (voir
     * PHARMACY_SERVICE_SLUG) : le reste du catalogue, ce sont des prestations
     * (consultation, toilettage...), pas des produits physiques — aucune
     * notion de stock ne s'y applique, par choix métier délibéré (clinique =
     * prestations, pas vente en gros).
     * ?filtre=bas n'affiche que les articles en stock bas (lien depuis
     * l'alerte du tableau de bord).
     */
    public function pharmacyStock(): void
    {
        $onlyLow = $this->queryString($this->app->request()->query, 'filtre') === 'bas';

        $where = 's.slug = ? AND s.deleted_at IS NULL AND so.stock_quantity IS NOT NULL';
        $params = [self::PHARMACY_SERVICE_SLUG];
        if ($onlyLow) {
            $where .= ' AND so.stock_quantity <= ?';
            $params[] = self::LOW_STOCK_THRESHOLD;
        }

        $rows = $this->db->fetchAll(
            "SELECT so.id, so.label, so.stock_quantity, s.name AS service_name
             FROM service_options so
             JOIN services s ON s.id = so.service_id
             WHERE {$where}
             ORDER BY so.stock_quantity ASC, so.label ASC",
            $params
        );

        $this->app->render('gestion/pharmacie/index', $this->auth->view([
            'articles' => array_map(static fn ($row) => is_array($row) ? $row : $row->getData(), $rows),
            'onlyLow' => $onlyLow,
            'threshold' => self::LOW_STOCK_THRESHOLD,
        ]));
    }

    public function categories(): void
    {
        $rows = $this->db->fetchAll(
            'SELECT c.id, c.slug, c.name, c.sort_order, c.is_active,
                    COUNT(scl.service_id) AS service_count
             FROM service_categories c
             LEFT JOIN service_category_links scl ON scl.category_id = c.id
             WHERE c.deleted_at IS NULL
             GROUP BY c.id
             ORDER BY c.sort_order ASC, c.name ASC'
        );
        $this->app->render('gestion/categories/index', $this->auth->view([
            'categories' => array_map(static fn ($row) => is_array($row) ? $row : $row->getData(), $rows),
        ]));
    }

    public function categoryForm(?string $id = null): void
    {
        $category = $id === null ? null : $this->findCategory((int) $id);
        if ($id !== null && $category === null) {
            $this->app->halt(404, 'Catégorie introuvable.');
            return;
        }
        $this->renderCategoryForm($category ?? [], [], $category === null ? 'Nouvelle catégorie' : 'Modifier la catégorie');
    }

    public function saveCategory(?string $id = null): void
    {
        $data = $this->app->request()->data;
        if (!$this->auth->validCsrf($data->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }
        $categoryId = $id === null ? null : (int) $id;
        $existing = $categoryId === null ? null : $this->findCategory($categoryId);
        if ($categoryId !== null && $existing === null) {
            $this->app->halt(404, 'Catégorie introuvable.');
            return;
        }

        $fields = [
            'slug' => strtolower($this->inputString($data->slug ?? '')),
            'name' => $this->inputString($data->name ?? ''),
            'sort_order' => $this->inputString($data->sort_order ?? '0'),
            'is_active' => ($data->is_active ?? null) === '1' ? 1 : 0,
        ];
        $errors = self::validateCategory($fields, $categoryId, $this->db);
        if ($errors !== []) {
            $this->renderCategoryForm($fields, $errors, $categoryId === null ? 'Nouvelle catégorie' : 'Modifier la catégorie');
            return;
        }

        $categoryData = [
            'slug' => $fields['slug'],
            'name' => $fields['name'],
            'sort_order' => (int) $fields['sort_order'],
            'is_active' => $fields['is_active'],
        ];
        if ($categoryId === null) {
            $this->db->insert('service_categories', $categoryData);
        } else {
            $this->db->update('service_categories', $categoryData, 'id = ?', [$categoryId]);
        }
        $this->auth->flash('ok', 'Catégorie enregistrée.');
        $this->app->redirect('/gestion/categories');
    }

    public function deactivateCategory(string $id): void
    {
        $data = $this->app->request()->data;
        if (!$this->auth->validCsrf($data->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }
        $categoryId = (int) $id;
        if ($this->findCategory($categoryId) === null) {
            $this->app->halt(404, 'Catégorie introuvable.');
            return;
        }
        $this->db->update(
            'service_categories',
            ['is_active' => 0, 'deleted_at' => date('c')],
            'id = ? AND deleted_at IS NULL',
            [$categoryId]
        );
        $this->auth->flash('ok', 'Catégorie retirée du catalogue.');
        $this->app->redirect('/gestion/categories');
    }

    /**
     * @param array<string,string|int> $fields
     * @return array<string,string>
     */
    public static function validateService(array $fields, ?int $serviceId, SimplePdo $db): array
    {
        $errors = [];
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $fields['slug']) !== 1
            || strlen((string) $fields['slug']) > 120
        ) {
            $errors['slug'] = 'Utilisez un identifiant simple : lettres minuscules, chiffres et tirets.';
        } else {
            $query = 'SELECT id FROM services WHERE slug = ?';
            $params = [(string) $fields['slug']];
            if ($serviceId !== null) {
                $query .= ' AND id <> ?';
                $params[] = $serviceId;
            }
            if ($db->fetchRow($query, $params) !== null) {
                $errors['slug'] = 'Cet identifiant est déjà utilisé.';
            }
        }
        if ($fields['name'] === '' || mb_strlen((string) $fields['name']) > 120) {
            $errors['name'] = 'Nom obligatoire (120 caractères maximum).';
        }
        if ($fields['short_description'] === '' || mb_strlen((string) $fields['short_description']) > 300) {
            $errors['short_description'] = 'Résumé obligatoire (300 caractères maximum).';
        }
        if ($fields['description'] === '' || mb_strlen((string) $fields['description']) > 5000) {
            $errors['description'] = 'Description obligatoire (5000 caractères maximum).';
        }
        if (filter_var($fields['price_from'], FILTER_VALIDATE_INT) === false || (int) $fields['price_from'] < 0) {
            $errors['price_from'] = 'Le prix doit être un entier positif ou nul.';
        }
        if ($fields['duration_minutes'] !== ''
            && (filter_var($fields['duration_minutes'], FILTER_VALIDATE_INT) === false
                || (int) $fields['duration_minutes'] < 1
                || (int) $fields['duration_minutes'] > 1440)
        ) {
            $errors['duration_minutes'] = 'La durée doit être comprise entre 1 et 1440 minutes.';
        }
        if (filter_var($fields['sort_order'], FILTER_VALIDATE_INT) === false) {
            $errors['sort_order'] = 'L’ordre doit être un nombre entier.';
        }
        if ($fields['category_id'] === '' || filter_var($fields['category_id'], FILTER_VALIDATE_INT) === false
            || $db->fetchRow(
                'SELECT id FROM service_categories WHERE id = ? AND is_active = 1 AND deleted_at IS NULL',
                [(int) $fields['category_id']]
            ) === null
        ) {
            $errors['category_id'] = 'Choisissez une catégorie active.';
        }
        if ($fields['image'] !== '' && preg_match('#^services/[a-zA-Z0-9_-]+\.(?:webp|png|jpe?g)$#i', (string) $fields['image']) !== 1) {
            $errors['image'] = 'Choisissez un fichier image valide directement sous services/.';
        }
        return $errors;
    }

    /**
     * @param array<string,string|int> $fields
     * @return array<string,string>
     */
    public static function validateCategory(array $fields, ?int $categoryId, SimplePdo $db): array
    {
        $errors = [];
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $fields['slug']) !== 1
            || strlen((string) $fields['slug']) > 120
        ) {
            $errors['slug'] = 'Utilisez un identifiant simple : lettres minuscules, chiffres et tirets.';
        } else {
            $query = 'SELECT id FROM service_categories WHERE slug = ?';
            $params = [(string) $fields['slug']];
            if ($categoryId !== null) {
                $query .= ' AND id <> ?';
                $params[] = $categoryId;
            }
            if ($db->fetchRow($query, $params) !== null) {
                $errors['slug'] = 'Cet identifiant est déjà utilisé.';
            }
        }
        if ($fields['name'] === '' || mb_strlen((string) $fields['name']) > 120) {
            $errors['name'] = 'Nom obligatoire (120 caractères maximum).';
        } else {
            $query = 'SELECT id FROM service_categories WHERE name = ?';
            $params = [(string) $fields['name']];
            if ($categoryId !== null) {
                $query .= ' AND id <> ?';
                $params[] = $categoryId;
            }
            if ($db->fetchRow($query, $params) !== null) {
                $errors['name'] = 'Cette catégorie existe déjà.';
            }
        }
        if (filter_var($fields['sort_order'], FILTER_VALIDATE_INT) === false) {
            $errors['sort_order'] = 'L’ordre doit être un nombre entier.';
        }
        return $errors;
    }

    /** @return array<string,mixed>|null */
    private function findService(int $id): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT s.*, l.category_id
             FROM services s
             LEFT JOIN service_category_links l ON l.service_id = s.id
             WHERE s.id = ?',
            [$id]
        );
        return $row !== null ? $row->getData() : null;
    }

    /** @return array<string,mixed>|null */
    private function findCategory(int $id): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT id, slug, name, sort_order, is_active
             FROM service_categories WHERE id = ? AND deleted_at IS NULL',
            [$id]
        );
        return $row !== null ? $row->getData() : null;
    }

    /**
     * @param array<string,mixed> $fields
     * @param array<string,string> $errors
     */
    private function renderServiceForm(array $fields, array $errors, string $title): void
    {
        $categories = $this->db->fetchAll(
            'SELECT id, name FROM service_categories
             WHERE is_active = 1 AND deleted_at IS NULL ORDER BY sort_order, name'
        );
        $this->app->render('gestion/services/form', $this->auth->view([
            'service' => $fields,
            'categories' => array_map(static fn ($row) => is_array($row) ? $row : $row->getData(), $categories),
            'errors' => $errors,
            'title' => $title,
        ]));
    }

    /**
     * @param array<string,mixed> $fields
     * @param array<string,string> $errors
     */
    private function renderCategoryForm(array $fields, array $errors, string $title): void
    {
        $this->app->render('gestion/categories/form', $this->auth->view([
            'category' => $fields,
            'errors' => $errors,
            'title' => $title,
        ]));
    }

    private function inputString(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function queryString(object $query, string $key): string
    {
        $value = $query->{$key} ?? '';
        return is_scalar($value) ? (string) $value : '';
    }
}
