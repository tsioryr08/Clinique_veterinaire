<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\View;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * App\Utils\View est le remplacement maison de Twig : rendu en deux passes
 * (vue -> $content -> layout) et vérification que le template reste sous
 * app/views/ (équivalent de flight.views.restrict_to_path).
 */
class ViewTest extends TestCase
{
    /** @var string */
    private $dir;

    /** @var string */
    private $outsideDir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/clinique_views_' . uniqid('', true);
        $this->outsideDir = sys_get_temp_dir() . '/clinique_outside_' . uniqid('', true);
        mkdir($this->dir, 0775, true);
        mkdir($this->dir . '/sub', 0775, true);
        mkdir($this->outsideDir, 0775, true);

        file_put_contents($this->dir . '/layout.php', '[<?= $title ?? "sans titre" ?>]<?= $content ?>');
        file_put_contents($this->dir . '/page.php', '<?php $title = "Ma page"; ?>Bonjour <?= $name ?>');
        file_put_contents($this->dir . '/fragment.php', 'Fragment seul');
        file_put_contents($this->dir . '/sub/page.php', 'Sous-dossier');
        file_put_contents($this->outsideDir . '/secret.php', 'SECRET');
    }

    protected function tearDown(): void
    {
        // @ : best-effort sur des dossiers temporaires (un antivirus/indexeur Windows
        // peut brièvement verrouiller un fichier qui vient d'être créé) ; le contenu
        // du test ne dépend pas de la réussite du nettoyage.
        foreach ([$this->dir . '/sub', $this->dir, $this->outsideDir] as $d) {
            foreach (glob($d . '/*') ?: [] as $f) {
                @unlink($f);
            }
        }
        @rmdir($this->dir . '/sub');
        @rmdir($this->dir);
        @rmdir($this->outsideDir);
    }

    public function testRenderWrapsContentInLayoutAndPropagatesTitle(): void
    {
        $view = new View($this->dir);
        $html = $view->render('page', ['name' => 'Hanta']);

        $this->assertSame('[Ma page]Bonjour Hanta', $html);
    }

    public function testRenderWithoutLayoutReturnsFragmentOnly(): void
    {
        $view = new View($this->dir);
        $html = $view->render('fragment', ['layout' => null]);

        $this->assertSame('Fragment seul', $html);
    }

    public function testRenderResolvesSubdirectoryTemplate(): void
    {
        $view = new View($this->dir);
        $html = $view->render('sub/page', ['layout' => null]);

        $this->assertSame('Sous-dossier', $html);
    }

    public function testRenderRejectsTemplateOutsideViewsPath(): void
    {
        $view = new View($this->dir);
        $traversal = '../' . basename($this->outsideDir) . '/secret';

        $this->expectException(RuntimeException::class);
        $view->render($traversal, ['layout' => null]);
    }
}
