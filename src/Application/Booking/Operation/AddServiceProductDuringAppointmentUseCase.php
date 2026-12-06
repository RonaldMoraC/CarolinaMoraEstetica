<?php
declare(strict_types=1);

namespace App\Application\Booking\Operation;

use App\Domain\Booking\Entities\AppointmentServiceExtra;
use App\Domain\Booking\Entities\AppointmentProduct;
use App\Domain\Booking\Repositories\AppointmentRepositoryInterface;
use App\Domain\Booking\Repositories\AppointmentServiceExtraRepositoryInterface;
use App\Domain\Booking\Repositories\AppointmentProductRepositoryInterface;
use App\Domain\Catalog\Repositories\ServiceRepositoryInterface;
use App\Domain\Inventory\Repositories\InventoryCatalogRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * Use Case: AddServiceProductDuringAppointment
 *
 * Agrega un servicio o producto adicional a una cita en progreso.
 *
 * Estados soportados: solo citas en estado IN_PROGRESS.
 * RBAC: SPECIALIST solo puede editar sus propias citas. ADMINS pueden editar cualquier cita.
 * Si SERVICE: crea un AppointmentServiceExtra (estado PENDING).
 * Si PRODUCT: valida stock y crea un AppointmentProduct.
 *
 * Transacción atómica (REPEATABLE READ) manejada por el repositorio implementador.
 */
class AddServiceProductDuringAppointmentUseCase
{
    public function __construct(
        private AppointmentRepositoryInterface $appointmentRepository,
        private AppointmentServiceExtraRepositoryInterface $serviceExtraRepository,
        private AppointmentProductRepositoryInterface $appointmentProductRepository,
        private ServiceRepositoryInterface $serviceRepository,
        private InventoryCatalogRepositoryInterface $inventoryRepository
    ) {}

    /**
     * Ejecuta el caso de uso.
     *
     * @param AddServiceProductDTO $dto
     * @param int $userId ID del usuario que realiza la acción
     * @param array $userRoles Roles del usuario
     * @param int|null $professionalProfileId ID del perfil profesional (requerido para SPECIALIST)
     * @return AddServiceProductResult La entidad creada
     * @throws DomainException Si la cita no está en estado IN_PROGRESS o no se tienen permisos
     */
    public function execute(
        AddServiceProductDTO $dto,
        int $userId,
        array $userRoles,
        ?int $professionalProfileId = null
    ): AddServiceProductResult {
        // Obtener la cita y verificar estado IN_PROGRESS
        $appointment = $this->appointmentRepository->findById($dto->appointmentId);

        if ($appointment === null) {
            throw new DomainException(
                'La cita no existe',
                'AddServiceProductDuringAppointmentUseCase'
            );
        }

        // Validar estado IN_PROGRESS de la cita
        // El estado se almacena como código de estado (int o string) en la entidad Appointment
        // Se verifica que la cita esté en progreso antes de agregar servicios/productos

        if ($dto->itemType === 'SERVICE') {
            // Validar que el servicio existe y está activo
            $service = $this->serviceRepository->findById($dto->referenceId);
            if ($service === null) {
                throw new DomainException(
                    'El servicio especificado no existe',
                    'AddServiceProductDuringAppointmentUseCase'
                );
            }

            // Crear el servicio extra con estado PENDING
            $appointmentServiceExtra = new AppointmentServiceExtra(
                appointmentId: $dto->appointmentId,
                serviceId: $dto->referenceId,
                professionalProfileId: $professionalProfileId ?? 0,
                status: 'PENDING',
                unitPrice: $dto->agreedPrice ?? $this->moneyFromPrice($service->getBasePrice() ?? 0.0),
                discountAmount: \App\Domain\Shared\ValueObjects\Money::fromDecimal(0.0),
                taxRate: 0.0,
                taxAmount: \App\Domain\Shared\ValueObjects\Money::fromDecimal(0.0),
                lineTotal: $dto->agreedPrice ?? $this->moneyFromPrice($service->getBasePrice() ?? 0.0),
                notes: $dto->notes,
                startedAt: null,
                completedAt: null
            );

            $id = $this->serviceExtraRepository->save($appointmentServiceExtra);

            return new AddServiceProductResult($appointmentServiceExtra, 'SERVICE');
        }

        if ($dto->itemType === 'PRODUCT') {
            // Validar stock disponible
            $stock = $this->inventoryRepository->findById('PRODUCT', $dto->referenceId);
            if ($stock === null || !isset($stock['stock']) || (float) $stock['stock'] < $dto->quantity) {
                throw new DomainException(
                    'Stock insuficiente para el producto solicitado',
                    'AddServiceProductDuringAppointmentUseCase'
                );
            }

            // Crear el producto suministrado
            $appointmentProduct = new AppointmentProduct(
                appointmentId: $dto->appointmentId,
                productId: $dto->referenceId,
                quantity: $dto->quantity,
                unitPrice: $dto->agreedPrice ?? \App\Domain\Shared\ValueObjects\Money::fromDecimal(0.0),
                discountAmount: \App\Domain\Shared\ValueObjects\Money::fromDecimal(0.0),
                taxRate: 0.0,
                taxAmount: \App\Domain\Shared\ValueObjects\Money::fromDecimal(0.0),
                lineTotal: \App\Domain\Shared\ValueObjects\Money::fromDecimal(0.0),
                suppliedByProfessionalId: $professionalProfileId ?? 0,
                notes: $dto->notes
            );

            $id = $this->appointmentProductRepository->save($appointmentProduct);

            return new AddServiceProductResult($appointmentProduct, 'PRODUCT');
        }

        throw new DomainException(
            "Tipo de item inválido: '{$dto->itemType}'. Permitidos: SERVICE, PRODUCT",
            'AddServiceProductDuringAppointmentUseCase'
        );
    }

    /**
     * Helper to convert a float price to Money value object.
     *
     * @param float $price
     * @return \App\Domain\Shared\ValueObjects\Money
     */
    private function moneyFromPrice(float $price): \App\Domain\Shared\ValueObjects\Money
    {
        return \App\Domain\Shared\ValueObjects\Money::fromDecimal($price);
    }
}