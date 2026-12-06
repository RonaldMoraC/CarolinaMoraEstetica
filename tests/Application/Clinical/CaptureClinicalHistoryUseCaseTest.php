<?php
declare(strict_types=1);

namespace Tests\Application\Clinical;

use PHPUnit\Framework\TestCase;
use App\Application\Clinical\CaptureClinicalHistoryUseCase;
use App\Application\Clinical\CaptureClinicalHistoryDTO;
use App\Domain\Clinical\Entities\ClinicalHistory;
use App\Domain\Clinical\Repositories\ClinicalHistoryRepositoryInterface;
use App\Domain\Booking\Repositories\AppointmentRepositoryInterface;
use App\Domain\Booking\Entities\Appointment;
use App\Domain\Shared\Exceptions\DomainException;
use PHPUnit\Framework\MockObject\MockObject;

class CaptureClinicalHistoryUseCaseTest extends TestCase
{
    private MockObject|ClinicalHistoryRepositoryInterface $repository;
    private MockObject|AppointmentRepositoryInterface $appointmentRepo;
    private CaptureClinicalHistoryUseCase $useCase;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(ClinicalHistoryRepositoryInterface::class);
        $this->appointmentRepo = $this->createMock(AppointmentRepositoryInterface::class);
        $this->useCase = new CaptureClinicalHistoryUseCase($this->repository, $this->appointmentRepo);
    }

    public function testCaptureNewHistorySuccessfully(): void
    {
        $dto = new CaptureClinicalHistoryDTO(
            1, // appointmentId
            'Anamnesis test',
            'Hallazgos',
            'Diagnostico',
            'Plan',
            'Evolucion',
            []
        );

        $this->repository->expects($this->once())
            ->method('findByAppointmentId')
            ->with(1)
            ->willReturn(null);

        $this->repository->expects($this->once())
            ->method('save')
            ->willReturn(10);

        $result = $this->useCase->execute($dto, 1, ['SUPER_ADMIN']);

        $this->assertTrue($result->newlyCreated);
        $this->assertEquals(10, $result->entity->getClinicalHistoryId());
    }

    public function testUpdateExistingHistoryWithValidPermissions(): void
    {
        $existingHistory = $this->createMock(ClinicalHistory::class);
        $existingHistory->expects($this->once())
            ->method('canBeEditedBy')
            ->willReturn(true);

        $dto = new CaptureClinicalHistoryDTO(
            1,
            'Anamnesis actualizada',
            'Hallazgos',
            'Diagnostico',
            'Plan',
            'Evolucion',
            []
        );

        $this->repository->method('findByAppointmentId')
            ->willReturn($existingHistory);

        $this->repository->expects($this->once())
            ->method('update')
            ->willReturn(true);

        $result = $this->useCase->execute($dto, 1, ['SPECIALIST'], 5);

        $this->assertFalse($result->newlyCreated);
    }

    public function testUpdateExistingHistoryFailsWithoutPermissions(): void
    {
        $existingHistory = $this->createMock(ClinicalHistory::class);
        $existingHistory->method('canBeEditedBy')
            ->willReturn(false);

        $this->repository->method('findByAppointmentId')
            ->willReturn($existingHistory);

        $dto = new CaptureClinicalHistoryDTO(1, '...', '...', '...', '...', '...', []);

        $this->expectException(DomainException::class);
        $this->useCase->execute($dto, 1, ['SPECIALIST'], 99);
    }
}
