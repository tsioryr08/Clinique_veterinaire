<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Auth;
use App\Utils\AuditLog;
use flight\database\SimplePdo;
use flight\Engine;

/**
 * Corbeille : éléments supprimés logiquement (deleted_at rempli), réservée à
 * l'Administrateur (voir AdminMiddleware). Deux actions par élément :
 * - Restaurer : deleted_at -> NULL.
 * - Supprimer définitivement : suppression réelle de la ligne, avec la même
 *   règle de protection que la suppression logique pour un client (bloqué
 *   s'il a des animaux ou des commandes liés, même archivés — voir
 *   customerHasAnyLinkedRecords()). Pour un animal, même principe avec ses
 *   rendez-vous (order_appointments.animal_id est une clé étrangère NOT
 *   NULL : la ligne ne peut pas être supprimée tant qu'un rendez-vous y fait
 *   référence). Pour une commande (orders), ses propres lignes de détail
 *   (order_appointments, order_lines) n'ont pas d'existence indépendante —
 *   elles sont donc supprimées en cascade avec elle, choix documenté ici,
 *   plutôt que bloquées : ce ne sont pas des entités de la corbeille.
 */
class TrashController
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
        $customers = $this->db->fetchAll(
            'SELECT id, first_name, last_name, phone, deleted_at FROM customers
             WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
        );
        $animals = $this->db->fetchAll(
            'SELECT a.id, a.name, a.species, a.deleted_at,
                    c.first_name AS owner_first_name, c.last_name AS owner_last_name
             FROM animals a JOIN customers c ON c.id = a.customer_id
             WHERE a.deleted_at IS NOT NULL ORDER BY a.deleted_at DESC'
        );
        $orders = $this->db->fetchAll(
            'SELECT o.id, o.deleted_at, c.first_name, c.last_name, an.name AS animal_name, ap.starts_at
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             LEFT JOIN order_appointments ap ON ap.order_id = o.id
             LEFT JOIN animals an ON an.id = ap.animal_id
             WHERE o.deleted_at IS NOT NULL ORDER BY o.deleted_at DESC'
        );

        $this->app->render('admin/trash', $this->auth->view([
            'customers' => array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $customers),
            'animals' => array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $animals),
            'orders' => array_map(static fn ($r) => is_array($r) ? $r : $r->getData(), $orders),
        ]));
    }

    public function restoreCustomer(string $id): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        $customerId = (int) $id;
        $before = $this->db->fetchRow('SELECT first_name, last_name FROM customers WHERE id = ?', [$customerId]);
        $n = $this->db->update('customers', ['deleted_at' => null], 'id = ? AND deleted_at IS NOT NULL', [$customerId]);
        if ($n > 0) {
            $this->logAction(
                AuditLog::CUSTOMER_RESTORED,
                'customer',
                $customerId,
                $before !== null ? $before['first_name'] . ' ' . $before['last_name'] : null
            );
        }
        $this->auth->flash($n > 0 ? 'ok' : 'err', $n > 0 ? 'Client restauré.' : 'Client introuvable dans la corbeille.');
        $this->app->redirect('/admin/corbeille');
    }

    public function deleteCustomerForever(string $id): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        $customerId = (int) $id;
        $before = $this->db->fetchRow(
            'SELECT first_name, last_name FROM customers WHERE id = ? AND deleted_at IS NOT NULL',
            [$customerId]
        );
        if ($before === null) {
            $this->app->halt(404, 'Client introuvable dans la corbeille.');
            return;
        }
        if ($this->customerHasAnyLinkedRecords($customerId)) {
            $this->auth->flash(
                'err',
                'Ce client a des animaux ou des commandes liés (même archivés) : supprimez-les '
                    . 'définitivement avant de pouvoir supprimer ce client.'
            );
            $this->app->redirect('/admin/corbeille');
            return;
        }
        $this->db->delete('customers', 'id = ?', [$customerId]);
        $this->logAction(AuditLog::CUSTOMER_HARD_DELETED, 'customer', $customerId, $before['first_name'] . ' ' . $before['last_name']);
        $this->auth->flash('ok', 'Client supprimé définitivement.');
        $this->app->redirect('/admin/corbeille');
    }

    public function restoreAnimal(string $id): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        $animalId = (int) $id;
        $before = $this->db->fetchRow('SELECT name FROM animals WHERE id = ?', [$animalId]);
        $n = $this->db->update('animals', ['deleted_at' => null], 'id = ? AND deleted_at IS NOT NULL', [$animalId]);
        if ($n > 0) {
            $this->logAction(AuditLog::ANIMAL_RESTORED, 'animal', $animalId, $before !== null ? (string) $before['name'] : null);
        }
        $this->auth->flash($n > 0 ? 'ok' : 'err', $n > 0 ? 'Animal restauré.' : 'Animal introuvable dans la corbeille.');
        $this->app->redirect('/admin/corbeille');
    }

    public function deleteAnimalForever(string $id): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        $animalId = (int) $id;
        $before = $this->db->fetchRow('SELECT name FROM animals WHERE id = ? AND deleted_at IS NOT NULL', [$animalId]);
        if ($before === null) {
            $this->app->halt(404, 'Animal introuvable dans la corbeille.');
            return;
        }
        $appointments = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM order_appointments WHERE animal_id = ?',
            [$animalId]
        );
        if ($appointments > 0) {
            $this->auth->flash(
                'err',
                'Cet animal a des rendez-vous enregistrés (même archivés) : supprimez-les '
                    . 'définitivement (depuis les commandes) avant de pouvoir supprimer cet animal.'
            );
            $this->app->redirect('/admin/corbeille');
            return;
        }
        $this->db->delete('animals', 'id = ?', [$animalId]);
        $this->logAction(AuditLog::ANIMAL_HARD_DELETED, 'animal', $animalId, (string) $before['name']);
        $this->auth->flash('ok', 'Animal supprimé définitivement.');
        $this->app->redirect('/admin/corbeille');
    }

    public function restoreOrder(string $id): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        $orderId = (int) $id;
        $before = $this->orderLabel($orderId);
        $n = $this->db->update('orders', ['deleted_at' => null], 'id = ? AND deleted_at IS NOT NULL', [$orderId]);
        if ($n > 0) {
            $this->logAction(AuditLog::ORDER_RESTORED, 'order', $orderId, $before);
        }
        $this->auth->flash($n > 0 ? 'ok' : 'err', $n > 0 ? 'Commande restaurée.' : 'Commande introuvable dans la corbeille.');
        $this->app->redirect('/admin/corbeille');
    }

    /**
     * Les lignes de détail (order_appointments, order_lines) n'ont pas
     * d'existence propre hors de leur commande : elles sont supprimées avec
     * elle (cascade documentée), sans blocage ni écran séparé pour elles.
     */
    public function deleteOrderForever(string $id): void
    {
        if (!$this->checkCsrf()) {
            return;
        }
        $orderId = (int) $id;
        $exists = $this->db->fetchRow('SELECT id FROM orders WHERE id = ? AND deleted_at IS NOT NULL', [$orderId]);
        if ($exists === null) {
            $this->app->halt(404, 'Commande introuvable dans la corbeille.');
            return;
        }
        $before = $this->orderLabel($orderId);
        $this->db->beginTransaction();
        try {
            $this->db->delete('order_lines', 'order_id = ?', [$orderId]);
            $this->db->delete('order_appointments', 'order_id = ?', [$orderId]);
            $this->db->delete('orders', 'id = ?', [$orderId]);
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
        $this->logAction(AuditLog::ORDER_HARD_DELETED, 'order', $orderId, $before);
        $this->auth->flash('ok', 'Commande supprimée définitivement.');
        $this->app->redirect('/admin/corbeille');
    }

    private function orderLabel(int $orderId): ?string
    {
        $row = $this->db->fetchRow(
            'SELECT c.first_name, c.last_name, an.name AS animal_name
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             LEFT JOIN order_appointments a ON a.order_id = o.id
             LEFT JOIN animals an ON an.id = a.animal_id
             WHERE o.id = ?',
            [$orderId]
        );
        if ($row === null) {
            return null;
        }
        $animalName = $row['animal_name'] ?? null;
        return $row['first_name'] . ' ' . $row['last_name'] . ($animalName !== null ? ' / ' . $animalName : '');
    }

    private function logAction(string $action, string $targetType, int $targetId, ?string $targetLabel): void
    {
        $actor = $this->auth->user();
        AuditLog::record(
            $this->db,
            $action,
            $targetType,
            $targetId,
            $targetLabel,
            $actor !== null ? (int) $actor['id'] : null,
            $actor['email'] ?? null
        );
    }

    /**
     * @return bool false si le jeton est invalide — un 403 a déjà été envoyé
     * (voir halt() dans services.php) ; l'appelant doit alors `return;`
     * immédiatement (indispensable pour les tests, où halt() est mocké et ne
     * stoppe pas vraiment l'exécution comme en production).
     */
    private function checkCsrf(): bool
    {
        $d = $this->app->request()->data;
        if (!$this->auth->validCsrf($d->csrf ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return false;
        }
        return true;
    }

    /** Animaux ou commandes référençant ce client, supprimés ou non. */
    private function customerHasAnyLinkedRecords(int $customerId): bool
    {
        $animals = (int) $this->db->fetchField('SELECT COUNT(*) FROM animals WHERE customer_id = ?', [$customerId]);
        if ($animals > 0) {
            return true;
        }
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM orders WHERE customer_id = ?', [$customerId]) > 0;
    }
}
