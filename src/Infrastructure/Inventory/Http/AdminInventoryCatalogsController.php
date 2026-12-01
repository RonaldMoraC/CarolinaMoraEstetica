<?php
declare(strict_types=1);

namespace App\Infrastructure\Inventory\Http;

use App\Application\Inventory\ManageCatalogs\ManageInventoryCatalogsUseCase;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Errors\Exceptions\ConflictException;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use InvalidArgumentException;
use Throwable;

/**
 * AdminInventoryCatalogsController
 *
 * Controlador HTTP para la gestión CRUD de Categorías, Marcas y Proveedores de Inventario.
 * Endpoints:
 *  - GET    /api/v1/admin/inventory/catalogs?type=categories|brands|suppliers|all
 *  - POST   /api/v1/admin/inventory/catalogs/{type}
 *  - PUT    /api/v1/admin/inventory/catalogs/{type}/{id}
 *  - DELETE /api/v1/admin/inventory/catalogs/{type}/{id}
 *
 * Cumple Skill 1 (Tipado estricto), Skill 4 (RFC 7807) y Skill 10 (Sanitización Perimetral).
 */
final class AdminInventoryCatalogsController
{
    private const READ_ROLES  = ['SUPER_ADMIN', 'MANAGER', 'RECEPTIONIST', 'ESPECIALIST', 'ADMIN', '1'];
    private const WRITE_ROLES = ['SUPER_ADMIN', 'MANAGER', 'ADMIN', '1'];

    public function __construct(
        private readonly ManageInventoryCatalogsUseCase $manageCatalogsUseCase
    ) {}

    /**
     * GET /api/v1/admin/inventory/catalogs
     *
     * @param array<string, mixed> $params
     */
    public function list(array $params = []): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/inventory/catalogs';

        if (!$this->hasAnyRole($params, self::READ_ROLES)) {
            $this->emitForbidden($uri, 'No tienes permisos para consultar los catálogos de inventario.');
            return;
        }

