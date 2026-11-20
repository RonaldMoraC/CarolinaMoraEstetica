<?php
declare(strict_types=1);

namespace App\Application\Catalog\GetProfessionalsByService;

use App\Domain\Staffing\Repositories\StaffingRepositoryInterface;

/**
 * GetProfessionalsByServiceUseCase
 * 
 * Recupera la lista de profesionales habilitados para un servicio específico.
 *
 * NOTA: Sin final para permitir mocking en PHPUnit.
 */
readonly class GetProfessionalsByServiceUseCase
{
    public function __construct(
        private StaffingRepositoryInterface $staffingRepository
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function execute(int $serviceId): array
    {
        return $this->staffingRepository->findProfessionalsByService($serviceId);
    }
}
