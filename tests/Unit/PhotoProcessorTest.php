<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\PhotoProcessor;
use flight\net\UploadedFile;
use PHPUnit\Framework\TestCase;

/**
 * Couvre la validation des photos d'animaux (poids, type réel, fichier corrompu)
 * — tout ce qui se vérifie avant d'avoir besoin de GD pour recompresser.
 *
 * GD n'est pas chargé sur cette machine (voir le récapitulatif livré à l'utilisateur) :
 * le chemin "recompression réussie -> WebP < 150 Ko" n'est donc pas exécutable ici et
 * est marqué "skipped" plutôt que simulé. PhotoProcessor::process() suppose que
 * l'appelant a déjà vérifié PhotoProcessor::available() (c'est ce que fait
 * AnimalController), donc ces tests de validation restent valables sans GD : ils ne
 * dépassent jamais le point où une fonction GD serait appelée.
 */
class PhotoProcessorTest extends TestCase
{
    /** @var array<int,string> */
    private array $tmpFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tmpFiles as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        $this->tmpFiles = [];
    }

    private function tempFileWithContent(string $content): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'photo_test_');
        file_put_contents($path, $content);
        $this->tmpFiles[] = $path;
        return $path;
    }

    public function testEmptyFieldIsSkippedNotAnError(): void
    {
        $file = new UploadedFile('', '', 0, '', UPLOAD_ERR_NO_FILE);
        $result = PhotoProcessor::process($file, sys_get_temp_dir());
        $this->assertTrue($result['skip']);
        $this->assertFalse($result['ok']);
        $this->assertNull($result['error']);
    }

    public function testUploadErrorIsReportedAsError(): void
    {
        $file = new UploadedFile('photo.jpg', 'image/jpeg', 1000, '', UPLOAD_ERR_PARTIAL);
        $result = PhotoProcessor::process($file, sys_get_temp_dir());
        $this->assertFalse($result['skip']);
        $this->assertFalse($result['ok']);
        $this->assertNotNull($result['error']);
    }

    public function testOversizedFileIsRejectedBeforeReadingContent(): void
    {
        $tmp = $this->tempFileWithContent('peu importe le contenu ici');
        // getSize() reflète la taille déclarée par le client, indépendamment du fichier réel.
        $file = new UploadedFile('photo_telephone.jpg', 'image/jpeg', 6 * 1024 * 1024, $tmp, UPLOAD_ERR_OK);
        $result = PhotoProcessor::process($file, sys_get_temp_dir());
        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('trop lourd', (string) $result['error']);
    }

    public function testNonImageFileIsRejectedByRealMimeType(): void
    {
        // Un PDF (ou n'importe quel contenu non-image) : finfo détecte le vrai type, jamais l'extension.
        $tmp = $this->tempFileWithContent("%PDF-1.4\n%fake pdf content for test\n");
        $file = new UploadedFile('photo.jpg', 'image/jpeg', (int) filesize($tmp), $tmp, UPLOAD_ERR_OK);
        $result = PhotoProcessor::process($file, sys_get_temp_dir());
        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('format non autorisé', (string) $result['error']);
    }

    public function testPhpFileRenamedToJpgIsRejected(): void
    {
        // Le scénario explicitement demandé : un .php renommé en .jpg doit être refusé
        // par le vrai type (finfo), jamais accepté sur la foi de l'extension ".jpg".
        $tmp = $this->tempFileWithContent("<?php system(\$_GET['cmd']); ?>");
        $file = new UploadedFile('malicious.jpg', 'image/jpeg', (int) filesize($tmp), $tmp, UPLOAD_ERR_OK);
        $result = PhotoProcessor::process($file, sys_get_temp_dir());
        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('format non autorisé', (string) $result['error']);
    }

    public function testSvgIsRejectedEvenThoughItIsTextuallyAnImageFormat(): void
    {
        $tmp = $this->tempFileWithContent('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $file = new UploadedFile('photo.svg', 'image/svg+xml', (int) filesize($tmp), $tmp, UPLOAD_ERR_OK);
        $result = PhotoProcessor::process($file, sys_get_temp_dir());
        $this->assertFalse($result['ok']);
    }

    public function testCorruptImageDataIsRejected(): void
    {
        // En-tête JPEG plausible pour finfo, mais pas une image décodable par getimagesize/GD.
        $tmp = $this->tempFileWithContent("\xFF\xD8\xFF\xE0" . 'contenu corrompu, pas une vraie image');
        $file = new UploadedFile('photo.jpg', 'image/jpeg', (int) filesize($tmp), $tmp, UPLOAD_ERR_OK);
        $result = PhotoProcessor::process($file, sys_get_temp_dir());
        $this->assertFalse($result['ok']);
    }

    public function testGdAvailabilityReflectsExtensionLoaded(): void
    {
        $this->assertSame(extension_loaded('gd'), PhotoProcessor::available());
    }

    public function testSuccessfulRecompressionProducesSmallWebpUnder150Kb(): void
    {
        if (!PhotoProcessor::available()) {
            $this->markTestSkipped(
                'GD non chargé sur cet environnement : le chemin de recompression réussie '
                . '(redimensionnement + encodage WebP) ne peut pas être exécuté ici. '
                . 'À revérifier manuellement une fois GD activé (voir récapitulatif).'
            );
        }
        $large = imagecreatetruecolor(3000, 2000);
        $color = imagecolorallocate($large, 120, 180, 90);
        imagefill($large, 0, 0, $color !== false ? $color : 0);
        $tmp = (string) tempnam(sys_get_temp_dir(), 'photo_src_') . '.jpg';
        $this->tmpFiles[] = $tmp;
        imagejpeg($large, $tmp, 95);
        imagedestroy($large);

        $file = new UploadedFile('grande_photo.jpg', 'image/jpeg', (int) filesize($tmp), $tmp, UPLOAD_ERR_OK);
        $storageDir = sys_get_temp_dir();
        $result = PhotoProcessor::process($file, $storageDir);

        $this->assertTrue($result['ok']);
        $path = $storageDir . DIRECTORY_SEPARATOR . $result['filename'];
        $this->tmpFiles[] = $path;
        $this->assertLessThanOrEqual(150 * 1024, filesize($path));
        $info = getimagesize($path);
        $this->assertNotFalse($info);
        $this->assertLessThanOrEqual(800, max($info[0], $info[1]));
    }
}