        try {
            $type = trim((string) ($_GET['type'] ?? 'all'));
            $data = $this->manageCatalogsUseCase->list($type);

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Catálogos de inventario recuperados con éxito.',
                data: $data
            );
        } catch (DomainException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/domain-violation',
                title: 'Parámetro inválido',
                detail: $e->getMessage(),
                instance: $uri
            );
        } catch (Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/inventory-catalogs-fetch-failed',
                title: 'Error al consultar catálogos',
                detail: 'No fue posible recuperar los catálogos de inventario.',
                instance: $uri
            );
        }
    }

    /**
     * POST /api/v1/admin/inventory/catalogs/{type}
     *
     * @param array<string, mixed> $params
     */
    public function create(array $params = []): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/inventory/catalogs';
        $type = trim((string) ($params['type'] ?? ''));

        if (!$this->hasAnyRole($params, self::WRITE_ROLES)) {
            $this->emitForbidden($uri, 'Solo administradores o gerentes pueden crear elementos de catálogo.');
            return;
        }

        try {
            $input = $this->parseJsonBody($params);
            $actorId = $this->resolveActorId($params);

            $created = $this->manageCatalogsUseCase->create($type, $input, $actorId);

            ResponseHelper::json(
                statusCode: 201,
                success: true,
                message: 'Registro creado correctamente.',
                data: $created
            );
        } catch (InvalidArgumentException $e) {
            $this->emitProblem(400, 'invalid-argument', 'Petición Inválida', $e->getMessage(), $uri);
        } catch (ConflictException $e) {
            $this->emitProblem(409, 'conflict', 'Conflicto de Unicidad', $e->getMessage(), $uri);
        } catch (DomainException $e) {
            $this->emitProblem(422, 'domain-violation', 'Error de Validación', $e->getMessage(), $uri);
        } catch (Throwable $e) {
            $this->emitProblem(500, 'inventory-catalog-create-failed', 'Error Interno del Servidor', 'Ocurrió un error al crear el registro.', $uri);
        }
    }

    /**
     * PUT /api/v1/admin/inventory/catalogs/{type}/{id}
     *
     * @param array<string, mixed> $params
     */
    public function update(array $params = []): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/inventory/catalogs';
        $type = trim((string) ($params['type'] ?? ''));
        $id = (int) ($params['id'] ?? 0);

        if (!$this->hasAnyRole($params, self::WRITE_ROLES)) {
            $this->emitForbidden($uri, 'Solo administradores o gerentes pueden modificar elementos de catálogo.');
            return;
        }

        try {
            if ($id <= 0) {
                throw new InvalidArgumentException('Se requiere un ID válido para actualizar.');
            }

            $input = $this->parseJsonBody($params);
            $actorId = $this->resolveActorId($params);

            $updated = $this->manageCatalogsUseCase->update($type, $id, $input, $actorId);

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Registro actualizado correctamente.',
                data: $updated
            );
        } catch (InvalidArgumentException $e) {
            $this->emitProblem(400, 'invalid-argument', 'Petición Inválida', $e->getMessage(), $uri);
        } catch (NotFoundException $e) {
            $this->emitProblem(404, 'not-found', 'Recurso no encontrado', $e->getMessage(), $uri);
        } catch (ConflictException $e) {
            $this->emitProblem(409, 'conflict', 'Conflicto de Unicidad', $e->getMessage(), $uri);
        } catch (DomainException $e) {
            $this->emitProblem(422, 'domain-violation', 'Error de Validación', $e->getMessage(), $uri);
        } catch (Throwable $e) {
            $this->emitProblem(500, 'inventory-catalog-update-failed', 'Error Interno del Servidor', 'Ocurrió un error al actualizar el registro.', $uri);
        }
    }

    /**
     * DELETE /api/v1/admin/inventory/catalogs/{type}/{id}
     *
     * @param array<string, mixed> $params
     */
    public function delete(array $params = []): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/inventory/catalogs';
        $type = trim((string) ($params['type'] ?? ''));
        $id = (int) ($params['id'] ?? 0);

        if (!$this->hasAnyRole($params, self::WRITE_ROLES)) {
            $this->emitForbidden($uri, 'Solo administradores o gerentes pueden eliminar elementos de catálogo.');
            return;
        }

        try {
            if ($id <= 0) {
                throw new InvalidArgumentException('Se requiere un ID válido para eliminar.');
            }

            $reassignToId = isset($_GET['reassign_to_id']) && $_GET['reassign_to_id'] !== ''
                ? (int) $_GET['reassign_to_id']
                : null;
            $unassign = isset($_GET['unassign']) && in_array((string) $_GET['unassign'], ['1', 'true'], true);

            if ($reassignToId === null && !$unassign) {
                $rawBody = file_get_contents('php://input');
                if ($rawBody !== false && trim($rawBody) !== '') {
                    $decoded = json_decode($rawBody, true);
                    if (is_array($decoded)) {
                        if (isset($decoded['reassign_to_id']) && $decoded['reassign_to_id'] !== '') {
                            $reassignToId = (int) $decoded['reassign_to_id'];
                        }
                        if (!empty($decoded['unassign'])) {
                            $unassign = true;
                        }
                    }
                }
            }

            $actorId = $this->resolveActorId($params);
            $result = $this->manageCatalogsUseCase->delete($type, $id, $reassignToId, $unassign, $actorId);

            $count = (int) ($result['affected_products_count'] ?? 0);
            $msg = match ($result['mode']) {
                'reassigned' => "Registro eliminado y {$count} producto(s) reasignado(s) correctamente.",
                'unassigned' => "Registro eliminado y {$count} producto(s) desvinculado(s) de forma segura.",
                default      => 'Registro eliminado correctamente.',
            };

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: $msg,
                data: $result
            );
        } catch (InvalidArgumentException $e) {
            $this->emitProblem(400, 'invalid-argument', 'Petición Inválida', $e->getMessage(), $uri);
        } catch (NotFoundException $e) {
            $this->emitProblem(404, 'not-found', 'Recurso no encontrado', $e->getMessage(), $uri);
        } catch (ConflictException $e) {
            $this->emitProblem(409, 'catalog-in-use', 'Registro con productos asociados', $e->getMessage(), $uri);
        } catch (DomainException $e) {
            $this->emitProblem(422, 'domain-violation', 'Error de Validación', $e->getMessage(), $uri);
        } catch (Throwable $e) {
            $this->emitProblem(500, 'inventory-catalog-delete-failed', 'Error Interno del Servidor', 'Ocurrió un error al eliminar el registro.', $uri);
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
     * @param list<string>         $allowedRoles
     */
    private function hasAnyRole(array $params, array $allowedRoles): bool
    {
        $role = strtoupper(trim((string) (
            $params['auth_user']['role']
            ?? $params['auth_user']['role_code']
            ?? $_COOKIE['user_role']
            ?? ''
        )));

        return in_array($role, $allowedRoles, true);
    }

    /**
     * @param array<string, mixed> $params
     */
    private function resolveActorId(array $params): ?int
    {
        $id = (int) ($params['auth_user']['user_id'] ?? $params['auth_user']['sub'] ?? 0);
        return $id > 0 ? $id : null;
    }

    private function emitForbidden(string $instance, string $detail): void
    {
        $this->emitProblem(403, 'forbidden', 'Acceso Denegado', $detail, $instance);
    }

    private function emitProblem(int $status, string $slug, string $title, string $detail, string $instance): void
    {
        GlobalExceptionHandler::emitRfc7807Response(
            httpStatus: $status,
            type: "https://carolinamoraestetica.com/errors/{$slug}",
            title: $title,
            detail: $detail,
            instance: $instance
        );
    }
}
