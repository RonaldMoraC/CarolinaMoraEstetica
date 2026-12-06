<?php
declare(strict_types=1);

namespace App\Application\Clinical;

use App\Domain\Shared\ValueObjects\Money;

/**
 * DTO for adding a service or product to an appointment that is in progress.
Fine detail: exactly one of $productId / $serviceId must be provided.
 */
class AddServiceProductDuringAppointmentDTO
{
    public function __construct(
        public int $appointmentId,
        public ?int $productId = null,
        public ?int $serviceId = null,
        public float $quantity = 1.0,
        public ?Money $unitPrice = null,
        public ?Money $discountAmount = null,
        public float $taxRate = 0.0,
        public ?string $notes = null,
        public ?int $professionalProfileId = null
    ) {}
}