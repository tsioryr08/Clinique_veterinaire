<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use flight\database\SimplePdo;
use flight\Engine;

/**
 * Historique des événements des animaux (vaccination, médicaments, visites...).
 * Utilisateur : seulement les événements de ses propres animaux (jointure SQL
 * sur customers.user_id, jamais un filtrage après coup). Gestionnaire et
 * Administrateur : tous les animaux, avec le nom du propriétaire.
 */
class HistoriqueController
{
    /** @var array<string,string> */
    public const TYPES = [
        'vaccination' => 'Vaccination',
        'medicament' => 'Médicament',
        'visite' => 'Visite',
        'autre' => 'Autre',
    ];

    private const PER_PAGE = 15;

    private Engine $app;
    private Auth $auth;
    private SimplePdo $db;

    public function __construct(Engine $app, Auth $auth, SimplePdo $db)
    {
        $this->app = $app;
        $this->auth = $auth;
        $this->db = $db;
    }

    private function isManager(): bool
    {
        return $this->auth->hasRole('manager', 'admin');
    }

    private function ownCustomerId(): ?int
    {
        $uid = (int) ($this->auth->user()['id'] ?? 0);
        $row = $this->db->fetchRow('SELECT id FROM customers WHERE user_id = ? AND deleted_at IS NULL', [$uid]);
        return $row !== null ? (int) $row['id'] : null;
    }

    public function index(): void
    {
        $manager = $this->isManager();
        $customerId = null;
        if (!$manager) {
            $customerId = $this->ownCustomerId();
            if ($customerId === null) {
                $this->auth->flash('err', 'Merci de renseigner vos coordonnées avant d\'accéder à l\'historique.');
                $this->app->redirect('/profil');
                return;
            }
        }

        $q = $this->app->request()->query;
        $isValidDate = static fn (string $d): bool => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1;

        $animalFilter = (int) ($q->animal ?? 0);
        $typeFilter = (string) ($q->type ?? '');
        $typeFilter = array_key_exists($typeFilter, self::TYPES) ? $typeFilter : ''; // liste blanche
        $from = trim((string) ($q->du ?? ''));
        $from = $isValidDate($from) ? $from : '';
        $to = trim((string) ($q->au ?? ''));
        $to = $isValidDate($to) ? $to : '';

        $where = 'e.deleted_at IS NULL AND a.deleted_at IS NULL AND c.deleted_at IS NULL';
        $params = [];
        if (!$manager) {
            $where .= ' AND c.id = ?';
            $params[] = $customerId;
        }
        if ($animalFilter > 0) {
            $where .= ' AND a.id = ?';
            $params[] = $animalFilter;
        }
        if ($typeFilter !== '') {
            $where .= ' AND e.type = ?';
            $params[] = $typeFilter;
        }
        if ($from !== '') {
            $where .= ' AND e.event_date >= ?';
            $params[] = $from;
        }
        if ($to !== '') {
            $where .= ' AND e.event_date <= ?';
            $params[] = $to;
        }

        // Même filtre pour le COUNT que pour la page affichée : la pagination reste cohérente.
        $total = (int) $this->db->fetchField(
            "SELECT COUNT(*) FROM animal_events e
             JOIN animals a ON a.id = e.animal_id
             JOIN customers c ON c.id = a.customer_id
             WHERE $where",
            $params
        );
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = max(1, (int) ($q->page ?? 1));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * self::PER_PAGE;

        $sql = "SELECT e.id, e.type, e.event_date, e.description,
                       a.id AS animal_id, a.name AS animal_name,
                       c.first_name AS owner_first_name, c.last_name AS owner_last_name
                FROM animal_events e
                JOIN animals a ON a.id = e.animal_id
                JOIN customers c ON c.id = a.customer_id
                WHERE $where
                ORDER BY e.event_date DESC, e.id DESC
                LIMIT ? OFFSET ?";
        $rows = $this->db->fetchAll($sql, array_merge($params, [self::PER_PAGE, $offset]));

        $this->app->render('historique/index', $this->auth->view([
            'events' => array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $rows),
            'animals' => $this->animalsForFilter($manager, $customerId),
            'manager' => $manager,
            'animalFilter' => $animalFilter,
            'typeFilter' => $typeFilter,
            'from' => $from,
            'to' => $to,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalCount' => $total,
        ]));
    }

    /**
     * Animaux proposés dans le filtre : les siens (Utilisateur), ou tous (Gestionnaire/Admin).
     *
     * @return array<int,array<string,mixed>>
     */
    private function animalsForFilter(bool $manager, ?int $customerId): array
    {
        $sql = 'SELECT a.id, a.name, c.first_name AS owner_first_name, c.last_name AS owner_last_name
                FROM animals a JOIN customers c ON c.id = a.customer_id
                WHERE a.deleted_at IS NULL AND c.deleted_at IS NULL';
        $params = [];
        if (!$manager) {
            $sql .= ' AND c.id = ?';
            $params[] = $customerId;
        }
        $sql .= ' ORDER BY a.name';
        $rows = $this->db->fetchAll($sql, $params);
        return array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $rows);
    }
}
