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

if (!function_exists('t')) {
    /**
     * Libellé traduit pour la langue active (voir App\Utils\Translator,
     * activée par Auth::view() selon la préférence de l'utilisateur
     * connecté). Repli sur le français, puis sur la clé elle-même si
     * introuvable dans les deux — jamais d'erreur côté vue pour une clé
     * manquante.
     */
    function t(string $key): string
    {
        return \App\Utils\Translator::get($key);
    }
}

if (!function_exists('breadcrumb')) {
    /**
     * Fil d'Ariane pour les écrans de détail/formulaire : même police et
     * mêmes couleurs que le reste du site (voir .breadcrumb dans site.css),
     * pas un style à part. Le dernier élément (page courante) n'est jamais
     * un lien ; un élément sans 'url' non plus.
     *
     * @param array<int,array{label:string,url?:string|null}> $items
     */
    function breadcrumb(array $items): string
    {
        if ($items === []) {
            return '';
        }
        $lastIndex = count($items) - 1;
        $html = '<nav class="breadcrumb" aria-label="' . e(t('a11y.breadcrumb')) . '"><ol>';
        foreach ($items as $i => $item) {
            $label = e($item['label'] ?? '');
            $url = $item['url'] ?? null;
            if ($i === $lastIndex || $url === null) {
                $html .= '<li aria-current="page">' . $label . '</li>';
            } else {
                $html .= '<li><a href="' . e($url) . '">' . $label . '</a></li>';
            }
        }
        return $html . '</ol></nav>';
    }
}
