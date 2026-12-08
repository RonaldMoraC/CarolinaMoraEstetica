<?php
declare(strict_types=1);

namespace App\Application\Clinical;

use App\Domain\Clinical\Entities\ClinicalHistory;
use App\Domain\Clinical\Repositories\ClinicalHistoryRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * Use Case: CaptureClinicalHistory
 *
 * Crea o actualiza la historia clínica de una cita.
 * Una cita solo puede tener una historia clínica (relación 1:1).
 * RBAC: SPECIALIST solo puede editar si es el profesional de la cita.
 * SUPER_ADMIN y BRANCH_ADMIN pueden editar cualquier historia.
 */
class CaptureClinicalHistoryUseCase
{
    public function __construct(
        private ClinicalHistoryRepositoryInterface $clinicalHistoryRepository,
        private \App\Domain\Booking\Repositories\AppointmentRepositoryInterface $appointmentRepository
    ) {}

    /**
     * Ejecuta el caso de uso.
     *
     * @param CaptureClinicalHistoryDTO $dto
     * @param int $userId ID del usuario que realiza la acción
     * @param array $userRoles Roles del usuario
     * @param int|null $professionalProfileId ID del perfil profesional (requerido para SPECIALIST)
     * @return ClinicalHistoryResult
     * @throws DomainException Si la cita ya tiene historia y el usuario no tiene permisos
     */
    public function execute(
        CaptureClinicalHistoryDTO $dto,
        int $userId,
        array $userRoles,
        ?int $professionalProfileId = null
    ): ClinicalHistoryResult {
        // Verificar si ya existe historia clínica para esta cita
        $existingHistory = $this->clinicalHistoryRepository->findByAppointmentId($dto->appointmentId);

        // Obtener la cita para validar estado (permite CHECKED_IN, IN_PROGRESS o COMPLETED para edición clínica)
        $appointment = $this->appointmentRepository->findById($dto->appointmentId);
        if ($appointment !== null && !in_array($appointment->getStatusCode(), ['CHECKED_IN', 'IN_PROGRESS', 'COMPLETED'], true)) {
            throw new \App\Domain\Shared\Exceptions\DomainException(
                'La cita debe estar En Recepción, En Atención o Completada para diligenciar historia clínica.',
                'CaptureClinicalHistoryUseCase'
            );
        }

        if ($existingHistory !== null) {
            // Verificar permisos de edición
            $canEdit = $existingHistory->canBeEditedBy($userId, $userRoles, $professionalProfileId ?? 0);

            if (!$canEdit) {
                throw new DomainException(
                    'No tiene permisos para editar esta historia clínica',
                    'CaptureClinicalHistoryUseCase'
                );
            }

            // Actualizar campos
            $existingHistory->setAnamnesis($dto->anamnesis);
            $existingHistory->setHallazgos($dto->hallazgos);
            $existingHistory->setDiagnostico($dto->diagnostico);
            $existingHistory->setPlanTratamiento($dto->planTratamiento);
            $existingHistory->setEvolucion($dto->evolucion);

            if (!empty($dto->fotosAntesDespues)) {
                $existingHistory->setFotosAntesDespues($dto->fotosAntesDespues);
            }

            $this->clinicalHistoryRepository->update($existingHistory);

            return new ClinicalHistoryResult($existingHistory, false);
        }

        // Crear nueva historia clínica
        $newHistory = new ClinicalHistory(
            $dto->appointmentId,
            $dto->anamnesis,
            $dto->hallazgos,
            $dto->diagnostico,
            $dto->planTratamiento,
            $dto->evolucion,
            $dto->fotosAntesDespues
        );

        $id = $this->clinicalHistoryRepository->save($newHistory);
        $newHistory->setClinicalHistoryId($id);

        return new ClinicalHistoryResult($newHistory, true);
    }
}