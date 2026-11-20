<?php
declare(strict_types=1);

namespace App\Infrastructure\Catalog\Http;

use App\Application\Catalog\BrowseCatalog\BrowseServiceCatalogUseCase;
use App\Domain\Catalog\Repositories\ServiceRepositoryInterface;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;

/**
 * BrowseCatalogController
 *
 * Controlador HTTP para el catálogo público de servicios.
 *  - GET /api/v1/catalog/services        → Listado paginado con filtros
 *  - GET /api/v1/catalog/services/{id}   → Detalle completo de un servicio (F-09)
 *
 * Query Params (handle):
 *   - page        (int)    Página actual, default 1
 *   - per_page    (int)    Registros por página, default 15
 *   - search      (string) Filtro LIKE por nombre del servicio
 *   - category_id (int)    Filtro por categoría
 *   - is_active   (bool)   Filtro por estado (true/false/1/0)
 *
 * Cumple:
 *  - Skill 1  — strict_types, inyección por constructor, tipado completo.
 *  - Skill 4  — Errores formateados bajo RFC 7807 (application/problem+json).
 *  - Skill 10 — Casteo explícito defensivo y sanitización perimetral de inputs.
 *  - Skill 12 — Hidratación eficiente, sin consultas N+1.
 */
final class BrowseCatalogController
{
    public function __construct(
        private readonly BrowseServiceCatalogUseCase $browseUseCase,
        private readonly ServiceRepositoryInterface $serviceRepository
    ) {}

    /**
     * GET /api/v1/catalog/services — Listado paginado con filtros.
     *
     * @param array<string, mixed> $params Parámetros de ruta inyectados por Router.
     */
    public function handle(array $params = []): void
    {
        // Skill 10 — Casteo explícito defensivo en la periferia
        $page       = max(1, (int) ($_GET['page'] ?? 1));
        $perPage    = min(100, max(1, (int) ($_GET['per_page'] ?? 15)));
        $search     = trim((string) ($_GET['search'] ?? ''));
        $categoryId = isset($_GET['category_id']) && $_GET['category_id'] !== ''
            ? (int) $_GET['category_id']
            : null;

        $professionalId = isset($_GET['professional_id']) && $_GET['professional_id'] !== ''
            ? (int) $_GET['professional_id']
            : null;

        // Filtrar por estado activo (Skill 10: Sanitización)
        $isActive = null;
        if (isset($_GET['is_active'])) {
            $param = strtolower(trim((string) $_GET['is_active']));
            if ($param === 'true' || $param === '1') {
                $isActive = true;
            } elseif ($param === 'false' || $param === '0') {
                $isActive = false;
            }
        }

        try {
            $result = $this->browseUseCase->execute($page, $perPage, $search, $categoryId, $isActive, $professionalId);

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Catálogo de servicios obtenido exitosamente.',
                data: $result['data'],
                meta: $result['meta']
            );
        } catch (\Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/internal-error',
                title: 'Error interno del servidor',
                detail: 'Ocurrió un error al consultar el catálogo de servicios.',
                instance: '/api/v1/catalog/services'
            );
        }
    }

    /**
     * GET /api/v1/catalog/services/{id} — Detalle completo de un servicio (F-09).
     *
     * Retorna todos los campos necesarios para el modal de detalle del cliente:
     * service_id, category_id, category_name, name, description, duration_minutes,
     * base_price, cleanup_margin_minutes, is_active, created_at, updated_at.
     *
     * @param array<string, mixed> $params Parámetros de ruta ({id} inyectado por Router).
     */
    public function show(array $params = []): void
    {
        $serviceId = (int) ($params['id'] ?? 0);
        $instance  = '/api/v1/catalog/services/' . $serviceId;

        // Skill 10 — Validación perimetral: ID debe ser entero positivo.
        if ($serviceId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-id',
                title: 'ID de servicio inválido',
                detail: 'El ID del servicio debe ser un número entero positivo.',
                instance: $instance
            );
            return;
        }

        try {
            $service = $this->serviceRepository->findById($serviceId);

            // Skill 4 — 404 explícito cuando el recurso no existe.
            if ($service === null) {
                GlobalExceptionHandler::emitRfc7807Response(
                    httpStatus: 404,
                    type: 'https://carolinamoraestetica.com/errors/not-found',
                    title: 'Servicio no encontrado',
                    detail: 'No se encontró ningún servicio con el identificador proporcionado.',
                    instance: $instance
                );
                return;
            }

            // Skill 4 — 200 con estructura de datos completa.
            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Detalle del servicio obtenido exitosamente.',
                data: $service
            );
        } catch (\Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/internal-error',
                title: 'Error interno del servidor',
                detail: 'Ocurrió un error al consultar el detalle del servicio.',
                instance: $instance
            );
        }
    }
}
