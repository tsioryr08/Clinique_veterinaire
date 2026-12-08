<?php

declare(strict_types=1);

namespace App\Utils;

use RuntimeException;

/**
 * Rendu natif des vues PHP sous app/views/ (pas de moteur de templates).
 *
 * Deux passes : la vue produit $content, puis un layout (par défaut
 * "layout") l'enveloppe. Passer `'layout' => null` dans les données pour
 * rendre une vue seule (fragment, sans layout).
 */
final class View
{
    private string $viewsPath;

    public function __construct(string $viewsPath)
    {
        $real = realpath($viewsPath);
        if ($real === false) {
            throw new RuntimeException('Dossier des vues introuvable : ' . $viewsPath);
        }
        $this->viewsPath = $real;
    }

    /**
     * @param array<string,mixed> $data
     */
    public function render(string $template, array $data = []): string
    {
        $layout = array_key_exists('layout', $data) ? $data['layout'] : 'layout';
        [$content, $extra] = $this->renderFileCapturing($template, $data);

        if ($layout === null) {
            return $content;
        }

        // $extra : variables que la vue a définies elle-même (ex. $title),
        // disponibles pour le layout — équivalent léger des blocks Twig.
        return $this->renderFile((string) $layout, array_merge($data, $extra, ['content' => $content]));
    }

    /**
     * @param array<string,mixed> $data
     */
    private function renderFile(string $template, array $data): string
    {
        [$content] = $this->renderFileCapturing($template, $data);
        return $content;
    }

    /**
     * @param array<string,mixed> $data
     * @return array{0:string,1:array<string,mixed>}
     */
    private function renderFileCapturing(string $template, array $data): array
    {
        $path = $this->resolve($template);

        $capture = static function (string $__path, array $__data): array {
            extract($__data, EXTR_SKIP);
            ob_start();
            require $__path;
            $__content = (string) ob_get_clean();

            $__extra = get_defined_vars();
            foreach (array_keys($__data) as $__key) {
                unset($__extra[$__key]);
            }
            unset($__extra['__path'], $__extra['__data'], $__extra['__content']);

            return [$__content, $__extra];
        };

        return $capture($path, $data);
    }

    private function resolve(string $template): string
    {
        $template = ltrim(str_replace('\\', '/', $template), '/');
        if (substr($template, -4) !== '.php') {
            $template .= '.php';
        }

        $path = $this->viewsPath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $template);
        $real = realpath($path);

        // Empêche de sortir de app/views/ (équivalent de flight.views.restrict_to_path).
        if ($real === false || strncmp($real, $this->viewsPath . DIRECTORY_SEPARATOR, strlen($this->viewsPath) + 1) !== 0) {
            throw new RuntimeException('Vue introuvable : ' . $template);
        }

        return $real;
    }
}
