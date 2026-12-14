<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;

/**
 * Journal des actions sensibles (table audit_log, lu depuis /admin/journal).
 * Aide statique et sans état, comme CustomerController::validate() : les
 * contrôleurs l'appellent avec leur propre SimplePdo déjà injecté, sans
 * coupler les contrôleurs entre eux. Jamais de mot de passe ni de jeton dans
 * $targetLabel ou $details — uniquement du texte utile pour comprendre
 * l'action après coup.
 */
final class AuditLog
{
    public const LOGIN_FAILED = 'auth.login_failed';
    public const CUSTOMER_SOFT_DELETED = 'customer.soft_deleted';
    public const CUSTOMER_RESTORED = 'customer.restored';
    public const CUSTOMER_HARD_DELETED = 'customer.hard_deleted';
    public const ANIMAL_SOFT_DELETED = 'animal.soft_deleted';
    public const ANIMAL_RESTORED = 'animal.restored';
    public const ANIMAL_HARD_DELETED = 'animal.hard_deleted';
    public const ORDER_SOFT_DELETED = 'order.soft_deleted';
    public const ORDER_RESTORED = 'order.restored';
    public const ORDER_HARD_DELETED = 'order.hard_deleted';
    public const ORDER_STATUS_CHANGED = 'order.status_changed';
    public const ROLE_CHANGED = 'user.role_changed';

    /** Libellés pour le filtre de l'écran /admin/journal. */
    public const ACTIONS = [
        self::LOGIN_FAILED => 'Connexion échouée',
        self::CUSTOMER_SOFT_DELETED => 'Client supprimé (logique)',
        self::CUSTOMER_RESTORED => 'Client restauré',
        self::CUSTOMER_HARD_DELETED => 'Client supprimé définitivement',
        self::ANIMAL_SOFT_DELETED => 'Animal supprimé (logique)',
        self::ANIMAL_RESTORED => 'Animal restauré',
        self::ANIMAL_HARD_DELETED => 'Animal supprimé définitivement',
        self::ORDER_SOFT_DELETED => 'Commande supprimée (logique)',
        self::ORDER_RESTORED => 'Commande restaurée',
        self::ORDER_HARD_DELETED => 'Commande supprimée définitivement',
        self::ORDER_STATUS_CHANGED => 'Statut de commande modifié',
        self::ROLE_CHANGED => 'Changement de rôle',
    ];

    private function __construct()
    {
    }

    public static function record(
        SimplePdo $db,
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $targetLabel = null,
        ?int $actorUserId = null,
        ?string $actorEmail = null,
        ?string $details = null
    ): void {
        $db->insert('audit_log', [
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'target_label' => $targetLabel,
            'actor_user_id' => $actorUserId,
            'actor_email' => $actorEmail,
            'details' => $details,
        ]);
    }
}
