<?php
declare(strict_types=1);

namespace App\Domain\Media\Repositories;

use App\Domain\Media\Entities\MediaAsset;
use App\Domain\Media\ValueObjects\MediaOwnerType;
use App\Domain\Media\ValueObjects\UsageMoment;

interface MediaRepositoryInterface
{
    public function countByOwner(MediaOwnerType $ownerType, int $ownerId): int;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByOwner(MediaOwnerType $ownerType, int $ownerId): array;

    /**
     * Skill 12 (Eager Loading): carga en una sola consulta las portadas y conteos
     * de múltiples servicios o productos sin caer en N+1.
     *
     * @param array<int, int> $ownerIds
     * @return array<int, array{cover: ?array<string, mixed>, count: int, has_video: bool}>
     */
    public function findCoversByOwnerIds(MediaOwnerType $ownerType, array $ownerIds): array;

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $mediaId): ?array;

    public function attachToOwner(
        MediaOwnerType $ownerType,
        int $ownerId,
        MediaAsset $asset,
        bool $isCover = false
    ): int;

    public function setCover(MediaOwnerType $ownerType, int $ownerId, int $mediaId): bool;

    /**
     * @param array<int, int> $orderedMediaIds
     */
    public function reorder(MediaOwnerType $ownerType, int $ownerId, array $orderedMediaIds): void;

    /**
     * Desvincula y elimina el registro si ya no tiene referencias.
     * Retorna los metadatos del recurso eliminado para limpieza física en storage.
     *
     * @return array<string, mixed>|null
     */
    public function deleteMedia(int $mediaId): ?array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getRecommendedProducts(int $serviceId): array;

    /**
     * @param array<int, int> $serviceIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function getRecommendedProductsByServiceIds(array $serviceIds): array;

    public function upsertRecommendedProduct(
        int $serviceId,
        int $productId,
        UsageMoment $moment,
        int $displayOrder = 0
    ): void;

    public function removeRecommendedProduct(int $serviceId, int $productId): bool;

    public function incrementProductPurchase(int $serviceId, int $productId): void;
}
