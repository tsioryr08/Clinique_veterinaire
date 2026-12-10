<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\View;
use PHPUnit\Framework\TestCase;

/**
 * Les pages d'erreur 403/404 (app/views/errors/) doivent utiliser le même layout
 * que le reste du site (même en-tête), afficher un message clair et un lien
 * de retour à l'accueil — jamais le message brut de Flight.
 */
class ErrorPagesTest extends TestCase
{
    private function renderError(int $code, string $detail = ''): string
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        return $view->render('errors/' . $code, [
            'detail' => $detail,
            'user' => null,
            'csrf' => 'test-csrf',
            'flash' => null,
            'clinic_name' => 'Clinique vétérinaire',
            'base_url' => '/',
            'csp_nonce' => 'test-nonce',
        ]);
    }

    public function test404PageUsesSiteLayoutShowsMessageAndLinksHome(): void
    {
        $html = $this->renderError(404, 'Client introuvable.');
        $this->assertStringContainsString('<html', $html);
        $this->assertStringContainsString('site-header', $html); // même en-tête que le reste du site
        $this->assertStringContainsString('404', $html);
        $this->assertStringContainsString('Client introuvable.', $html);
        $this->assertStringContainsString('href="/"', $html);
    }

    public function test403PageUsesSiteLayoutShowsMessageAndLinksHome(): void
    {
        $html = $this->renderError(403, 'Accès interdit : droits insuffisants.');
        $this->assertStringContainsString('<html', $html);
        $this->assertStringContainsString('site-header', $html);
        $this->assertStringContainsString('403', $html);
        $this->assertStringContainsString('Accès interdit', $html);
        $this->assertStringContainsString('href="/"', $html);
    }

    public function testErrorDetailIsEscaped(): void
    {
        $html = $this->renderError(404, '<script>alert(1)</script>');
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testEmptyDetailShowsNoDetailParagraph(): void
    {
        // Le pied de page utilise aussi la classe "muted" : on compare le nombre
        // d'occurrences avec/sans détail plutôt que son absence totale.
        $withoutDetail = $this->renderError(404, '');
        $withDetail = $this->renderError(404, 'Client introuvable.');
        $this->assertSame(
            substr_count($withoutDetail, 'class="muted"') + 1,
            substr_count($withDetail, 'class="muted"')
        );
    }
}
