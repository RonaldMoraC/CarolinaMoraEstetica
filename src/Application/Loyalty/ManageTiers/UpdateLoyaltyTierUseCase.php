<?php

declare(strict_types=1);

namespace App\Application\Loyalty\ManageTiers;

use App\Application\Shared\Audit\AuditService;
use App\Domain\Loyalty\Repositories\LoyaltyRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * UpdateLoyaltyTierUseCase
 *
 * Caso de Uso: Actualiza la configuración de un nivel de fidelidad (visitas mínimas,
 * porcentaje de descuento, beneficios, visibilidad) y emite un registro de auditoría forense.
 *
 * NOTA: Sin `final` para permitir mocking en PHPUnit.
 *
 * Skill 1: Tipado estricto e inyección de dependencias.
 * Skill 9: Trazabilidad y auditoría forense (system_audit_log).
 */
class UpdateLoyaltyTierUseCase
{
    public function __construct(
        private readonly LoyaltyRepositoryInterface $loyaltyRepository,
        private readonly ?AuditService $auditService = null
    ) {}

    /**
     * Ejecuta la actualización del escalafón de fidelidad.
     *
     * @param UpdateLoyaltyTierDTO $dto
     * @param int|null $actorUserId ID del usuario administrador que realiza el cambio
     * @return array<string, mixed> Tier actualizado
     * @throws DomainException
     */
    public function execute(UpdateLoyaltyTierDTO $dto, ?int $actorUserId = null): array
    {
        $existingTier = $this->loyaltyRepository->findTierById($dto->tierId);
        if ($existingTier === null) {
            throw new DomainException("El nivel de fidelidad con ID {$dto->tierId} no fue encontrado.");
        }

        $oldValues = $existingTier->toArray();
        $repoData = $dto->toRepositoryData();

        $success = $this->loyaltyRepository->updateTier($dto->tierId, $repoData);
        if (!$success) {
            throw new DomainException("No fue posible actualizar el nivel de fidelidad ID {$dto->tierId}.");
        }

        $updatedTier = $this->loyaltyRepository->findTierById($dto->tierId);
        $newValues = $updatedTier !== null ? $updatedTier->toArray() : $repoData;

        // Registrar en auditoría forense (Skill 9)
        if ($this->auditService !== null) {
            $this->auditService->record(
                actorId: $actorUserId,
                action: 'UPDATE_LOYALTY_TIER',
                entityType: 'loyalty_tier',
                entityId: $dto->tierId,
                oldValues: $oldValues,
                newValues: $newValues
            );
        }

        return $newValues;
    }
}
