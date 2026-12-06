<?php
declare(strict_types=1);

namespace App\Application\Clinical;

use App\Domain\Booking\Entities\AppointmentServiceExtra;
use App\Domain\Booking\Repositories\AppointmentServiceExtraRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * Use Case: CompleteServiceExtraUseCase
 *
 * Gestiona el ciclo de vida de un servicio extra durante la cita:
 * - start: PENDING → IN_PROGRESS (inicia el servicio)
 * - complete: IN_PROGRESS → COMPLETED (finaliza el servicio)
 * - cancel: PENDING/IN_PROGRESS → CANCELLED (cancela el servicio)
 *
 * Transiciones de estado válidas:
 * - PENDING → IN_PROGRESS (start)
 * - IN_PROGRESS → COMPLETED (complete)
 * - PENDING/IN_PROGRESS → CANCELLED (cancel)
 * No se puede cancelar un servicio ya COMPLETED.
 */
class CompleteServiceExtraUseCase
{
    public function __construct(
        private AppointmentServiceExtraRepositoryInterface $serviceExtraRepository
    ) {}

    /**
     * Ejecuta el caso de uso.
     *
     * @param CompleteServiceExtraDTO $dto
     * @param int $userId ID del usuario que realiza la acción
     * @param array $userRoles Roles del usuario
     * @return AppointmentServiceExtra El servicio extra actualizado
     * @throws DomainException Si la transición de estado es inválida
     */
    public function execute(
        CompleteServiceExtraDTO $dto,
        int $userId,
        array $userRoles
    ): AppointmentServiceExtra {
        $serviceExtra = $this->serviceExtraRepository->findById($dto->appointmentServiceExtraId);

        if ($serviceExtra === null) {
            throw new DomainException(
                'El servicio extra no existe',
                'CompleteServiceExtraUseCase'
            );
        }

        $action = strtolower($dto->action);

        switch ($action) {
            case 'start':
                $serviceExtra->start();
                break;
            case 'complete':
                $serviceExtra->complete();
                break;
            case 'cancel':
                $serviceExtra->cancel();
                break;
            default:
                throw new DomainException(
                    "Acción inválida: '{$dto->action}'. Permitidas: start, complete, cancel",
                    'CompleteServiceExtraUseCase'
                );
        }

        if ($dto->notes !== null) {
            $serviceExtra->setNotes($dto->notes);
        }

        $this->serviceExtraRepository->update($serviceExtra);

        return $serviceExtra;
    }
}