<?php

declare(strict_types=1);

namespace App\Infrastructure\Loyalty\Http;

use App\Application\Loyalty\GetLoyaltyStatus\GetClientLoyaltyStatusUseCase;
use App\Application\Loyalty\GetLoyaltyStatus\GetLoyaltyStatusDTO;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Infrastructure\Shared\Helpers\ResponseHelper;

/**
 * GetLoyaltyStatusController
 *
 * Controlador HTTP para el endpoint GET /api/v1/app/loyalty.
 * Devuelve el estado de fidelidad, puntos y beneficios del cliente autenticado.
 *
 * Skill 1:  Tipado estricto.
 * Skill 4:  Error RFC 7807 (application/problem+json).
 * Skill 10: Zero-Trust Auth vía AuthMiddleware.
 */
final class GetLoyaltyStatusController
{
    private const DEFAULT_HISTORY_LIMIT = 5;

    public function __construct(
        private readonly GetClientLoyaltyStatusUseCase $useCase
    ) {}

    /**
     * @param array<string, mixed> $params Parámetros inyectados por el Router
     */
    public function handle(array $params): void
    {
        // 1. Verificación de identidad Zero-Trust (Skill 10)
        $authUser = $params['auth_user'] ?? null;

        if (!is_array($authUser) || empty($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 401,
                type: 'https://carolinamoraestetica.com/errors/unauthorized',
                title: 'No autorizado',
                detail: 'Se requiere autenticación para consultar el programa de fidelidad.',
                instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/app/loyalty'
            );
            return;
        }

        $clientId = (int) $authUser['user_id'];
        $limit = max(1, min(20, (int) ($_GET['limit'] ?? self::DEFAULT_HISTORY_LIMIT)));

        try {
            // 2. Construcción del DTO y ejecución del Caso de Uso
            $dto = new GetLoyaltyStatusDTO($clientId, $limit);
            $result = $this->useCase->execute($dto);

            // 3. Respuesta JSON estandarizada
            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Estado de fidelidad obtenido exitosamente.',
                data: $result
            );

        } catch (DomainException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/validation',
                title: 'Parámetros no válidos',
                detail: $e->getMessage(),
                instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/app/loyalty'
            );
        } catch (\Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/internal-server-error',
                title: 'Error interno del servidor',
                detail: 'Ocurrió un error al consultar el programa de fidelidad.',
                instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/app/loyalty'
            );
        }
    }
}
