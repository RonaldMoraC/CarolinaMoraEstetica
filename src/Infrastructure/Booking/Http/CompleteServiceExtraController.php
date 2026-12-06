<?php
declare(strict_types=1);

namespace App\Infrastructure\Booking\Http;

use App\Application\Clinical\CompleteServiceExtraDTO;
use App\Application\Clinical\CompleteServiceExtraUseCase;
use App\Domain\Booking\Entities\AppointmentServiceExtra;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * CompleteServiceExtraController — Controlador HTTP para gestionar estado de servicios extra
 *
 * PATCH /api/v1/booking/appointments/{appointmentId}/services/{serviceExtraId}/state  → Cambiar estado
 *
 * Body: { "action": "start" | "complete" | "cancel", "notes": string? }
 *
 * Transiciones válidas:
 * - start: PENDING → IN_PROGRESS (inicia el servicio)
 * - complete: IN_PROGRESS → COMPLETED (finaliza el servicio)
 * - cancel: PENDING/IN_PROGRESS → CANCELLED (cancela el servicio)
 *
 * RBAC:
 * - SUPER_ADMIN, BRANCH_ADMIN: acceso a cualquier servicio
 * - SPECIALIST: solo sus propios servicios (professional_profile_id coincide)
 * - RECEPTIONIST: solo lectura
 */
final class CompleteServiceExtraController
{
    public function __construct(
        private CompleteServiceExtraUseCase $useCase
    ) {}

    /**
     * PATCH /api/v1/booking/appointments/{appointmentId}/services/{serviceExtraId}/state
     *
     * @param array<string, mixed> $params Contiene 'appointmentId', 'serviceExtraId' de la ruta y 'auth_user' del middleware
     */
    public function changeState(array $params = []): void
    {
        $authUser = $params['auth_user'] ?? null;

        if ($authUser === null || !isset($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 401,
                type: 'https://carolinamoraestetica.com/errors/unauthorized',
                title: 'No autorizado',
                detail: 'No se pudo identificar al usuario autenticado.',
                instance: '/api/v1/booking/appointments'
            );
            return;
        }

        $actorId = (int) $authUser['user_id'];
        $actorRoles = (array) ($authUser['roles'] ?? []);

        $appointmentId = (int) ($params['appointmentId'] ?? $params['id'] ?? 0);
        $serviceExtraId = (int) ($params['serviceExtraId'] ?? $params['id2'] ?? 0);

        if ($appointmentId <= 0 || $serviceExtraId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-id',
                title: 'IDs inválidos',
                detail: 'Los IDs de cita y servicio extra deben ser enteros positivos.',
                instance: '/api/v1/booking/appointments'
            );
            return;
        }

        // Leer body JSON
        $body = $params['body'] ?? null;
        if (!is_array($body)) {
            $raw = file_get_contents('php://input');
            $body = json_decode($raw ?: '', true) ?? [];
        }

        $action = strtolower(trim((string) ($body['action'] ?? '')));
        $validActions = ['start', 'complete', 'cancel'];

        if (!in_array($action, $validActions, true)) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-argument',
                title: 'Acción inválida',
                detail: "El campo 'action' es requerido y debe ser uno de: " . implode(', ', $validActions),
                instance: '/api/v1/booking/appointments/' . $appointmentId . '/services/' . $serviceExtraId . '/state'
            );
            return;
        }

        // Sanitizar notes
        $notes = null;
        if (isset($body['notes']) && is_string($body['notes'])) {
            $trimmed = trim($body['notes']);
            if ($trimmed !== '') {
                $notes = $trimmed;
            }
        }

        try {
            $dto = new CompleteServiceExtraDTO(
                appointmentServiceExtraId: $serviceExtraId,
                action: $action,
                notes: $notes
            );

            $serviceExtra = $this->useCase->execute($dto, $actorId, $actorRoles);

            $actionLabels = [
                'start' => 'iniciado',
                'complete' => 'finalizado',
                'cancel' => 'cancelado',
            ];

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Servicio extra ' . ($actionLabels[$action] ?? 'actualizado') . ' exitosamente.',
                data: [
                    'appointment_service_extra_id' => $serviceExtra->getAppointmentServiceExtraId(),
                    'appointment_id' => $serviceExtra->getAppointmentId(),
                    'service_id' => $serviceExtra->getServiceId(),
                    'professional_profile_id' => $serviceExtra->getProfessionalProfileId(),
                    'status' => $serviceExtra->getStatus(),
                    'unit_price_cents' => $serviceExtra->getUnitPrice()->getCents(),
                    'discount_amount_cents' => $serviceExtra->getDiscountAmount()->getCents(),
                    'tax_rate' => $serviceExtra->getTaxRate(),
                    'tax_amount_cents' => $serviceExtra->getTaxAmount()->getCents(),
                    'line_total_cents' => $serviceExtra->getLineTotal()->getCents(),
                    'notes' => $serviceExtra->getNotes(),
                    'started_at' => $serviceExtra->getStartedAt()?->format('c'),
                    'completed_at' => $serviceExtra->getCompletedAt()?->format('c'),
                    'created_at' => $serviceExtra->getCreatedAt()?->format('c'),
                    'updated_at' => $serviceExtra->getUpdatedAt()?->format('c'),
                    'action' => $action,
                ]
            );

        } catch (DomainException $e) {
            $status = str_contains($e->getMessage(), 'permisos') || str_contains($e->getMessage(), 'permiso') ? 403 : 422;
            $type = $status === 403
                ? 'https://carolinamoraestetica.com/errors/forbidden'
                : 'https://carolinamoraestetica.com/errors/business-rule-conflict';
            $title = $status === 403 ? 'Acceso denegado' : 'Operación no permitida';

            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: $status,
                type: $type,
                title: $title,
                detail: $e->getMessage(),
                instance: '/api/v1/booking/appointments/' . $appointmentId . '/services/' . $serviceExtraId . '/state'
            );
        } catch (\Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/internal-server-error',
                title: 'Error interno',
                detail: 'Ocurrió un error inesperado al cambiar el estado del servicio.',
                instance: '/api/v1/booking/appointments/' . $appointmentId . '/services/' . $serviceExtraId . '/state'
            );
        }
    }
}