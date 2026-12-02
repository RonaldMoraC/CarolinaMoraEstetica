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

final class AttachExternalMediaUseCase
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
        string $externalUrl,
        ?string $thumbnailDataUrl = null,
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

        $cleanUrl = trim($externalUrl);
        if (filter_var($cleanUrl, FILTER_VALIDATE_URL) === false || !preg_match('/^https?:\/\//i', $cleanUrl)) {
            throw new DomainException('La URL externa debe ser válida y comenzar por http:// o https://.', 'Media');
        }

        $thumbPath = ($thumbnailDataUrl !== null && trim($thumbnailDataUrl) !== '')
            ? $this->mediaStorage->storeThumbnailDataUrl($thumbnailDataUrl)
            : null;

        $asset = new MediaAsset(
            mediaType: $mediaType,
            sourceType: MediaSource::EXTERNAL_URL,
            urlOrPath: $cleanUrl,
            thumbnailPath: $thumbPath,
            caption: $caption
        );

        $mediaId = $this->mediaRepository->attachToOwner($ownerType, $ownerId, $asset, $isCover);

        $this->auditLogRepository->insert(
            actorId: $actorId,
            action: 'MEDIA_EXTERNAL_ATTACHED',
            entityType: strtolower($ownerType->value) . '_media',
            entityId: $mediaId,
            oldValues: [],
            newValues: [
                'owner_type' => $ownerType->value,
                'owner_id'   => $ownerId,
                'media_type' => $mediaType->value,
                'url'        => $cleanUrl,
            ]
        );

        return [
            'media_id'       => $mediaId,
            'media_type'     => $mediaType->value,
            'source_type'    => MediaSource::EXTERNAL_URL->value,
            'url_or_path'    => $cleanUrl,
            'thumbnail_path' => $thumbPath,
            'caption'        => $asset->caption,
            'is_cover'       => $isCover || $currentCount === 0,
        ];
    }
}
