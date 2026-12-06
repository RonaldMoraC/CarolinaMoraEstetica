<?php
declare(strict_types=1);

namespace App\Application\Billing;

/**
 * DTO for retrieving an invoice by appointment.
 *
 * @param int $appointmentId ID de la cita
 * @param int $actorId ID del usuario que realiza la consulta
 * @param array $actorRoles Roles del usuario
 */
class GetInvoiceByAppointmentDTO
{
    public function __construct(
        public int $appointmentId,
        public int $actorId,
        public array $actorRoles = []
    ) {}
}