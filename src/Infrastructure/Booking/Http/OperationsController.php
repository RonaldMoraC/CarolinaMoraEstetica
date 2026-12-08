<?php
declare(strict_types=1);

namespace App\Infrastructure\Booking\Http;

use App\Application\Booking\Operation\ExecuteCheckInUseCase;
use App\Application\Booking\Operation\StartAppointmentUseCase;
use App\Application\Booking\Operation\CompleteServiceUseCase;
use App\Application\Booking\Operation\MarkNoShowUseCase;
use App\Application\Booking\CancelBooking\CancelAppointmentUseCase;
use App\Application\Booking\CancelBooking\CancelAppointmentDTO;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Errors\Exceptions\ConflictException;
use InvalidArgumentException;

/**
 * OperationsController — Controlador HTTP para operaciones de estado de citas
 *
 * PATCH /api/v1/booking/appointments/{id}/check-in   → Recepción marca llegada (PENDING/CONFIRMED → IN_PROGRESS)
 * PATCH /api/v1/booking/appointments/{id}/complete   → Profesional finaliza servicio (IN_PROGRESS → COMPLETED)
 * PATCH /api/v1/booking/appointments/{id}/cancel     → Recepción/Admin cancela cita (PENDING/CONFIRMED → CANCELLED)
 * PATCH /api/v1/booking/appointments/{id}/noshow     → Recepción marca no asistió (CONFIRMED → NOSHOW)
 *
 * Cumple:
 *  - Skill 1  — strict_types, inyección por constructor
 *  - Skill 4  — Errores formateados RFC 7807 compatible
 *  - Skill 10 — Casteo explícito defensivo y sanitización de entrada JSON
 */
final class OperationsController
{
    private ExecuteCheckInUseCase $checkInUseCase;
    private CompleteServiceUseCase $completeUseCase;
    private CancelAppointmentUseCase $cancelUseCase;
    private MarkNoShowUseCase $noShowUseCase;
    private ?StartAppointmentUseCase $startUseCase;

    public function __construct(
        ExecuteCheckInUseCase $checkInUseCase,
        CompleteServiceUseCase $completeUseCase,
        CancelAppointmentUseCase $cancelUseCase,
        MarkNoShowUseCase $noShowUseCase,
        ?StartAppointmentUseCase $startUseCase = null
    ) {
        $this->checkInUseCase = $checkInUseCase;
        $this->completeUseCase = $completeUseCase;
        $this->cancelUseCase = $cancelUseCase;
        $this->noShowUseCase = $noShowUseCase;
        $this->startUseCase = $startUseCase;
    }

    /**
     * PATCH /api/v1/booking/appointments/{id}/check-in
     *
     * @param array<string, mixed> $params Contiene 'id' de la ruta y 'auth_user' del middleware
     */
    public function checkIn(array $params = []): void
    {
        $this->executeStateTransition($params, 'check-in');
    }

    /**
     * PATCH /api/v1/booking/appointments/{id}/start
     *
     * @param array<string, mixed> $params Contiene 'id' de la ruta y 'auth_user' del middleware
     */
    public function start(array $params = []): void
    {
        $this->executeStateTransition($params, 'start');
    }

    /**
     * PATCH /api/v1/booking/appointments/{id}/complete
     *
     * @param array<string, mixed> $params Contiene 'id' de la ruta y 'auth_user' del middleware
     */
    public function complete(array $params = []): void
    {
        $this->executeStateTransition($params, 'complete');
    }

    /**
     * PATCH /api/v1/booking/appointments/{id}/cancel (desde recepción/admin)
     *
     * @param array<string, mixed> $params Contiene 'id' de la ruta y 'auth_user' del middleware
     */
    public function cancel(array $params = []): void
    {
        $this->executeStateTransition($params, 'cancel');
    }

    /**
     * PATCH /api/v1/booking/appointments/{id}/noshow
     *
     * @param array<string, mixed> $params Contiene 'id' de la ruta y 'auth_user' del middleware
     */
    public function noShow(array $params = []): void
    {
        $this->executeStateTransition($params, 'noshow');
    }

    /**
     * Ejecuta la transición de estado común para todas las operaciones
     *
     * @param array<string, mixed> $params
     * @param string $action check-in|complete|cancel|noshow
     */
    private function executeStateTransition(array $params, string $action): void
    {
        $appointmentId = (int) ($params['id'] ?? 0);
        $authUser = $params['auth_user'] ?? null;

        if ($appointmentId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-id',
                title: 'ID de cita inválido',
                detail: 'El ID de la cita debe ser un entero positivo.',
                instance: '/api/v1/booking/appointments'
            );
            return;
        }

