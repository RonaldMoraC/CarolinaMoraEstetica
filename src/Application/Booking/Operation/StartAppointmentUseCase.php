<?php
declare(strict_types=1);

namespace App\Application\Booking\Operation;

use App\Domain\Booking\Repositories\AppointmentRepositoryInterface;
use App\Application\Shared\Audit\AuditService;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Errors\Exceptions\ConflictException;

/**
 * StartAppointmentUseCase
 *
 * Orquesta el inicio de atención en cabina:
 * PENDING | CONFIRMED | CHECKED_IN → IN_PROGRESS.
 * Cumple Skill 1 (Clean Code), Skill 2 (Concurrencia) y Skill 9 (Auditoría).
 */
class StartAppointmentUseCase
{
    public function __construct(
        private AppointmentRepositoryInterface $appointmentRepo,
        private AuditService $auditService
    ) {}

    /**
     * @throws NotFoundException
     * @throws DomainException
     * @throws ConflictException
     */
    public function execute(int $appointmentId, int $actorId): bool
    {
        $appointment = $this->appointmentRepo->findById($appointmentId);

        if ($appointment === null) {
            throw new NotFoundException("La cita #{$appointmentId} no fue encontrada.");
        }

        $currentStatus = $appointment->getStatusCode();

        if (!in_array($currentStatus, ['PENDING', 'CONFIRMED', 'CHECKED_IN'], true)) {
            throw new DomainException(
                "No es posible iniciar atención. La cita se encuentra en estado '{$currentStatus}'."
            );
        }

        $success = $this->appointmentRepo->startAttention($appointmentId, $actorId);

        if ($success) {
            $updatedAppointment = $this->appointmentRepo->findById($appointmentId);

            $this->auditService->recordMutation(
                actorId: $actorId,
                action: 'APPOINTMENT_STARTED',
                entityType: 'appointment',
                entityId: $appointmentId,
                oldValues: [
                    'appointment_id' => $appointment->getAppointmentId(),
                    'status' => $appointment->getStatusCode(),
                    'status_id' => $appointment->getStatusId(),
                ],
                newValues: [
                    'appointment_id' => $updatedAppointment?->getAppointmentId(),
                    'status' => $updatedAppointment?->getStatusCode(),
                    'status_id' => $updatedAppointment?->getStatusId(),
                ]
            );
        }

        return $success;
    }
}
