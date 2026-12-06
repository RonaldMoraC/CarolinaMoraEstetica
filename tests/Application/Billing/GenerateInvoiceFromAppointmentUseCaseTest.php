<?php
declare(strict_types=1);

namespace Tests\Application\Billing;

use PHPUnit\Framework\TestCase;
use App\Application\Billing\GenerateInvoiceFromAppointmentUseCase;
use App\Application\Billing\GenerateInvoiceDTO;
use App\Application\Billing\GenerateInvoiceResult;
use App\Domain\Booking\Entities\Appointment;
use App\Domain\Billing\Entities\Invoice;
use App\Domain\Booking\Repositories\AppointmentRepositoryInterface;
use App\Domain\Booking\Repositories\AppointmentServiceExtraRepositoryInterface;
use App\Domain\Booking\Repositories\AppointmentProductRepositoryInterface;
use App\Domain\Billing\Repositories\InvoiceRepositoryInterface;
use App\Domain\Catalog\Repositories\ServiceRepositoryInterface;
use App\Domain\Catalog\Repositories\PromotionRepositoryInterface;
use App\Domain\Inventory\Repositories\InventoryCatalogRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;
use PHPUnit\Framework\MockObject\MockObject;

class GenerateInvoiceFromAppointmentUseCaseTest extends TestCase
{
    private MockObject|InvoiceRepositoryInterface $invoiceRepo;
    private MockObject|AppointmentRepositoryInterface $appointmentRepo;
    private MockObject|AppointmentServiceExtraRepositoryInterface $serviceExtraRepo;
    private MockObject|AppointmentProductRepositoryInterface $productRepo;
    private MockObject|ServiceRepositoryInterface $serviceRepo;
    private MockObject|PromotionRepositoryInterface $promotionRepo;
    private MockObject|InventoryCatalogRepositoryInterface $inventoryRepo;
    private GenerateInvoiceFromAppointmentUseCase $useCase;

    protected function setUp(): void
    {
        $this->invoiceRepo = $this->createMock(InvoiceRepositoryInterface::class);
        $this->appointmentRepo = $this->createMock(AppointmentRepositoryInterface::class);
        $this->serviceExtraRepo = $this->createMock(AppointmentServiceExtraRepositoryInterface::class);
        $this->productRepo = $this->createMock(AppointmentProductRepositoryInterface::class);
        $this->serviceRepo = $this->createMock(ServiceRepositoryInterface::class);
        $this->promotionRepo = $this->createMock(PromotionRepositoryInterface::class);
        $this->inventoryRepo = $this->createMock(InventoryCatalogRepositoryInterface::class);

        $this->useCase = new GenerateInvoiceFromAppointmentUseCase(
            $this->invoiceRepo,
            $this->appointmentRepo,
            $this->serviceExtraRepo,
            $this->productRepo,
            $this->serviceRepo,
            $this->promotionRepo,
            $this->inventoryRepo
        );
    }

    public function testGenerateInvoiceSuccessfully(): void
    {
        $appointment = $this->createMock(Appointment::class);
        $appointment->method('getAppointmentId')->willReturn(1);
        $appointment->method('getStatusCode')->willReturn('COMPLETED');
        $appointment->method('getClientProfileId')->willReturn(1);
        $appointment->method('getProfessionalProfileId')->willReturn(2);

        $this->appointmentRepo->method('findById')->willReturn($appointment);
        $this->invoiceRepo->method('findByAppointmentId')->willReturn(null);
        $this->serviceExtraRepo->method('findByAppointmentAndStatus')->willReturn([]);
        $this->productRepo->method('findByAppointmentId')->willReturn([]);

        // We need to mock Invoice::save to return an ID
        $this->invoiceRepo->expects($this->once())
            ->method('save')
            ->willReturn(100);

        // No items expected since both repos return empty arrays
        $this->invoiceRepo->expects($this->never())
            ->method('saveInvoiceItem');

        $dto = new GenerateInvoiceDTO(
            appointmentId: 1,
            actorId: 1,
            actorRoles: ['RECEPTIONIST'],
            paymentMethod: 'CASH',
            gatewayRef: null,
            notes: 'Test invoice'
        );

        $result = $this->useCase->execute($dto, 1, ['RECEPTIONIST']);

        $this->assertInstanceOf(GenerateInvoiceResult::class, $result);
        $this->assertFalse($result->alreadyExists);
    }

    public function testGenerateInvoiceIdempotentReturnsExisting(): void
    {
        $appointment = $this->createMock(Appointment::class);
        $appointment->method('getAppointmentId')->willReturn(1);
        $appointment->method('getStatusCode')->willReturn('COMPLETED');

        $existingInvoice = $this->createMock(Invoice::class);
        $existingInvoice->method('getInvoiceId')->willReturn(50);

        $this->appointmentRepo->method('findById')->willReturn($appointment);
        $this->invoiceRepo->method('findByAppointmentId')->willReturn($existingInvoice);

        $dto = new GenerateInvoiceDTO(
            appointmentId: 1,
            actorId: 1,
            actorRoles: ['RECEPTIONIST'],
            paymentMethod: 'CASH'
        );

        $result = $this->useCase->execute($dto, 1, ['RECEPTIONIST']);

        $this->assertInstanceOf(GenerateInvoiceResult::class, $result);
        $this->assertTrue($result->alreadyExists);
    }

    public function testGenerateInvoiceFailsWhenNotFinalState(): void
    {
        $appointment = $this->createMock(Appointment::class);
        $appointment->method('getAppointmentId')->willReturn(1);
        $appointment->method('getStatusCode')->willReturn('IN_PROGRESS');

        $this->appointmentRepo->method('findById')->willReturn($appointment);

        $dto = new GenerateInvoiceDTO(
            appointmentId: 1,
            actorId: 1,
            actorRoles: ['RECEPTIONIST'],
            paymentMethod: 'CASH'
        );

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('No se puede generar una factura para una cita que no está en estado COMPLETED');

        $this->useCase->execute($dto, 1, ['RECEPTIONIST']);
    }

    public function testGenerateInvoiceFailsWhenAppointmentNotFound(): void
    {
        $this->appointmentRepo->method('findById')->willReturn(null);

        $dto = new GenerateInvoiceDTO(
            appointmentId: 999,
            actorId: 1,
            actorRoles: ['RECEPTIONIST'],
            paymentMethod: 'CASH'
        );

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('La cita no existe');

        $this->useCase->execute($dto, 1, ['RECEPTIONIST']);
    }
}