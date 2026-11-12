<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Staffing;

use PHPUnit\Framework\TestCase;
use App\Application\Staffing\GetAvailableSlots\GetAvailableSlotsUseCase;
use App\Domain\Staffing\Repositories\StaffingRepositoryInterface;
use App\Domain\Booking\Repositories\AppointmentRepositoryInterface;
use App\Domain\Shared\ValueObjects\TimeRange;
use DateTimeImmutable;

class GetAvailableSlotsUseCaseTest extends TestCase
{
    public function testShouldReturnAvailableSlotsExcludingBlockedTimes(): void
    {
        $staffingRepo = $this->createMock(StaffingRepositoryInterface::class);
        $appointmentRepo = $this->createMock(AppointmentRepositoryInterface::class);

        // Mock: Profesional trabaja de 09:00 a 12:00
        $schedule = new \App\Domain\Staffing\Entities\WorkSchedule(1, 1, 1, '09:00:00', '12:00:00');
        $staffingRepo->method('findSchedulesByProfessional')->willReturn([$schedule]);
        $staffingRepo->method('findExceptions')->willReturn([]);

        // Mock: Una cita de 10:00 a 11:00
        $appointment = $this->createMock(\App\Domain\Booking\Entities\Appointment::class);
        $appointment->method('getScheduledTimestamp')->willReturn(
            new DateTimeImmutable('2026-10-26 10:00:00', new \DateTimeZone('America/Bogota'))
        );
        $appointment->method('getEstimatedEndTimestamp')->willReturn(
            new DateTimeImmutable('2026-10-26 11:00:00', new \DateTimeZone('America/Bogota'))
        );
        $appointmentRepo->method('getAppointmentsForDateRange')->willReturn([$appointment]);

        $useCase = new GetAvailableSlotsUseCase($staffingRepo, $appointmentRepo);

        $slots = $useCase->execute(
            1, 1,
            new DateTimeImmutable('2026-10-26 09:00:00', new \DateTimeZone('America/Bogota')),
            new DateTimeImmutable('2026-10-26 09:00:00', new \DateTimeZone('America/Bogota')),
            60
        );

        // Debería haber ranuras disponibles: 09:00-10:00 y 11:00-12:00
        $this->assertGreaterThan(0, count($slots));
        foreach ($slots as $slot) {
            $this->assertFalse($slot->overlapsWith(
                TimeRange::fromStrings('2026-10-26 10:00:00', '2026-10-26 11:00:00')
            ));
        }
    }

    public function testShouldExcludeLunchBreakAndHandleArrayAppointments(): void
    {
        $staffingRepo = $this->createMock(StaffingRepositoryInterface::class);
        $appointmentRepo = $this->createMock(AppointmentRepositoryInterface::class);

        // Profesional trabaja de 08:00 a 17:00 con almuerzo de 12:00 a 13:00 (Lunes = 1)
        $schedule = new \App\Domain\Staffing\Entities\WorkSchedule(
            1, 1, 1, '08:00:00', '17:00:00', '12:00:00', '13:00:00'
        );
        $staffingRepo->method('findSchedulesByProfessional')->willReturn([$schedule]);
        $staffingRepo->method('findExceptions')->willReturn([]);

        // Cita existente como arreglo asociativo (formato retornado por PDO)
        $rawAppointments = [
            [
                'scheduled_timestamp'     => '2026-10-26 09:00:00',
                'estimated_end_timestamp' => '2026-10-26 10:00:00',
                'appointment_status'      => 'CONFIRMED'
            ]
        ];
        $appointmentRepo->method('getAppointmentsForDateRange')->willReturn($rawAppointments);

        $useCase = new GetAvailableSlotsUseCase($staffingRepo, $appointmentRepo);

        $slots = $useCase->execute(
            1, 1,
            new DateTimeImmutable('2026-10-26 08:00:00', new \DateTimeZone('America/Bogota')),
            new DateTimeImmutable('2026-10-26 17:00:00', new \DateTimeZone('America/Bogota')),
            30
        );

        $this->assertNotEmpty($slots);

        $lunchRange = TimeRange::fromStrings('2026-10-26 12:00:00', '2026-10-26 13:00:00');
        $bookedRange = TimeRange::fromStrings('2026-10-26 09:00:00', '2026-10-26 10:00:00');

        foreach ($slots as $slot) {
            $this->assertFalse($slot->overlapsWith($lunchRange), 'Una ranura no puede solaparse con el almuerzo');
            $this->assertFalse($slot->overlapsWith($bookedRange), 'Una ranura no puede solaparse con citas confirmadas');
        }
    }

    public function testShouldUseClinicDefaultScheduleWhenNoneConfigured(): void
    {
        $staffingRepo = $this->createMock(StaffingRepositoryInterface::class);
        $appointmentRepo = $this->createMock(AppointmentRepositoryInterface::class);

        // Sin horarios registrados
        $staffingRepo->method('findSchedulesByProfessional')->willReturn([]);
        $staffingRepo->method('findExceptions')->willReturn([]);
        $appointmentRepo->method('getAppointmentsForDateRange')->willReturn([]);

        $useCase = new GetAvailableSlotsUseCase($staffingRepo, $appointmentRepo);

        // Lunes 2026-10-26
        $slots = $useCase->execute(
            1, 1,
            new DateTimeImmutable('2026-10-26 08:00:00', new \DateTimeZone('America/Bogota')),
            new DateTimeImmutable('2026-10-26 18:00:00', new \DateTimeZone('America/Bogota')),
            60
        );

        $this->assertNotEmpty($slots);
        $this->assertSame('08:00', $slots[0]->getStart()->format('H:i'));
    }

