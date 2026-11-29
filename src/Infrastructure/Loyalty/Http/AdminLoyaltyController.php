<?php

declare(strict_types=1);

namespace App\Infrastructure\Loyalty\Http;

use App\Application\Loyalty\ManageTiers\CreateLoyaltyTierDTO;
use App\Application\Loyalty\ManageTiers\CreateLoyaltyTierUseCase;
use App\Application\Loyalty\ManageTiers\UpdateLoyaltyTierDTO;
use App\Application\Loyalty\ManageTiers\UpdateLoyaltyTierUseCase;
use App\Domain\Loyalty\LoyaltyTier;
use App\Domain\Loyalty\Repositories\LoyaltyRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use Throwable;

/**
 * AdminLoyaltyController
 *
 * Controlador HTTP para la administración del Programa de Fidelidad y escalafones (tiers).
 * Accesible únicamente para roles autorizados (SUPER_ADMIN, MANAGER).
 *
 * Skill 1: Tipado estricto.
 * Skill 4: Manejo de errores estandarizado bajo RFC 7807.
 * Skill 10: Sanitización perimetral y validación estricta de payloads entrantes.
 */
class AdminLoyaltyController
{
    private const ALLOWED_ROLES = ['SUPER_ADMIN', 'MANAGER'];

    public function __construct(
        private readonly LoyaltyRepositoryInterface $loyaltyRepository,
        private readonly UpdateLoyaltyTierUseCase $updateLoyaltyTierUseCase,
        private readonly ?CreateLoyaltyTierUseCase $createLoyaltyTierUseCase = null
    ) {}

    /**
     * Lista todos los niveles de fidelidad (activos e inactivos).
     * Endpoint: GET /api/v1/admin/loyalty/tiers
     *
     * @param array<string, mixed> $params
     */
    public function listTiers(array $params = []): void
    {
        if (!$this->isAuthorized($params)) {
            $this->emitForbidden('Se requieren privilegios administrativos (SUPER_ADMIN o MANAGER) para consultar la configuración de fidelidad.');
            return;
        }

        try {
            $tiers = $this->loyaltyRepository->getAllTiers();
            $data = array_map(static fn(LoyaltyTier $tier) => $tier->toArray(), $tiers);

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Niveles de fidelidad recuperados con éxito.',
                data: ['tiers' => $data],
                meta: ['total' => count($data)]
            );
        } catch (Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/loyalty-admin-fetch-failed',
                title: 'Error al recuperar niveles de fidelidad',
                detail: 'Ocurrió un error inesperado al consultar los niveles de fidelidad.',
                instance: '/api/v1/admin/loyalty/tiers',
                debug: ['exception' => $e->getMessage()]
            );
        }
    }

    /**
     * Crea un nuevo nivel de fidelidad.
     * Endpoint: POST /api/v1/admin/loyalty/tiers
     *
     * @param array<string, mixed> $params
     */
    public function createTier(array $params = []): void
    {
        if (!$this->isAuthorized($params)) {
            $this->emitForbidden('Se requieren privilegios administrativos (SUPER_ADMIN o MANAGER) para crear niveles de fidelidad.');
            return;
        }

        if ($this->createLoyaltyTierUseCase === null) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/loyalty-create-unavailable',
                title: 'Servicio no disponible',
                detail: 'El caso de uso de creación de niveles de fidelidad no está configurado.',
                instance: '/api/v1/admin/loyalty/tiers'
            );
            return;
        }

        $payload = $params['body'] ?? null;
        if ($payload === null) {
            $rawBody = file_get_contents('php://input');
            $payload = json_decode($rawBody ?: '{}', true);
        }

        if (!is_array($payload)) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-json',
                title: 'Cuerpo de solicitud inválido',
                detail: 'El cuerpo de la solicitud debe ser un objeto JSON válido.',
                instance: '/api/v1/admin/loyalty/tiers'
            );
            return;
        }

        try {
            $dto = CreateLoyaltyTierDTO::fromArray($payload);
            $actorId = (int)($params['auth_user']['user_id'] ?? 0) ?: null;

            $createdTier = $this->createLoyaltyTierUseCase->execute($dto, $actorId);

            ResponseHelper::json(
                statusCode: 201,
                success: true,
                message: 'Nivel de fidelidad creado correctamente.',
                data: ['tier' => $createdTier]
            );
        } catch (DomainException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/unprocessable-entity',
                title: 'Regla de negocio no satisfecha',
                detail: $e->getMessage(),
                instance: '/api/v1/admin/loyalty/tiers'
            );
        } catch (Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/loyalty-create-failed',
                title: 'Error al crear nivel de fidelidad',
                detail: 'No fue posible registrar el nuevo nivel de fidelidad.',
                instance: '/api/v1/admin/loyalty/tiers',
                debug: ['exception' => $e->getMessage()]
            );
        }
    }

    /**
     * Actualiza la configuración de un nivel de fidelidad específico.
     * Endpoint: PUT /api/v1/admin/loyalty/tiers/{id}
     *
     * @param array<string, mixed> $params
     */
    public function updateTier(array $params = []): void
    {
        if (!$this->isAuthorized($params)) {
            $this->emitForbidden('Se requieren privilegios administrativos (SUPER_ADMIN o MANAGER) para modificar los niveles de fidelidad.');
            return;
        }

        $tierId = (int)($params['id'] ?? 0);
        if ($tierId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-parameters',
                title: 'Parámetros inválidos',
                detail: 'El identificador del nivel de fidelidad debe ser un número entero positivo.',
                instance: "/api/v1/admin/loyalty/tiers/{$tierId}"
            );
            return;
        }

        $payload = $params['body'] ?? null;
        if ($payload === null) {
            $rawBody = file_get_contents('php://input');
            $payload = json_decode($rawBody ?: '{}', true);
        }

        if (!is_array($payload)) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-json',
                title: 'Cuerpo de solicitud inválido',
                detail: 'El cuerpo de la solicitud debe ser un objeto JSON válido.',
                instance: "/api/v1/admin/loyalty/tiers/{$tierId}"
            );
            return;
        }

        try {
            $dto = UpdateLoyaltyTierDTO::fromArray($tierId, $payload);
            $actorId = (int)($params['auth_user']['user_id'] ?? 0) ?: null;

            $updatedTier = $this->updateLoyaltyTierUseCase->execute($dto, $actorId);

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Nivel de fidelidad actualizado correctamente.',
                data: ['tier' => $updatedTier]
            );
        } catch (DomainException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/unprocessable-entity',
                title: 'Regla de negocio no satisfecha',
                detail: $e->getMessage(),
                instance: "/api/v1/admin/loyalty/tiers/{$tierId}"
            );
        } catch (Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/loyalty-update-failed',
                title: 'Error al actualizar nivel de fidelidad',
                detail: 'No fue posible completar la actualización del nivel de fidelidad.',
                instance: "/api/v1/admin/loyalty/tiers/{$tierId}",
                debug: ['exception' => $e->getMessage()]
            );
        }
    }

    private function isAuthorized(array $params): bool
    {
        $role = (string)(
            $params['auth_user']['role']
            ?? $params['auth_user']['role_code']
            ?? $_COOKIE['user_role']
            ?? ''
        );
        return in_array($role, self::ALLOWED_ROLES, true);
    }

    private function emitForbidden(string $detail): void
    {
        GlobalExceptionHandler::emitRfc7807Response(
            httpStatus: 403,
            type: 'https://carolinamoraestetica.com/errors/forbidden',
            title: 'Acceso Denegado',
            detail: $detail,
            instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/loyalty'
        );
    }
}
