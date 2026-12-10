<?php

declare(strict_types=1);

/**
 * Global helpers for native PHP views (app/views/*.php).
 * Loaded via Composer's "files" autoload — available everywhere, no `use`.
 */

if (!function_exists('e')) {
    /**
     * Échappe une valeur pour un affichage HTML sûr.
     *
     * @param mixed $value
     */
    function e($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('mga')) {
    /**
     * Formate un montant entier en Ariary : "25 000 MGA".
     */
    function mga(int $amount): string
    {
        return number_format($amount, 0, ',', ' ') . ' MGA';
    }
}
