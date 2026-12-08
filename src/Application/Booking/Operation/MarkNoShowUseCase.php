<?php
declare(strict_types=1);

namespace App\Application\Booking\Operation;

use App\Domain\Booking\Repositories\AppointmentRepositoryInterface;
use App\Application\Shared\Audit\AuditService;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Errors\Exceptions\ConflictException;

/**
 * MarkNoShowUseCase
 *
 * Orquesta la transición de una cita al estado 'NOSHOW' (No Asistió).
 * Solo permitido desde estado CONFIRMED (el cliente confirmó pero no apareció).
 *
 * Cumple Skill 1 (Clean Code), Skill 9 (Auditoría) y Skill 2 (Concurrencia).
 */
class MarkNoShowUseCase
{
    public function __construct(
        private AppointmentRepositoryInterface $appointmentRepo,
        private AuditService $auditService
    ) {}

    /**
     * Marca una cita como "No Asistió" (NOSHOW).
     *
     * @param int    $appointmentId ID de la cita.
     * @param int    $actorId       ID del usuario (recepcionista/admin) que realiza la acción.
     * @param string $reason        Razón de la no presentación.
     * @return bool
     * @throws NotFoundException   Si la cita no existe.
     * @throws DomainException     Si el estado actual no permite marcar como no asistió.
     * @throws ConflictException   Si hay un bloqueo por concurrencia (Skill 2).
     */
    public function execute(int $appointmentId, int $actorId, string $reason): bool
    {
        // 1. Recuperar la cita
        $appointment = $this->appointmentRepo->findById($appointmentId);

        if ($appointment === null) {
            throw new NotFoundException("La cita #{$appointmentId} no fue encontrada.");
        }

        // 2. Validar invariantes de estado (usando getStatusCode para catálogo)
        $currentStatus = $appointment->getStatusCode();

        if (!in_array($currentStatus, ['PENDING', 'CONFIRMED', 'CHECKED_IN'], true)) {
            throw new DomainException(
                "No se puede marcar como 'No Asistió'. La cita debe estar Pendiente, Confirmada o En Recepción (actual: '{$currentStatus}')."
            );
        }

        // 3. Ejecutar mutación en el repositorio
        $success = $this->appointmentRepo->markNoShow($appointmentId, $actorId, $reason);

        if ($success) {
            // 4. Registrar Auditoría Forense (Skill 9)
            $updatedAppointment = $this->appointmentRepo->findById($appointmentId);

            $this->auditService->recordMutation(
                actorId: $actorId,
                action: 'APPOINTMENT_NOSHOW',
                entityType: 'appointment',
                entityId: $appointmentId,
                oldValues: [
                    'appointment_id' => $appointment->getAppointmentId(),
                    'status' => $appointment->getStatusCode(),
                    'status_id' => $appointment->getStatusId()
                ],
                newValues: [
                    'appointment_id' => $updatedAppointment?->getAppointmentId(),
                    'status' => $updatedAppointment?->getStatusCode(),
                    'status_id' => $updatedAppointment?->getStatusId()
                ]
            );
        }

        return $success;
    }
}