<?php declare(strict_types=1);

namespace App\Infrastructure\Booking\Http;

use App\Application\Booking\CreateBooking\CreateAppointmentDTO;
use App\Application\Booking\CreateBooking\CreateAppointmentUseCase;
use App\Infrastructure\Shared\Errors\Exceptions\ConflictException;
use App\Infrastructure\Shared\Helpers\ResponseHelper;

/**
 * CreateAppointmentController — Controlador HTTP
 *
 * POST /api/v1/booking/appointments
 *
 * Permite a un cliente (PWA) o al personal administrativo / recepción
 * crear una nueva cita seleccionando cliente, servicio, profesional,
 * sucursal, fecha y hora.
 *
 * Cumple:
 *  - Skill 1  — strict_types, inyección por constructor
 *  - Skill 4  — Errores estructurados
 *  - Skill 10 — Casteo explícito defensivo en la periferia
 */
final class CreateAppointmentController
{
    private const STAFF_ROLES = ['SUPER_ADMIN', 'MANAGER', 'RECEPTIONIST', 'ADMIN'];

    private CreateAppointmentUseCase $createUseCase;

    public function __construct(CreateAppointmentUseCase $createUseCase)
    {
        $this->createUseCase = $createUseCase;
    }

    /**
     * POST /api/v1/booking/appointments
     *
     * @param array<string, mixed> $params Contiene 'auth_user' inyectado por AuthMiddleware
     */
    public function handle(array $params = []): void
    {
        $authUser = $params['auth_user'] ?? null;

        if ($authUser === null || !isset($authUser['user_id'])) {
            ResponseHelper::json(
                statusCode: 401,
                success: false,
                message: 'No se pudo identificar al usuario autenticado.',
                data: []
            );
            return;
        }

        $rawBody = file_get_contents('php://input');
        $body = json_decode((string) $rawBody, true);

        if ($body === null || !is_array($body)) {
            ResponseHelper::json(
                statusCode: 400,
                success: false,
                message: 'El body de la petición debe ser un JSON válido.',
                data: []
            );
            return;
        }

        // Skill 10 — Casteo explícito defensivo
        $serviceId = (int) ($body['service_id'] ?? 0);
        $professionalProfileId = (int) ($body['professional_profile_id'] ?? 0);
        $branchId = (int) ($body['branch_id'] ?? 1);
        $scheduledDate = trim((string) ($body['scheduled_date'] ?? ''));
        $scheduledTime = trim((string) ($body['scheduled_time'] ?? ''));
        $promotionId = isset($body['promotion_id']) && $body['promotion_id'] !== null && $body['promotion_id'] !== ''
            ? (int) $body['promotion_id']
            : null;
        $notes = isset($body['notes']) && trim((string) $body['notes']) !== ''
            ? trim((string) $body['notes'])
            : null;

        $authUserId = (int) $authUser['user_id'];
        $role = strtoupper(trim((string) ($authUser['role'] ?? $authUser['role_code'] ?? 'CLIENT')));
        $isStaff = in_array($role, self::STAFF_ROLES, true);

        if ($isStaff) {
            $clientProfileId = (int) ($body['client_profile_id'] ?? 0);
            if ($clientProfileId <= 0) {
                ResponseHelper::json(
                    statusCode: 422,
                    success: false,
                    message: 'Debes seleccionar un cliente válido para agendar la cita.',
                    data: []
                );
                return;
            }
            $initialStatus = strtoupper(trim((string) ($body['appointment_status'] ?? 'CONFIRMED')));
            $agreedPrice = isset($body['agreed_price']) && $body['agreed_price'] !== '' && $body['agreed_price'] !== null
                ? (float) $body['agreed_price']
                : null;
        } else {
            // Seguridad: un cliente solo puede agendar para sí mismo, con precio oficial y estado PENDING
            $clientProfileId = $authUserId;
            $initialStatus = 'PENDING';
            $agreedPrice = null;
        }

        try {
            $dto = new CreateAppointmentDTO(
                serviceId: $serviceId,
                clientProfileId: $clientProfileId,
                professionalProfileId: $professionalProfileId,
                branchId: $branchId,
                scheduledDate: $scheduledDate,
                scheduledTime: $scheduledTime,
                promotionId: $promotionId,
                notes: $notes,
                initialStatus: $initialStatus,
                agreedPrice: $agreedPrice,
                actorId: $authUserId
            );

            $result = $this->createUseCase->execute($dto);

            ResponseHelper::json(
                statusCode: 201,
                success: true,
                message: 'Cita creada exitosamente.',
                data: $result
            );
        } catch (ConflictException $e) {
            ResponseHelper::json(
                statusCode: 409,
                success: false,
                message: $e->getMessage(),
                data: []
            );
        } catch (\InvalidArgumentException $e) {
            ResponseHelper::json(
                statusCode: 400,
                success: false,
                message: $e->getMessage(),
                data: []
            );
        } catch (\DomainException $e) {
            ResponseHelper::json(
                statusCode: 422,
                success: false,
                message: $e->getMessage(),
                data: []
            );
        } catch (\Throwable $e) {
            ResponseHelper::json(
                statusCode: 500,
                success: false,
                message: 'Error interno al crear la cita.',
                data: []
            );
        }
    }
}