        if ($authUser === null || !isset($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 401,
                type: 'https://carolinamoraestetica.com/errors/unauthorized',
                title: 'No autorizado',
                detail: 'No se pudo identificar al usuario autenticado.',
                instance: '/api/v1/booking/appointments/' . $appointmentId
            );
            return;
        }

        $actorId = (int) $authUser['user_id'];

        // Leer motivo desde body JSON (estándar REST), inyección de params o query parameter
        $body = $params['body'] ?? null;
        if (!is_array($body)) {
            $raw = file_get_contents('php://input');
            $body = json_decode($raw ?: '', true) ?? [];
        }
        $reason = trim((string) ($params['reason'] ?? $body['reason'] ?? $_GET['reason'] ?? ''));

        // Razones por defecto según acción
        $defaultReasons = [
            'check-in' => 'Check-in realizado por recepción.',
            'start'    => 'Atención iniciada en cabina.',
            'complete' => 'Servicio finalizado por profesional.',
            'cancel'   => 'Cancelación por recepción.',
            'noshow'   => 'Cliente no se presentó en la sucursal.',
        ];

        try {
            $success = false;
            $message = '';

            switch ($action) {
                case 'check-in':
                    $success = $this->checkInUseCase->execute($appointmentId, $actorId);
                    $message = 'Cliente registrado en recepción (En espera de atención).';
                    break;

                case 'start':
                    if ($this->startUseCase === null) {
                        throw new \RuntimeException('StartAppointmentUseCase no configurado.');
                    }
                    $success = $this->startUseCase->execute($appointmentId, $actorId);
                    $message = 'Atención iniciada en cabina.';
                    break;

                case 'complete':
                    $success = $this->completeUseCase->execute($appointmentId, $actorId);
                    $message = 'Servicio finalizado. Listo para facturación y cobro.';
                    break;

                case 'cancel':
                    $actorRole = strtoupper((string) ($authUser['role'] ?? ($authUser['roles'][0] ?? 'SUPER_ADMIN')));
                    $dto = new CancelAppointmentDTO($appointmentId, $actorId, $actorRole, $reason !== '' ? $reason : $defaultReasons['cancel']);
                    $result = $this->cancelUseCase->execute($dto);
                    $success = (bool) $result;
                    $message = 'Cita cancelada exitosamente.';
                    break;

                case 'noshow':
                    $success = $this->noShowUseCase->execute($appointmentId, $actorId, $reason !== '' ? $reason : $defaultReasons['noshow']);
                    $message = 'Cita marcada como No Asistió.';
                    break;
            }

            if ($success) {
                ResponseHelper::json(
                    statusCode: 200,
                    success: true,
                    message: $message,
                    data: ['appointment_id' => $appointmentId, 'action' => $action]
                );
                return;
            }

            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/operation-failed',
                title: 'Operación fallida',
                detail: 'No se pudo completar la operación solicitada.',
                instance: '/api/v1/booking/appointments/' . $appointmentId
            );

        } catch (InvalidArgumentException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-argument',
                title: 'Parámetro inválido',
                detail: $e->getMessage(),
                instance: '/api/v1/booking/appointments/' . $appointmentId
            );
        } catch (NotFoundException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 404,
                type: 'https://carolinamoraestetica.com/errors/appointment-not-found',
                title: 'Cita no encontrada',
                detail: $e->getMessage(),
                instance: '/api/v1/booking/appointments/' . $appointmentId
            );
        } catch (DomainException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/business-rule-conflict',
                title: 'Operación no permitida',
                detail: $e->getMessage(),
                instance: '/api/v1/booking/appointments/' . $appointmentId
            );
        } catch (ConflictException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 409,
                type: 'https://carolinamoraestetica.com/errors/conflict',
                title: 'Recurso bloqueado',
                detail: $e->getMessage(),
                instance: '/api/v1/booking/appointments/' . $appointmentId
            );
        } catch (\Throwable $e) {
            error_log('[OperationsController] Error en ' . $action . ' cita #' . $appointmentId . ': ' . $e->getMessage());
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/internal-server-error',
                title: 'Error interno',
                detail: 'Ocurrió un error inesperado al procesar la operación.',
                instance: '/api/v1/booking/appointments/' . $appointmentId
            );
        }
    }
}