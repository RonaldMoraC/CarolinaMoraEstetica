<?php declare(strict_types=1);

namespace App\Infrastructure\Catalog\Http;

use App\Domain\Catalog\Repositories\BranchRepositoryInterface;
use App\Infrastructure\Shared\Helpers\ResponseHelper;

/**
 * GetBranchesController
 *
 * Controlador HTTP para GET /api/v1/catalog/branches.
 * Retorna las sedes / sucursales activas de la estética para reserva de citas y geolocalización.
 *
 * Cumple:
 *  - Skill 1: strict_types=1, Clean Architecture, inyección por constructor.
 *  - Skill 4: Respuestas normalizadas con ResponseHelper.
 *  - Skill 10: Zero-Trust y salida estructurada.
 */
final class GetBranchesController
{
    public function __construct(
        private readonly BranchRepositoryInterface $branchRepository
    ) {}

    /**
     * GET /api/v1/catalog/branches
     *
     * @param array<string, mixed> $params Parámetros de ruta inyectados por el Router.
     */
    public function handle(array $params = []): void
    {
        try {
            $branches = $this->branchRepository->findAll();

            // Filtrar únicamente sucursales activas si existe el campo
            $activeBranches = array_values(array_filter($branches, function (array $b): bool {
                return !isset($b['is_active']) || (int) $b['is_active'] === 1;
            }));

            // Si la base de datos no tiene registros activos, proveer la sede canónica por defecto
            if (empty($activeBranches)) {
                $activeBranches = [
                    [
                        'branch_id' => 1,
                        'name'      => 'Carolina Mora Estética y SPA',
                        'address'   => 'Sede Principal',
                        'phone'     => '',
                        'is_active' => 1,
                    ]
                ];
            }

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Sucursales obtenidas exitosamente.',
                data: $activeBranches
            );
        } catch (\Throwable $e) {
            ResponseHelper::json(
                statusCode: 500,
                success: false,
                message: 'Error interno al consultar las sucursales.',
                data: []
            );
        }
    }
}
