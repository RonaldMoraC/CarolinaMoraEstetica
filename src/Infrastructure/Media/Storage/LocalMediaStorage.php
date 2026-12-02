<?php
declare(strict_types=1);

namespace App\Infrastructure\Media\Storage;

use App\Domain\Media\Entities\MediaAsset;
use App\Domain\Media\Repositories\MediaStorageInterface;
use App\Domain\Media\ValueObjects\MediaType;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Shared\ValueObjects\UuidVO;

/**
 * LocalMediaStorage — Adaptador de almacenamiento local seguro (PHP 8.4)
 *
 * Cumple Skill 10 (Zero-Trust):
 *  - Validación de MIME real mediante finfo_file() (ignora extensión y $_FILES['type']).
 *  - Verificación de estructura de imagen real con getimagesize() / getimagesizefromstring().
 *  - Nombres aleatorios UUIDv4 (cero Path Traversal o colisiones).
 */
final class LocalMediaStorage implements MediaStorageInterface
{
    private const array IMAGE_MIME_MAP = [
        'image/webp' => 'webp',
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
    ];

    private const array VIDEO_MIME_MAP = [
        'video/mp4'  => 'mp4',
        'video/webm' => 'webm',
    ];

    private const int MAX_THUMB_BYTES = 524288; // 512 KB

    private readonly string $publicRootDir;

    public function __construct(?string $publicRootDir = null)
    {
        $root = $publicRootDir ?? dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'public';
        $this->publicRootDir = rtrim($root, '/\\');
    }

    #[\Override]
    public function storeUploadedFile(
        string $tmpFilePath,
        string $originalName,
        int $declaredSize,
        MediaType $expectedType
    ): array {
        if ($tmpFilePath === '' || !is_file($tmpFilePath) || !is_readable($tmpFilePath)) {
            throw new DomainException('El archivo temporal subido no es legible o no existe.', 'Media');
        }

        $realSize = filesize($tmpFilePath);
        if ($realSize === false || $realSize <= 0) {
            throw new DomainException('El archivo subido está vacío o corrupto.', 'Media');
        }

        $maxBytes = $expectedType === MediaType::IMAGE
            ? MediaAsset::MAX_IMAGE_SIZE_BYTES
            : MediaAsset::MAX_VIDEO_SIZE_BYTES;

        if ($realSize > $maxBytes) {
            $maxMb = (int) ($maxBytes / (1024 * 1024));
            throw new DomainException("El archivo supera el límite permitido de {$maxMb} MB.", 'Media');
        }

        $realMime = $this->detectMimeType($tmpFilePath);

        if ($expectedType === MediaType::IMAGE) {
            if (!isset(self::IMAGE_MIME_MAP[$realMime])) {
                throw new DomainException("Formato de imagen no permitido ({$realMime}). Solo se acepta WebP, JPEG o PNG.", 'Media');
            }
            if (@getimagesize($tmpFilePath) === false) {
                throw new DomainException('El archivo no corresponde a una imagen válida.', 'Media');
            }
            $ext    = self::IMAGE_MIME_MAP[$realMime];
            $subDir = 'images';
        } else {
            if (!isset(self::VIDEO_MIME_MAP[$realMime])) {
                throw new DomainException("Formato de video no permitido ({$realMime}). Solo se acepta MP4 o WebM.", 'Media');
            }
            $ext    = self::VIDEO_MIME_MAP[$realMime];
            $subDir = 'videos';
        }

        $targetDir = $this->ensureDirectory($subDir);
        $fileName  = UuidVO::generate()->toString() . '.' . $ext;
        $destPath  = $targetDir . DIRECTORY_SEPARATOR . $fileName;

        $moved = is_uploaded_file($tmpFilePath)
            ? move_uploaded_file($tmpFilePath, $destPath)
            : copy($tmpFilePath, $destPath);

        if (!$moved) {
            throw new \RuntimeException('No se pudo guardar el archivo multimedia en el almacenamiento.');
        }

        return [
            'relative_path'   => "storage/media/{$subDir}/{$fileName}",
            'mime_type'       => $realMime,
            'file_size_bytes' => $realSize,
        ];
    }

    #[\Override]
    public function storeThumbnailDataUrl(string $base64DataUrl): ?string
    {
        $trimmed = trim($base64DataUrl);
        if ($trimmed === '') {
            return null;
        }

        if (!preg_match('/^data:(image\/(?:webp|jpeg|png));base64,([A-Za-z0-9+\/=]+)$/', $trimmed, $matches)) {
            throw new DomainException('La miniatura del video debe ser una imagen WebP, JPEG o PNG válida.', 'Media');
        }

        $mime   = $matches[1];
        $binary = base64_decode($matches[2], true);
        if ($binary === false || $binary === '' || strlen($binary) > self::MAX_THUMB_BYTES) {
            throw new DomainException('La miniatura del video es inválida o supera los 512 KB.', 'Media');
        }

        if (@getimagesizefromstring($binary) === false) {
            throw new DomainException('La miniatura del video no contiene datos de imagen válidos.', 'Media');
        }

        $ext       = self::IMAGE_MIME_MAP[$mime] ?? 'webp';
        $targetDir = $this->ensureDirectory('thumbs');
        $fileName  = UuidVO::generate()->toString() . '.' . $ext;
        $destPath  = $targetDir . DIRECTORY_SEPARATOR . $fileName;

        if (file_put_contents($destPath, $binary) === false) {
            throw new \RuntimeException('No se pudo guardar la miniatura del video.');
        }

        return "storage/media/thumbs/{$fileName}";
    }

    #[\Override]
    public function deleteFileIfExists(string $relativePath): void
    {
        $normalized = str_replace('\\', '/', ltrim(trim($relativePath), '/'));
        if (!str_starts_with($normalized, 'storage/media/') || str_contains($normalized, '..')) {
            return;
        }

        $mediaBase = realpath($this->publicRootDir . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'media');
        $fullPath  = realpath($this->publicRootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized));

        if ($mediaBase === false || $fullPath === false) {
            return;
        }

        if (str_starts_with($fullPath, $mediaBase . DIRECTORY_SEPARATOR) && is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    private function detectMimeType(string $filePath): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            throw new \RuntimeException('Extensión fileinfo no disponible en PHP.');
        }
        $mime = finfo_file($finfo, $filePath);
        finfo_close($finfo);

        return is_string($mime) ? $mime : 'application/octet-stream';
    }

    private function ensureDirectory(string $subDir): string
    {
        $dir = $this->publicRootDir
            . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'media'
            . DIRECTORY_SEPARATOR . $subDir;

        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException("No se pudo crear el directorio de almacenamiento: {$subDir}");
        }

        return $dir;
    }
}
