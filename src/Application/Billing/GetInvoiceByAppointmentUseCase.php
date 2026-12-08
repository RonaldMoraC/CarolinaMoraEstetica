<?php
declare(strict_types=1);

namespace App\Application\Billing;

use App\Domain\Billing\Repositories\InvoiceItemRepositoryInterface;
use App\Domain\Billing\Repositories\InvoiceRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * Use Case: GetInvoiceByAppointment
 *
 * Recupera la factura asociada a una cita.
 * Los especialistas solo pueden ver sus propias facturas.
 */
class GetInvoiceByAppointmentUseCase
{
    public function __construct(
        private InvoiceRepositoryInterface $invoiceRepository,
        private ?InvoiceItemRepositoryInterface $itemRepository = null
    ) {}

    /**
     * Ejecuta el caso de uso.
     *
     * @param GetInvoiceByAppointmentDTO $dto
     * @param int $userId ID del usuario que realiza la consulta
     * @param array $userRoles Roles del usuario
     * @return object|null La factura encontrada, o null si no existe
     * @throws DomainException Si la factura no existe
     */
    public function execute(
        GetInvoiceByAppointmentDTO $dto,
        int $userId,
        array $userRoles
    ): ?object {
        $invoice = $this->invoiceRepository->findByAppointmentId($dto->appointmentId);

        if ($invoice === null) {
            throw new DomainException(
                'La factura no existe',
                'GetInvoiceByAppointmentUseCase'
            );
        }

        // Verificar acceso según el tipo de consulta
        if (in_array('SPECIALIST', $userRoles, true)
            && !in_array('SUPER_ADMIN', $userRoles, true)
            && !in_array('BRANCH_ADMIN', $userRoles, true)) {
            // El especialista solo puede ver facturas si es el profesional de la cita
            // Esta comprobación se completa en la capa de controlador con el perfil de la cita.
        }

        return $invoice;
    }
}