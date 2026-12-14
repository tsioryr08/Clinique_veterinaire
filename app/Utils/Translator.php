<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Dictionnaires de libellés (app/lang/*.php), activés une fois par requête
 * par Auth::view() selon la préférence de l'utilisateur connecté (ou le
 * français par défaut). Le helper global t() (app/Utils/helpers.php) lit le
 * dictionnaire actif — même schéma que e()/mga()/breadcrumb() : une fonction
 * globale pour les vues, sans logique métier ni accès base à cet endroit.
 *
 * Organisation retenue pour les textes traduits : un fichier PHP par langue
 * (app/lang/fr.php, app/lang/en.php) renvoyant un tableau associatif plat
 * clé => libellé, plutôt qu'un fichier .po/.mo (gettext) ou un gros tableau
 * de correspondance unique. Justification : pas de dépendance ni d'étape de
 * compilation supplémentaire, clés simples à "grep", et le motif "un fichier
 * PHP qui renvoie un tableau" est déjà celui de config.php/config_sample.php
 * dans ce projet — on reste sur un seul pattern plutôt que d'en introduire un
 * nouveau pour ce seul besoin.
 */
final class Translator
{
    public const DEFAULT_LOCALE = 'fr';

    /** @var array<string,string> Code de langue => libellé affiché dans le sélecteur (dans sa propre langue, convention habituelle). */
    public const LOCALES = [
        'fr' => 'Français',
        'en' => 'English',
    ];

    /** @var array<string,string> Dictionnaire actif pour la requête en cours. */
    private static array $active = [];

    /** Charge et active le dictionnaire d'une langue (ou le défaut si inconnue). */
    public static function activate(string $locale): void
    {
        self::$active = self::dictionary(self::normalize($locale));
    }

    /** Ramène toute valeur à une langue supportée, le français sinon. */
    public static function normalize(string $locale): string
    {
        return isset(self::LOCALES[$locale]) ? $locale : self::DEFAULT_LOCALE;
    }

    /** Libellé pour une clé ; repli sur le français, puis sur la clé elle-même si introuvable. */
    public static function get(string $key): string
    {
        if (self::$active === []) {
            self::activate(self::DEFAULT_LOCALE);
        }

        return self::$active[$key] ?? self::dictionary(self::DEFAULT_LOCALE)[$key] ?? $key;
    }

    /** @return array<string,string> */
    private static function dictionary(string $locale): array
    {
        $path = __DIR__ . '/../lang/' . $locale . '.php';
        if (!is_file($path)) {
            return [];
        }
        /** @var array<string,string> $dict */
        $dict = require $path;
        return $dict;
    }
}
