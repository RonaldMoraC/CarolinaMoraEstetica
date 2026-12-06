<?php
declare(strict_types=1);

namespace Tests\Application\Booking\Operation;

use PHPUnit\Framework\TestCase;
use App\Application\Booking\Operation\AddServiceProductDuringAppointmentUseCase;
use App\Application\Booking\Operation\AddServiceProductDTO;
use App\Domain\Booking\Repositories\AppointmentRepositoryInterface;
use App\Domain\Booking\Repositories\AppointmentServiceExtraRepositoryInterface;
use App\Domain\Booking\Repositories\AppointmentProductRepositoryInterface;
use App\Domain\Catalog\Repositories\ServiceRepositoryInterface;
use App\Domain\Inventory\Repositories\InventoryCatalogRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;
use PHPUnit\Framework\MockObject\MockObject;

class AddServiceProductDuringAppointmentUseCaseTest extends TestCase
{
    private MockObject|AppointmentRepositoryInterface $appointmentRepo;
    private MockObject|AppointmentServiceExtraRepositoryInterface $serviceExtraRepo;
    private MockObject|AppointmentProductRepositoryInterface $productRepo;
    private MockObject|ServiceRepositoryInterface $serviceRepo;
    private MockObject|InventoryCatalogRepositoryInterface $inventoryRepo;
    private AddServiceProductDuringAppointmentUseCase $useCase;

    protected function setUp(): void
    {
        $this->appointmentRepo = $this->createMock(AppointmentRepositoryInterface::class);
        $this->serviceExtraRepo = $this->createMock(AppointmentServiceExtraRepositoryInterface::class);
        $this->productRepo = $this->createMock(AppointmentProductRepositoryInterface::class);
        $this->serviceRepo = $this->createMock(ServiceRepositoryInterface::class);
        $this->inventoryRepo = $this->createMock(InventoryCatalogRepositoryInterface::class);

        $this->useCase = new AddServiceProductDuringAppointmentUseCase(
            $this->appointmentRepo,
            $this->serviceExtraRepo,
            $this->productRepo,
            $this->serviceRepo,
            $this->inventoryRepo
        );
    }

    public function testAddServiceSuccessfully(): void
    {
        $appointment = $this->createMock(\App\Domain\Booking\Entities\Appointment::class);
        $this->appointmentRepo->method('findById')->willReturn($appointment);

        // Service is returned as an array, not an object
        $service = ['service_id' => 1, 'base_price' => 100.0];
        $this->serviceRepo->method('findById')->willReturn($service);

        $this->serviceExtraRepo->expects($this->once())->method('save')->willReturn(1);

        $dto = new AddServiceProductDTO(
            appointmentId: 1,
            itemType: 'SERVICE',
            referenceId: 1,
            quantity: 1.0,
            agreedPrice: \App\Domain\Shared\ValueObjects\Money::fromDecimal(100.0),
            notes: 'Test service',
            actorId: 1,
            actorRoles: []
        );
        $result = $this->useCase->execute($dto, 1, []);

        $this->assertEquals('SERVICE', $result->itemType);
    }

    public function testAddProductInsufficientStockFails(): void
    {
        $appointment = $this->createMock(\App\Domain\Booking\Entities\Appointment::class);
        $this->appointmentRepo->method('findById')->willReturn($appointment);

        $this->inventoryRepo->method('findById')->willReturn(['stock' => 0]);

        $dto = new AddServiceProductDTO(
            appointmentId: 1,
            itemType: 'PRODUCT',
            referenceId: 1,
            quantity: 5.0,
            agreedPrice: \App\Domain\Shared\ValueObjects\Money::fromDecimal(50.0),
            notes: 'Test product',
            actorId: 1,
            actorRoles: []
        );

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Stock insuficiente para el producto solicitado');

        $this->useCase->execute($dto, 1, []);
    }
}
