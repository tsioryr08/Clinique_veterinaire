<?php

declare(strict_types=1);

namespace App\Utils;

use flight\net\UploadedFile;

/**
 * Valide et recompresse une photo d'animal envoyée par formulaire :
 * jamais l'original n'est conservé (taille, EXIF/GPS retirés), le fichier
 * stocké est toujours un WebP (ou JPEG si WebP indisponible dans GD)
 * généré par GD à partir des pixels décodés, redimensionné à 800 px max.
 */
final class PhotoProcessor
{
    public const MAX_UPLOAD_BYTES = 5 * 1024 * 1024; // 5 Mo à l'envoi, avant recompression
    public const MAX_DIMENSION = 800;
    public const MAX_FINAL_BYTES = 150 * 1024;
    private const QUALITY_STEPS = [75, 70, 65, 60];

    private const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp'];

    public static function available(): bool
    {
        return extension_loaded('gd');
    }

    /**
     * @return array{ok:bool,skip:bool,filename:?string,original_name:?string,error:?string}
     */
    public static function process(UploadedFile $file, string $storageDir): array
    {
        if ($file->getError() === UPLOAD_ERR_NO_FILE) {
            return self::result(skip: true); // champ laissé vide : jamais une erreur
        }

        $clientName = $file->getClientFilename();

        if ($file->getError() !== UPLOAD_ERR_OK) {
            return self::result(error: "$clientName : échec de l'envoi (" . self::errorLabel($file->getError()) . ')');
        }

        if ($file->getSize() > self::MAX_UPLOAD_BYTES) {
            return self::result(error: "$clientName : fichier trop lourd, 5 Mo maximum");
        }

        $tmp = $file->getTempName();
        if (!is_file($tmp)) {
            return self::result(error: "$clientName : fichier temporaire introuvable");
        }

        // Type réel contrôlé par le contenu, jamais par l'extension ou le Content-Type envoyé par le client.
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($tmp);
        if (!in_array($realMime, self::ALLOWED_MIME, true)) {
            return self::result(error: "$clientName : format non autorisé (JPEG, PNG ou WebP uniquement)");
        }

        $info = @getimagesize($tmp);
        if ($info === false) {
            return self::result(error: "$clientName : ce n'est pas une image valide");
        }
        [$width, $height, $type] = $info;
        if (!in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return self::result(error: "$clientName : format non autorisé (JPEG, PNG ou WebP uniquement)");
        }

        $source = self::loadImage($tmp, $type);
        if ($source === null) {
            return self::result(error: "$clientName : image illisible");
        }

        if ($type === IMAGETYPE_JPEG) {
            $source = self::applyExifOrientation($source, $tmp);
        }

        $resized = self::resize($source, $width, $height);
        if ($source !== $resized) {
            imagedestroy($source);
        }

        $useWebp = function_exists('imagewebp');
        $extension = $useWebp ? 'webp' : 'jpg';
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $path = rtrim($storageDir, '/\\') . DIRECTORY_SEPARATOR . $filename;

        $saved = self::saveWithinSizeBudget($resized, $path, $useWebp);
        imagedestroy($resized);

        if (!$saved) {
            return self::result(error: "$clientName : échec de l'enregistrement de l'image");
        }

        return self::result(ok: true, filename: $filename, originalName: $clientName);
    }

    /** @return array{ok:bool,skip:bool,filename:?string,original_name:?string,error:?string} */
    private static function result(
        bool $ok = false,
        bool $skip = false,
        ?string $filename = null,
        ?string $originalName = null,
        ?string $error = null
    ): array {
        return ['ok' => $ok, 'skip' => $skip, 'filename' => $filename, 'original_name' => $originalName, 'error' => $error];
    }

    private static function loadImage(string $path, int $type): ?\GdImage
    {
        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };
        return $image !== false ? $image : null;
    }

    private static function applyExifOrientation(\GdImage $image, string $path): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? ($exif['Orientation'] ?? 1) : 1;
        if (!is_int($orientation) || $orientation === 1) {
            return $image;
        }
        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };
        if ($rotated !== false && $rotated !== $image) {
            imagedestroy($image);
            return $rotated;
        }
        return $image;
    }

    private static function resize(\GdImage $source, int $width, int $height): \GdImage
    {
        $largest = max($width, $height);
        if ($largest <= self::MAX_DIMENSION) {
            return $source; // jamais d'agrandissement
        }
        $ratio = self::MAX_DIMENSION / $largest;
        $newWidth = max(1, (int) round($width * $ratio));
        $newHeight = max(1, (int) round($height * $ratio));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        return $canvas;
    }

    /** Enregistre l'image en réduisant la qualité par paliers jusqu'à passer sous MAX_FINAL_BYTES. */
    private static function saveWithinSizeBudget(\GdImage $image, string $path, bool $useWebp): bool
    {
        foreach (self::QUALITY_STEPS as $quality) {
            $ok = $useWebp ? @imagewebp($image, $path, $quality) : @imagejpeg($image, $path, $quality);
            if (!$ok) {
                return false;
            }
            if ((int) @filesize($path) <= self::MAX_FINAL_BYTES) {
                return true;
            }
        }
        return is_file($path); // dernier palier déjà écrit : on garde le meilleur résultat obtenu
    }

    private static function errorLabel(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'fichier trop lourd',
            UPLOAD_ERR_PARTIAL => 'envoi interrompu',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION => 'erreur serveur',
            default => 'erreur inconnue',
        };
    }
}
