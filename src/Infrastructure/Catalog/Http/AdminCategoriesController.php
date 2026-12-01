<?php
declare(strict_types=1);

namespace App\Infrastructure\Catalog\Http;

use App\Application\Catalog\ManageCategories\ManageCategoriesUseCase;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Errors\Exceptions\ConflictException;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use InvalidArgumentException;
use Throwable;

/**
 * AdminCategoriesController
 *
 * Controlador HTTP para la gestión integral (CRUD) de categorías de servicios.
 * Endpoints:
 *  - GET    /api/v1/admin/catalog/categories
 *  - POST   /api/v1/admin/catalog/categories
 *  - PUT    /api/v1/admin/catalog/categories/{id}
 *  - DELETE /api/v1/admin/catalog/categories/{id}
 *
 * Cumple Skill 1 (Tipado estricto), Skill 4 (RFC 7807) y Skill 10 (Sanitización Perimetral).
 */
final class AdminCategoriesController
{
    private const ALLOWED_STAFF_ROLES = ['SUPER_ADMIN', 'MANAGER', 'RECEPTIONIST', 'ESPECIALIST', 'ADMIN', '1'];

    public function __construct(
        private readonly ManageCategoriesUseCase $manageCategoriesUseCase
    ) {}

    /**
     * GET /api/v1/admin/catalog/categories
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/catalog/categories';

        if (!$this->isAuthorized($params)) {
            $this->emitForbidden($uri);
            return;
        }

        try {
            $categories = $this->manageCategoriesUseCase->listCategories();

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Categorías cargadas exitosamente.',
                data: $categories,
                meta: ['total_records' => count($categories)]
            );
        } catch (Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/categories-fetch-failed',
                title: 'Error al recuperar categorías',
                detail: 'No fue posible consultar las categorías de servicios.',
                instance: $uri
            );
        }
    }

    /**
     * POST /api/v1/admin/catalog/categories
     *
     * @param array<string, mixed> $params
     */
    public function create(array $params = []): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/catalog/categories';

        if (!$this->isAuthorized($params)) {
            $this->emitForbidden($uri);
            return;
        }

