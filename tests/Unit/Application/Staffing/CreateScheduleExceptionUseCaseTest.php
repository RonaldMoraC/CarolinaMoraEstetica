<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Staffing;

use App\Application\Staffing\ManageExceptions\CreateScheduleExceptionUseCase;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Staffing\Entities\ScheduleException;
use App\Domain\Staffing\Repositories\StaffingRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class CreateScheduleExceptionUseCaseTest extends TestCase
{
    public function testExecuteCreatesScheduleExceptionSuccessfully(): void
    {
        $repoMock = $this->createMock(StaffingRepositoryInterface::class);
        $repoMock->expects($this->once())
            ->method('findProfessionalProfileById')
            ->with(1)
            ->willReturn(['professional_profile_id' => 1, 'operational_status' => 'ACTIVE']);

        $repoMock->expects($this->once())
            ->method('getExceptionsInTimeRange')
            ->willReturn([]);

        $repoMock->expects($this->once())
            ->method('saveScheduleException')
            ->with($this->isInstanceOf(ScheduleException::class));

        $useCase = new CreateScheduleExceptionUseCase($repoMock);
        $exception = $useCase->execute(
            professionalId: 1,
            start: '2026-12-01 08:00:00',
            end: '2026-12-01 18:00:00',
            reason: 'VACATION',
            fullDay: true
        );

        $this->assertSame(1, $exception->getProfessionalId());
        $this->assertSame('VACATION', $exception->getBlockingReason());
        $this->assertTrue($exception->isFullDayBlock());
    }

    public function testExecuteThrowsExceptionWhenProfessionalIsNotActive(): void
    {
        $repoMock = $this->createMock(StaffingRepositoryInterface::class);
        $repoMock->expects($this->once())
            ->method('findProfessionalProfileById')
            ->with(2)
            ->willReturn(['professional_profile_id' => 2, 'operational_status' => 'INACTIVE']);

        $useCase = new CreateScheduleExceptionUseCase($repoMock);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('El profesional debe estar activo para crear excepciones.');

        $useCase->execute(
            professionalId: 2,
            start: '2026-12-01 08:00:00',
            end: '2026-12-01 18:00:00',
            reason: 'VACATION'
        );
    }

    public function testExecuteThrowsExceptionWhenScheduleExceptionOverlaps(): void
    {
        $repoMock = $this->createMock(StaffingRepositoryInterface::class);
        $repoMock->expects($this->once())
            ->method('findProfessionalProfileById')
            ->with(1)
            ->willReturn(['professional_profile_id' => 1, 'operational_status' => 'ACTIVE']);

        $repoMock->expects($this->once())
            ->method('getExceptionsInTimeRange')
            ->willReturn([
                [
                    'schedule_exception_id' => 99,
                    'professional_profile_id' => 1,
                    'start_datetime' => '2026-12-01 07:00:00',
                    'end_datetime' => '2026-12-01 12:00:00',
                    'reason' => 'SICK_LEAVE'
                ]
            ]);

        $useCase = new CreateScheduleExceptionUseCase($repoMock);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('La excepción de agenda se solapa con otra excepción ya registrada.');

        $useCase->execute(
            professionalId: 1,
            start: '2026-12-01 08:00:00',
            end: '2026-12-01 18:00:00',
            reason: 'VACATION'
        );
    }
}
