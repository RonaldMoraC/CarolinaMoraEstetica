<?php
declare(strict_types=1);

namespace App\Application\Media;

use App\Domain\Media\Repositories\MediaRepositoryInterface;
use App\Domain\Media\ValueObjects\UsageMoment;
use App\Infrastructure\Shared\Audit\AuditLogRepositoryInterface;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;

final class ManageServiceRecommendationsUseCase
{
    public function __construct(
        private readonly MediaRepositoryInterface $mediaRepository,
        private readonly AuditLogRepositoryInterface $auditLogRepository
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByService(int $serviceId): array
    {
        return $this->mediaRepository->getRecommendedProducts($serviceId);
    }

    public function upsert(
        int $serviceId,
        int $productId,
        UsageMoment $moment,
        int $displayOrder = 0,
        ?int $actorId = null
    ): void {
        $this->mediaRepository->upsertRecommendedProduct($serviceId, $productId, $moment, $displayOrder);

        $this->auditLogRepository->insert(
            actorId: $actorId,
            action: 'SERVICE_RECOMMENDATION_SAVED',
            entityType: 'service_recommended_product',
            entityId: "{$serviceId}:{$productId}",
            oldValues: [],
            newValues: ['service_id' => $serviceId, 'product_id' => $productId, 'usage_moment' => $moment->value]
        );
    }

    public function remove(int $serviceId, int $productId, ?int $actorId = null): void
    {
        if (!$this->mediaRepository->removeRecommendedProduct($serviceId, $productId)) {
            throw new NotFoundException('La recomendación de producto no existe para este servicio.');
        }

        $this->auditLogRepository->insert(
            actorId: $actorId,
            action: 'SERVICE_RECOMMENDATION_REMOVED',
            entityType: 'service_recommended_product',
            entityId: "{$serviceId}:{$productId}",
            oldValues: ['service_id' => $serviceId, 'product_id' => $productId],
            newValues: []
        );
    }
}
