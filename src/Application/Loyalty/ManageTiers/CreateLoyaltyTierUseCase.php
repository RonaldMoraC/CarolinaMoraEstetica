<?php

declare(strict_types=1);

namespace App\Application\Loyalty\ManageTiers;

use App\Application\Shared\Audit\AuditService;
use App\Domain\Loyalty\Repositories\LoyaltyRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * CreateLoyaltyTierUseCase
 *
 * Caso de Uso: Crea un nuevo escalafón (tier) en el programa de fidelidad
 * garantizando unicidad de código y emitiendo registro de auditoría forense.
 *
 * NOTA: Sin `final` para permitir mocking en PHPUnit.
 *
 * Skill 1: Tipado estricto e inyección de dependencias.
 * Skill 9: Trazabilidad y auditoría forense (system_audit_log).
 */
class CreateLoyaltyTierUseCase
{
    public function __construct(
        private readonly LoyaltyRepositoryInterface $loyaltyRepository,
        private readonly ?AuditService $auditService = null
    ) {}

    /**
     * Ejecuta la creación del nuevo escalafón de fidelidad.
     *
     * @param CreateLoyaltyTierDTO $dto
     * @param int|null $actorUserId ID del administrador que crea el nivel
     * @return array<string, mixed> Tier creado
     * @throws DomainException
     */
    public function execute(CreateLoyaltyTierDTO $dto, ?int $actorUserId = null): array
    {
        $existingByCode = $this->loyaltyRepository->findTierByCode($dto->code);
        if ($existingByCode !== null) {
            throw new DomainException("Ya existe un nivel de fidelidad con el código '{$dto->code}'.");
        }

        $repoData = $dto->toRepositoryData();
        $newTierId = $this->loyaltyRepository->createTier($repoData);

        if ($newTierId <= 0) {
            throw new DomainException('No fue posible registrar el nuevo nivel de fidelidad.');
        }

        $createdTier = $this->loyaltyRepository->findTierById($newTierId);
        $newValues = $createdTier !== null
            ? $createdTier->toArray()
            : array_merge(['tier_id' => $newTierId], $repoData);

        // Registrar en auditoría forense (Skill 9)
        if ($this->auditService !== null) {
            $this->auditService->record(
                actorId: $actorUserId,
                action: 'CREATE_LOYALTY_TIER',
                entityType: 'loyalty_tier',
                entityId: $newTierId,
                oldValues: null,
                newValues: $newValues
            );
        }

        return $newValues;
    }
}