    public function testShouldReturnEmptySlotsOnSunday(): void
    {
        $staffingRepo = $this->createMock(StaffingRepositoryInterface::class);
        $appointmentRepo = $this->createMock(AppointmentRepositoryInterface::class);

        $useCase = new GetAvailableSlotsUseCase($staffingRepo, $appointmentRepo);

        // 2026-11-15 es domingo
        $slots = $useCase->execute(
            1, 1,
            new DateTimeImmutable('2026-11-15 00:00:00', new \DateTimeZone('America/Bogota')),
            new DateTimeImmutable('2026-11-15 23:59:59', new \DateTimeZone('America/Bogota')),
            30
        );

        $this->assertEmpty($slots, 'No deben generarse turnos disponibles en domingo');
    }

    public function testShouldReturnEmptySlotsOnColombianHoliday(): void
    {
        $staffingRepo = $this->createMock(StaffingRepositoryInterface::class);
        $appointmentRepo = $this->createMock(AppointmentRepositoryInterface::class);

        $useCase = new GetAvailableSlotsUseCase($staffingRepo, $appointmentRepo);

        // 2026-12-25 es festivo oficial (Navidad)
        $slots = $useCase->execute(
            1, 1,
            new DateTimeImmutable('2026-12-25 00:00:00', new \DateTimeZone('America/Bogota')),
            new DateTimeImmutable('2026-12-25 23:59:59', new \DateTimeZone('America/Bogota')),
            30
        );

        $this->assertEmpty($slots, 'No deben generarse turnos disponibles en día festivo');
    }

    public function testShouldGenerateContiguousSlotsForServicesShorterThan30Minutes(): void
    {
        $staffingRepo = $this->createMock(StaffingRepositoryInterface::class);
        $appointmentRepo = $this->createMock(AppointmentRepositoryInterface::class);

        // Profesional trabaja de 08:00 a 09:00 (Lunes = 1)
        $schedule = new \App\Domain\Staffing\Entities\WorkSchedule(1, 1, 1, '08:00:00', '09:00:00');
        $staffingRepo->method('findSchedulesByProfessional')->willReturn([$schedule]);
        $staffingRepo->method('findExceptions')->willReturn([]);
        $appointmentRepo->method('getAppointmentsForDateRange')->willReturn([]);

        $useCase = new GetAvailableSlotsUseCase($staffingRepo, $appointmentRepo);

        // Servicio de 15 minutos en un bloque de 1 hora (08:00 a 09:00)
        // Con stepMinutes = max(30, 15) = 30, se generan ranuras cada 30 min (08:00, 08:30)
        $slots = $useCase->execute(
            1, 1,
            new DateTimeImmutable('2026-10-26 08:00:00', new \DateTimeZone('America/Bogota')),
            new DateTimeImmutable('2026-10-26 09:00:00', new \DateTimeZone('America/Bogota')),
            15
        );

        $this->assertNotEmpty($slots);
        $this->assertSame('08:00', $slots[0]->getStart()->format('H:i'));
        $this->assertSame('08:15', $slots[0]->getEnd()->format('H:i'));
    }

    public function testShouldGenerateSlotsForLongDurationServiceWithoutOverflow(): void
    {
        $staffingRepo = $this->createMock(StaffingRepositoryInterface::class);
        $appointmentRepo = $this->createMock(AppointmentRepositoryInterface::class);

        // Profesional trabaja de 08:00 a 11:00 (Lunes = 1)
        $schedule = new \App\Domain\Staffing\Entities\WorkSchedule(1, 1, 1, '08:00:00', '11:00:00');
        $staffingRepo->method('findSchedulesByProfessional')->willReturn([$schedule]);
        $staffingRepo->method('findExceptions')->willReturn([]);
        $appointmentRepo->method('getAppointmentsForDateRange')->willReturn([]);

        $useCase = new GetAvailableSlotsUseCase($staffingRepo, $appointmentRepo);

        // Servicio de 90 minutos (1.5 horas).
        // En un bloque de 3h (08:00 a 11:00) con paso de 30 min:
        // 08:00 - 09:30
        // 08:30 - 10:00
        // 09:00 - 10:30
        // 09:30 - 11:00
        $slots = $useCase->execute(
            1, 1,
            new DateTimeImmutable('2026-10-26 08:00:00', new \DateTimeZone('America/Bogota')),
            new DateTimeImmutable('2026-10-26 11:00:00', new \DateTimeZone('America/Bogota')),
            90
        );

        $this->assertCount(4, $slots);
        $this->assertSame('08:00', $slots[0]->getStart()->format('H:i'));
        $this->assertSame('09:30', $slots[0]->getEnd()->format('H:i'));
        $this->assertSame('09:30', $slots[3]->getStart()->format('H:i'));
        $this->assertSame('11:00', $slots[3]->getEnd()->format('H:i'));
    }
}
