<?php

declare(strict_types=1);

namespace App\Infrastructure\Billing\Http;

use App\Application\Billing\GetPaymentHistory\GetClientPaymentHistoryDTO;
use App\Application\Billing\GetPaymentHistory\GetClientPaymentHistoryUseCase;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;

/**
 * GetClientPaymentsController
 *
 * Controlador HTTP para el endpoint GET /api/v1/app/payments.
 * Devuelve el historial de pagos paginado del cliente autenticado.
 *
 * Skill 1:  Tipado estricto completo.
 * Skill 4:  Error RFC 7807 — application/problem+json.
 * Skill 10: Zero-Trust Auth — $params['auth_user']['user_id'] desde AuthMiddleware.
 */
final class GetClientPaymentsController
{
    private const DEFAULT_PAGE     = 1;
    private const DEFAULT_PER_PAGE = 10;

    public function __construct(
        private readonly GetClientPaymentHistoryUseCase $useCase
    ) {}

    /**
     * @param array<string, mixed> $params Parámetros inyectados por el Router
     */
    public function handle(array $params): void
    {
        // --- CAPA DE AUTENTICACIÓN (Skill 10: Zero-Trust) ---
        $authUser = $params['auth_user'] ?? null;

        if (!is_array($authUser) || empty($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 401,
                type: 'https://carolinamoraestetica.com/errors/unauthorized',
                title: 'No autorizado',
                detail: 'Se requiere autenticación para acceder al historial de pagos.',
                instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/app/payments'
            );
            return;
        }

        $userId = (int) $authUser['user_id'];

        // --- SANITIZACIÓN DE QUERY PARAMS (Skill 10: Validación perimetral) ---
        $page    = max(1, (int) ($_GET['page']     ?? self::DEFAULT_PAGE));
        $perPage = max(1, min(50, (int) ($_GET['per_page'] ?? self::DEFAULT_PER_PAGE)));

        try {
            // --- CONSTRUCCIÓN DEL DTO (Skill 1: Tipado + validación de dominio) ---
            $dto = new GetClientPaymentHistoryDTO($userId, $page, $perPage);

            // --- EJECUCIÓN DEL CASO DE USO ---
            $result = $this->useCase->execute($dto);

            // --- RESPUESTA EXITOSA ---
            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Historial de pagos obtenido exitosamente.',
                data: $result['data'],
                meta: $result['meta']
            );

        } catch (DomainException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/validation',
                title: 'Parámetros inválidos',
                detail: $e->getMessage(),
                instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/app/payments'
            );
        } catch (\Throwable $e) {
            // Log the error with context for debugging
            error_log(
                sprintf(
                    "[%s] ERROR 500: %s in %s on %s\nStack trace: %s",
                    date('Y-m-d H:i:s'),
                    $e->getMessage(),
                    __FILE__,
                    $_SERVER['REQUEST_URI'] ?? '/api/v1/app/payments',
                    $e->getTraceAsString()
                ),
                3,
                'php://stderr'
            );

            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/internal-server-error',
                title: 'Error interno del servidor',
                detail: 'Ocurrió un error al procesar el historial de pagos.',
                instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/app/payments'
            );
        }
    }
}
