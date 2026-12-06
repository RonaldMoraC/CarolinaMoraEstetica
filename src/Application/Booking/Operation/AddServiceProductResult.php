<?php
declare(strict_types=1);

namespace App\Application\Booking\Operation;

use App\Domain\Booking\Entities\AppointmentServiceExtra;
use App\Domain\Booking\Entities\AppointmentProduct;

/**
 * Result of adding a service or product during appointment.
 *
 * @param AppointmentServiceExtra|AppointmentProduct $entity La entidad creada
 * @param string $itemType 'SERVICE' o 'PRODUCT'
 */
class AddServiceProductResult
{
    /**
     * @param AppointmentServiceExtra|AppointmentProduct $entity
     */
    public function __construct(
        public $entity,
        public string $itemType
    ) {}
}