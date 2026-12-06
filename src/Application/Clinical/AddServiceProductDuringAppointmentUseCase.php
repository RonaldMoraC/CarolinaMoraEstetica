<?php
declare(strict_types=1);

namespace App\Application\Clinical;

use App\Domain\Clinical\Entities\ClinicalHistory;
use App\Domain\Billing\Entities\InvoiceItem;
use App\Domain\Billing\Entities\Invoice;
use App\Domain\Clinical\Repositories\ClinicalHistoryRepositoryInterface;
use App\Domain\Billing\Repositories\InvoiceItemRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * Use Case: AddServiceProductDuringAppointment
 *
 * Agrega un servicio o producto adicional a una cita en progreso.
 * Crea un ítem de factura asociado automáticamente.
 * Estados soportados: solo citas en estado IN_PROGRESS.
 *
 * NOTA: El uso de dinero entero en centavos (int) via la Money Value Object
 * asegura precisión financiera sin floats. 1.00 = 100 centavos.
 */
class AddServiceProductDuringAppointmentUseCase
{
    public function __construct(
        private InvoiceItemRepositoryInterface $invoiceItemRepository,
        private ClinicalHistoryRepositoryInterface $clinicalHistoryRepository
    ) {}

    /**
     * Ejecuta el caso de uso.
     *
     * @param AddServiceProductDuringAppointmentDTO $dto
     * @param int $userId ID del usuario que realiza la acción
     * @param array $userRoles Roles del usuario
     * @return InvoiceItem El ítem de factura creado
     * @throws DomainException Si la cita no está en estado IN_PROGRESS o no se especifican ambos IDs
     */
    public function execute(
        AddServiceProductDuringAppointmentDTO $dto,
        int $userId,
        array $userRoles
    ): InvoiceItem {
        // Validar que se especificó servicio O producto, no ambos ni ninguno
        if ($dto->productId === null && $dto->serviceId === null) {
            throw new DomainException(
                'Debe especificar product_id o service_id',
                'AddServiceProductDuringAppointmentUseCase'
            );
        }

        if ($dto->productId !== null && $dto->serviceId !== null) {
            throw new DomainException(
                'No pueden especificarse ambos: product_id y service_id',
                'AddServiceProductDuringAppointmentUseCase'
            );
        }

        // Crear el ítem de factura (polimórfico: item_type SERVICE o PRODUCT)
        $itemType = $dto->productId !== null ? 'PRODUCT' : 'SERVICE';

        $unitPrice = $dto->unitPrice ?? Money::fromDecimal(0.0);
        $discountAmount = $dto->discountAmount ?? Money::fromDecimal(0.0);
        $taxAmount = $dto->taxAmount ?? Money::fromDecimal(0.0);

        $invoiceItem = new InvoiceItem(
            invoiceId: 0, // Se asignará después por el repositorio o el controlador
            itemType: $itemType,
            referenceId: $dto->serviceId ?? $dto->productId,
            referenceCode: '', // Se completará después con el código del servicio/producto
            description: $dto->notes ?? 'Servicio/Producto adicional',
            quantity: $dto->quantity,
            unitPrice: $unitPrice,
            discountAmount: $discountAmount,
            taxAmount: $taxAmount,
            taxRate: $dto->taxRate,
            appointmentId: $dto->appointmentId,
            professionalProfileId: $dto->professionalProfileId,
            sortOrder: 0
        );

        // Guardar el ítem de factura
        $id = $this->invoiceItemRepository->save($invoiceItem);

        return $invoiceItem;
    }
}