        try {
            $input = $this->parseJsonBody($params);

            $name        = trim((string) ($input['name'] ?? ''));
            $description = isset($input['description']) ? trim((string) $input['description']) : null;
            $iconUrl     = isset($input['icon_url']) ? trim((string) $input['icon_url']) : null;
            $actorId     = $this->resolveActorId($params);

            $created = $this->manageCategoriesUseCase->createCategory($name, $description, $iconUrl, $actorId);

            ResponseHelper::json(
                statusCode: 201,
                success: true,
                message: 'Categoría creada exitosamente.',
                data: $created
            );
        } catch (InvalidArgumentException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-argument',
                title: 'Petición Inválida',
                detail: $e->getMessage(),
                instance: $uri
            );
        } catch (ConflictException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 409,
                type: 'https://carolinamoraestetica.com/errors/conflict',
                title: 'Conflicto de Unicidad',
                detail: $e->getMessage(),
                instance: $uri
            );
        } catch (DomainException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/domain-violation',
                title: 'Error de Validación',
                detail: $e->getMessage(),
                instance: $uri
            );
        } catch (Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/category-create-failed',
                title: 'Error Interno del Servidor',
                detail: 'Ocurrió un error inesperado al crear la categoría.',
                instance: $uri
            );
        }
    }

    /**
     * PUT /api/v1/admin/catalog/categories/{id}
     *
     * @param array<string, mixed> $params
     */
    public function update(array $params = []): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/catalog/categories';
        $categoryId = (int) ($params['id'] ?? 0);

        if (!$this->isAuthorized($params)) {
            $this->emitForbidden($uri);
            return;
        }

        try {
            if ($categoryId <= 0) {
                throw new InvalidArgumentException('Se requiere un ID de categoría válido para actualizar.');
            }

            $input = $this->parseJsonBody($params);

            $name        = trim((string) ($input['name'] ?? ''));
            $description = isset($input['description']) ? trim((string) $input['description']) : null;
            $iconUrl     = isset($input['icon_url']) ? trim((string) $input['icon_url']) : null;
            $actorId     = $this->resolveActorId($params);

            $updated = $this->manageCategoriesUseCase->updateCategory($categoryId, $name, $description, $iconUrl, $actorId);

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Categoría actualizada correctamente.',
                data: $updated
            );
        } catch (InvalidArgumentException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-argument',
                title: 'Petición Inválida',
                detail: $e->getMessage(),
                instance: $uri
            );
        } catch (NotFoundException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 404,
                type: 'https://carolinamoraestetica.com/errors/not-found',
                title: 'Recurso no encontrado',
                detail: $e->getMessage(),
                instance: $uri
            );
        } catch (ConflictException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 409,
                type: 'https://carolinamoraestetica.com/errors/conflict',
                title: 'Conflicto de Unicidad',
                detail: $e->getMessage(),
                instance: $uri
            );
        } catch (DomainException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/domain-violation',
                title: 'Error de Validación',
                detail: $e->getMessage(),
                instance: $uri
            );
        } catch (Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/category-update-failed',
                title: 'Error Interno del Servidor',
                detail: 'Ocurrió un error inesperado al actualizar la categoría.',
                instance: $uri
            );
        }
    }

    /**
     * DELETE /api/v1/admin/catalog/categories/{id}
     *
     * Acepta parámetro opcional `reassign_to_category_id` vía query string o cuerpo JSON.
     *
     * @param array<string, mixed> $params
     */
    public function delete(array $params = []): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/catalog/categories';
        $categoryId = (int) ($params['id'] ?? 0);

        if (!$this->isAuthorized($params)) {
            $this->emitForbidden($uri);
            return;
        }

        try {
            if ($categoryId <= 0) {
                throw new InvalidArgumentException('Se requiere un ID de categoría válido para eliminar.');
            }

            $reassignTo = null;
            if (isset($_GET['reassign_to_category_id']) && $_GET['reassign_to_category_id'] !== '') {
                $reassignTo = (int) $_GET['reassign_to_category_id'];
            } else {
                $rawBody = file_get_contents('php://input');
                if ($rawBody !== false && trim($rawBody) !== '') {
                    $decoded = json_decode($rawBody, true);
                    if (is_array($decoded) && isset($decoded['reassign_to_category_id']) && $decoded['reassign_to_category_id'] !== '') {
                        $reassignTo = (int) $decoded['reassign_to_category_id'];
                    }
                }
            }

            $actorId = $this->resolveActorId($params);
            $result = $this->manageCategoriesUseCase->deleteCategory($categoryId, $reassignTo, $actorId);

            $reassignedCount = (int) ($result['reassigned_services_count'] ?? 0);
            $msg = $reassignedCount > 0
                ? "Categoría eliminada y {$reassignedCount} servicio(s) reasignado(s) correctamente."
                : 'Categoría eliminada correctamente.';

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: $msg,
                data: $result
            );
        } catch (InvalidArgumentException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-argument',
                title: 'Petición Inválida',
                detail: $e->getMessage(),
                instance: $uri
            );
        } catch (NotFoundException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 404,
                type: 'https://carolinamoraestetica.com/errors/not-found',
                title: 'Recurso no encontrado',
                detail: $e->getMessage(),
                instance: $uri
            );
        } catch (ConflictException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 409,
                type: 'https://carolinamoraestetica.com/errors/category-in-use',
                title: 'Categoría con servicios asociados',
                detail: $e->getMessage(),
                instance: $uri
            );
        } catch (DomainException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/domain-violation',
                title: 'Error de Validación',
                detail: $e->getMessage(),
                instance: $uri
            );
        } catch (Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/category-delete-failed',
                title: 'Error Interno del Servidor',
                detail: 'Ocurrió un error inesperado al eliminar la categoría.',
                instance: $uri
            );
        }
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function parseJsonBody(array $params): array
    {
        if (isset($params['body']) && is_array($params['body'])) {
            return $params['body'];
        }

        $rawBody = file_get_contents('php://input');
        $input = json_decode((string) $rawBody, true);

        if (!is_array($input) || json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidArgumentException('El cuerpo de la solicitud debe ser un objeto JSON válido.');
        }

        return $input;
    }

    /**
     * @param array<string, mixed> $params
     */
    private function isAuthorized(array $params): bool
    {
        $role = strtoupper(trim((string) (
            $params['auth_user']['role']
            ?? $params['auth_user']['role_code']
            ?? $_COOKIE['user_role']
            ?? ''
        )));

        return in_array($role, self::ALLOWED_STAFF_ROLES, true);
    }

    /**
     * @param array<string, mixed> $params
     */
    private function resolveActorId(array $params): ?int
    {
        $id = (int) ($params['auth_user']['user_id'] ?? $params['auth_user']['sub'] ?? 0);
        return $id > 0 ? $id : null;
    }

    private function emitForbidden(string $instance): void
    {
        GlobalExceptionHandler::emitRfc7807Response(
            httpStatus: 403,
            type: 'https://carolinamoraestetica.com/errors/forbidden',
            title: 'Acceso Denegado',
            detail: 'Se requieren privilegios de personal autorizado para gestionar las categorías de servicios.',
            instance: $instance
        );
    }
}
