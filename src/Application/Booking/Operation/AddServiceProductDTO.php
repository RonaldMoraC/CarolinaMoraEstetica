<?php
declare(strict_types=1);

namespace App\Application\Booking\Operation;

use App\Domain\Booking\Entities\AppointmentServiceExtra;
use App\Domain\Booking\Entities\AppointmentProduct;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * DTO for adding a service or product during an appointment in progress.
 *
 * @param int $appointmentId ID de la cita
 * @param string $itemType 'SERVICE' o 'PRODUCT'
 * @param int $referenceId service_id o product_id
 * @param float $quantity Cantidad
 * @param \App\Domain\Shared\ValueObjects\Money|null $agreedPrice Precio acordado (override)
 * @param string|null $notes Notas
 * @param int $actorId ID del usuario que realiza la acción
 * @param array $actorRoles Roles del usuario
 */
class AddServiceProductDTO
{
    public function __construct(
        public int $appointmentId,
        public string $itemType, // 'SERVICE' o 'PRODUCT'
        public int $referenceId, // service_id o product_id
        public float $quantity = 1.0,
        public ?\App\Domain\Shared\ValueObjects\Money $agreedPrice = null,
        public ?string $notes = null,
        public int $actorId = 0,
        public array $actorRoles = []
    ) {}
}