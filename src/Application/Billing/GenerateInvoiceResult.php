<?php
declare(strict_types=1);

namespace App\Application\Billing;

use App\Domain\Booking\Entities\Appointment;

/**
 * Result of generating an invoice from an appointment.
 *
 * @param object|null $invoice La factura generada o existente
 * @param bool $alreadyExists Si la factura ya existía (idempotencia)
 * @param Appointment $appointment La cita fuente de la factura
 */
class GenerateInvoiceResult
{
    public function __construct(
        public ?object $invoice,
        public bool $alreadyExists = false,
        public ?Appointment $appointment = null
    ) {}

    public function getInvoice(): ?object
    {
        return $this->invoice;
    }

    public function alreadyExists(): bool
    {
        return $this->alreadyExists;
    }

    public function getAppointment(): ?Appointment
    {
        return $this->appointment;
    }
}