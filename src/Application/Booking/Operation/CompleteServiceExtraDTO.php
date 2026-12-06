<?php
declare(strict_types=1);

namespace App\Application\Booking\Operation;

use App\Domain\Booking\Entities\AppointmentServiceExtra;

/**
 * DTO for completing a service extra.
 *
 * @param int $serviceExtraId ID del servicio extra
 * @param string $action 'start' | 'complete' | 'cancel'
 * @param string|null $notes Notas opcionales
 * @param int $actorId ID del usuario que realiza la acción
 * @param array $actorRoles Roles del usuario
 */
class CompleteServiceExtraDTO
{
    public function __construct(
        public int $serviceExtraId,
        public string $action, // 'start', 'complete', 'cancel'
        public ?string $notes = null,
        public int $actorId = 0,
        public array $actorRoles = []
    ) {}
}