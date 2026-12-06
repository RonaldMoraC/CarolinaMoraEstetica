<?php
declare(strict_types=1);

namespace App\Application\Billing;

use App\Domain\Booking\Entities\Appointment;
use App\Domain\Shared\ValueObjects\Money;

/**
 * DTO for generating an invoice from an appointment.
 *
 * @param int $appointmentId ID de la cita
 * @param int $actorId ID del usuario que realiza la generación
 * @param array $actorRoles Roles del usuario
 * @param string $paymentMethod Methodo de pago (ej. 'CASH', 'CREDIT_CARD', 'PAYPAL')
 * @param string|null $gatewayRef Referencia externa de la pasarela
 * @param string|null $notes Notas adicionales
 */
class GenerateInvoiceDTO
{
    public function __construct(
        public int $appointmentId,
        public int $actorId,
        public array $actorRoles,
        public string $paymentMethod,
        ?string $gatewayRef = null,
        ?string $notes = null
    ) {}
}