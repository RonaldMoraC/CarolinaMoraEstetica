<?php
declare(strict_types=1);

namespace App\Application\Media;

use App\Domain\Media\Repositories\MediaRepositoryInterface;
use App\Domain\Media\Repositories\MediaStorageInterface;
use App\Domain\Media\ValueObjects\MediaOwnerType;
use App\Domain\Media\ValueObjects\MediaSource;
use App\Infrastructure\Shared\Audit\AuditLogRepositoryInterface;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;

final class ManageMediaGalleryUseCase
{
    public function __construct(
        private readonly MediaRepositoryInterface $mediaRepository,
        private readonly MediaStorageInterface $mediaStorage,
        private readonly AuditLogRepositoryInterface $auditLogRepository
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByOwner(MediaOwnerType $ownerType, int $ownerId): array
    {
        return $this->mediaRepository->findByOwner($ownerType, $ownerId);
    }

    public function setCover(MediaOwnerType $ownerType, int $ownerId, int $mediaId, ?int $actorId = null): void
    {
        if (!$this->mediaRepository->setCover($ownerType, $ownerId, $mediaId)) {
            throw new NotFoundException('El recurso multimedia especificado no pertenece a este elemento.');
        }

        $this->auditLogRepository->insert(
            actorId: $actorId,
            action: 'MEDIA_COVER_UPDATED',
            entityType: strtolower($ownerType->value) . '_media',
            entityId: $mediaId,
            oldValues: [],
            newValues: ['owner_id' => $ownerId, 'is_cover' => true]
        );
    }

    /**
     * @param array<int, int> $orderedMediaIds
     */
    public function reorder(MediaOwnerType $ownerType, int $ownerId, array $orderedMediaIds, ?int $actorId = null): void
    {
        $this->mediaRepository->reorder($ownerType, $ownerId, $orderedMediaIds);

        $this->auditLogRepository->insert(
            actorId: $actorId,
            action: 'MEDIA_REORDERED',
            entityType: strtolower($ownerType->value) . '_media',
            entityId: $ownerId,
            oldValues: [],
            newValues: ['order' => array_values($orderedMediaIds)]
        );
    }

    public function delete(int $mediaId, ?int $actorId = null): void
    {
        $deleted = $this->mediaRepository->deleteMedia($mediaId);
        if ($deleted === null) {
            throw new NotFoundException("Recurso multimedia #{$mediaId} no encontrado.");
        }

        if (($deleted['source_type'] ?? '') === MediaSource::LOCAL_UPLOAD->value) {
            $this->mediaStorage->deleteFileIfExists((string) ($deleted['url_or_path'] ?? ''));
        }
        if (!empty($deleted['thumbnail_path'])) {
            $this->mediaStorage->deleteFileIfExists((string) $deleted['thumbnail_path']);
        }

        $this->auditLogRepository->insert(
            actorId: $actorId,
            action: 'MEDIA_DELETED',
            entityType: 'media_asset',
            entityId: $mediaId,
            oldValues: $deleted,
            newValues: []
        );
    }
}
