<?php
declare(strict_types=1);

namespace App\Application\Media;

use App\Domain\Media\Entities\MediaAsset;
use App\Domain\Media\Repositories\MediaRepositoryInterface;
use App\Domain\Media\Repositories\MediaStorageInterface;
use App\Domain\Media\ValueObjects\MediaOwnerType;
use App\Domain\Media\ValueObjects\MediaSource;
use App\Domain\Media\ValueObjects\MediaType;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Audit\AuditLogRepositoryInterface;

final class UploadMediaUseCase
{
    public function __construct(
        private readonly MediaRepositoryInterface $mediaRepository,
        private readonly MediaStorageInterface $mediaStorage,
        private readonly AuditLogRepositoryInterface $auditLogRepository
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(
        MediaOwnerType $ownerType,
        int $ownerId,
        MediaType $mediaType,
        string $tmpFilePath,
        string $originalName,
        int $declaredSize,
        ?string $thumbnailDataUrl = null,
        ?int $durationSeconds = null,
        ?string $caption = null,
        bool $isCover = false,
        ?int $actorId = null
    ): array {
        if ($ownerId <= 0) {
            throw new DomainException('Identificador de servicio o producto inválido.', 'Media');
        }

        $currentCount = $this->mediaRepository->countByOwner($ownerType, $ownerId);
        if ($currentCount >= MediaAsset::MAX_ITEMS_PER_OWNER) {
            throw new DomainException(
                sprintf('Máximo %d archivos multimedia permitidos por elemento.', MediaAsset::MAX_ITEMS_PER_OWNER),
                'Media'
            );
        }

        $stored = $this->mediaStorage->storeUploadedFile($tmpFilePath, $originalName, $declaredSize, $mediaType);
        $thumbPath = ($mediaType === MediaType::VIDEO && $thumbnailDataUrl !== null && trim($thumbnailDataUrl) !== '')
            ? $this->mediaStorage->storeThumbnailDataUrl($thumbnailDataUrl)
            : null;

        try {
            $asset = new MediaAsset(
                mediaType: $mediaType,
                sourceType: MediaSource::LOCAL_UPLOAD,
                urlOrPath: $stored['relative_path'],
                thumbnailPath: $thumbPath,
                mimeType: $stored['mime_type'],
                fileSizeBytes: $stored['file_size_bytes'],
                durationSeconds: $durationSeconds,
                caption: $caption
            );

            $mediaId = $this->mediaRepository->attachToOwner($ownerType, $ownerId, $asset, $isCover);
        } catch (\Throwable $e) {
            // Limpiar archivos físicos huérfanos si falla la persistencia en BD
            $this->mediaStorage->deleteFileIfExists($stored['relative_path']);
            if ($thumbPath !== null) {
                $this->mediaStorage->deleteFileIfExists($thumbPath);
            }
            throw $e;
        }

        $this->auditLogRepository->insert(
            actorId: $actorId,
            action: 'MEDIA_UPLOADED',
            entityType: strtolower($ownerType->value) . '_media',
            entityId: $mediaId,
            oldValues: [],
            newValues: [
                'owner_type' => $ownerType->value,
                'owner_id'   => $ownerId,
                'media_type' => $mediaType->value,
                'path'       => $stored['relative_path'],
            ]
        );

        return [
            'media_id'         => $mediaId,
            'media_type'       => $mediaType->value,
            'source_type'      => MediaSource::LOCAL_UPLOAD->value,
            'url_or_path'      => $stored['relative_path'],
            'thumbnail_path'   => $thumbPath,
            'mime_type'        => $stored['mime_type'],
            'file_size_bytes'  => $stored['file_size_bytes'],
            'duration_seconds' => $durationSeconds,
            'caption'          => $asset->caption,
            'is_cover'         => $isCover || $currentCount === 0,
        ];
    }
}
