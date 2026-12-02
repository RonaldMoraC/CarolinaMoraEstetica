<?php
declare(strict_types=1);

namespace App\Domain\Media\Entities;

use App\Domain\Media\ValueObjects\MediaSource;
use App\Domain\Media\ValueObjects\MediaType;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * MediaAsset — Entidad pura de Dominio (PHP 8.4)
 *
 * Representa una foto o video asociado a un servicio o producto.
 */
final readonly class MediaAsset
{
    public const int MAX_ITEMS_PER_OWNER    = 10;
    public const int MAX_IMAGE_SIZE_BYTES   = 5 * 1024 * 1024;   // 5 MB
    public const int MAX_VIDEO_SIZE_BYTES   = 30 * 1024 * 1024;  // 30 MB
    public const int MAX_VIDEO_DURATION_SEC = 60;

    public string $urlOrPath;
    public ?string $caption;

    public function __construct(
        public MediaType $mediaType,
        public MediaSource $sourceType,
        string $urlOrPath,
        public ?string $thumbnailPath = null,
        public ?string $mimeType = null,
        public ?int $fileSizeBytes = null,
        public ?int $durationSeconds = null,
        ?string $caption = null,
        public ?int $mediaId = null
    ) {
        $cleanUrl = trim($urlOrPath);
        if ($cleanUrl === '') {
            throw new DomainException('La ruta o URL del recurso multimedia no puede estar vacía.', 'Media');
        }

        if ($fileSizeBytes !== null && $fileSizeBytes < 0) {
            throw new DomainException('El tamaño del archivo multimedia no puede ser negativo.', 'Media');
        }

        if ($durationSeconds !== null && ($durationSeconds < 0 || $durationSeconds > self::MAX_VIDEO_DURATION_SEC)) {
            throw new DomainException(
                sprintf('La duración máxima permitida para videos locales es de %d segundos.', self::MAX_VIDEO_DURATION_SEC),
                'Media'
            );
        }

        $cleanCaption = $caption !== null ? trim($caption) : null;
        if ($cleanCaption !== null && mb_strlen($cleanCaption) > 255) {
            throw new DomainException('El pie de foto no puede superar los 255 caracteres.', 'Media');
        }

        $this->urlOrPath = $cleanUrl;
        $this->caption   = $cleanCaption === '' ? null : $cleanCaption;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'media_id'         => $this->mediaId,
            'media_type'       => $this->mediaType->value,
            'source_type'      => $this->sourceType->value,
            'url_or_path'      => $this->urlOrPath,
            'thumbnail_path'   => $this->thumbnailPath,
            'mime_type'        => $this->mimeType,
            'file_size_bytes'  => $this->fileSizeBytes,
            'duration_seconds' => $this->durationSeconds,
            'caption'          => $this->caption,
        ];
    }
}
