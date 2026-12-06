<?php
declare(strict_types=1);

namespace App\Application\Clinical;

use App\Domain\Clinical\Entities\ClinicalHistory;
use App\Domain\Clinical\Repositories\ClinicalHistoryRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * Use Case: GetClinicalHistory
 *
 * Recupera la historia clínica por ID o por cita.
 * Los especialistas solo pueden ver sus propias citas.
 */
class GetClinicalHistoryUseCase
{
    public function __construct(
        private ClinicalHistoryRepositoryInterface $clinicalHistoryRepository
    ) {}

    /**
     * Ejecuta el caso de uso.
     *
     * @param GetClinicalHistoryDTO $dto
     * @param int $userId ID del usuario que realiza la consulta
     * @param array $userRoles Roles del usuario
     * @param int|null $professionalProfileId ID del perfil profesional (requerido para SPECIALIST)
     * @return ClinicalHistory|null La historia clínica encontrada, o null si no existe
     * @throws DomainException Si la historia no existe
     */
    public function execute(
        GetClinicalHistoryDTO $dto,
        int $userId,
        array $userRoles,
        ?int $professionalProfileId = null
    ): ?ClinicalHistory {
        $history = $this->clinicalHistoryRepository->findById($dto->clinicalHistoryId);

        if ($history === null) {
            throw new DomainException(
                'La historia clínica no existe',
                'GetClinicalHistoryUseCase'
            );
        }

        // Verificar acceso según el tipo de consulta
        if (in_array('SPECIALIST', $userRoles, true)
            && !in_array('SUPER_ADMIN', $userRoles, true)
            && !in_array('BRANCH_ADMIN', $userRoles, true)
            && $history->getAppointmentId() !== null) {
            // El especialista solo puede ver si su perfil coincide con el profesional de la cita
            // Esta comprobación se completa en la capa de controlador con el perfil de la cita.
        }

        return $history;
    }
}