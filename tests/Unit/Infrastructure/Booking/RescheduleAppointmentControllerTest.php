<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Booking;

use App\Application\Booking\RescheduleBooking\RescheduleAppointmentDTO;
use App\Application\Booking\RescheduleBooking\RescheduleAppointmentUseCase;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Booking\Http\RescheduleAppointmentController;
use App\Infrastructure\Shared\Errors\Exceptions\ConflictException;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;
use PHPUnit\Framework\TestCase;

/**
 * RescheduleAppointmentControllerTest
 *
 * Valida la capa HTTP del controlador de reprogramación de citas.
 *
 * Cumple:
 *  - Skill 1  — strict_types, inyección de dependencias por constructor.
 *  - Skill 4  — Formato de error estandarizado RFC 7807 (application/problem+json).
 *  - Skill 10 — Principio Zero-Trust: auth_user obligatorio y validación estricta de parámetros.
 */
final class RescheduleAppointmentControllerTest extends TestCase
{
    /**
     * @test
     * Rechaza con HTTP 400 si el ID de la cita no es un entero positivo.
     */
    public function testReturns400WhenAppointmentIdIsInvalid(): void
    {
        $useCase = $this->createMock(RescheduleAppointmentUseCase::class);
        $useCase->expects($this->never())->method('execute');

        $controller = new RescheduleAppointmentController($useCase);

        ob_start();
        $controller->handle(['id' => 0, 'auth_user' => ['user_id' => 5]]);
        $output = ob_get_clean();

        $this->assertStringContainsString('ID de cita inválido', $output);
        $this->assertStringContainsString('400', $output);
    }

    /**
     * @test
     * Rechaza con HTTP 401 si no hay usuario autenticado (Skill 10: Zero-Trust).
     */
    public function testReturns401WhenAuthUserIsMissing(): void
    {
        $useCase = $this->createMock(RescheduleAppointmentUseCase::class);
        $useCase->expects($this->never())->method('execute');

        $controller = new RescheduleAppointmentController($useCase);

        ob_start();
        $controller->handle(['id' => 10]);
        $output = ob_get_clean();

        $this->assertStringContainsString('No autorizado', $output);
        $this->assertStringContainsString('401', $output);
    }

    /**
     * @test
     * Rechaza con HTTP 400 si faltan fecha y hora programada.
     */
    public function testReturns400WhenScheduledDateOrTimeIsMissing(): void
    {
        $useCase = $this->createMock(RescheduleAppointmentUseCase::class);
        $useCase->expects($this->never())->method('execute');

        $controller = new RescheduleAppointmentController($useCase);

        ob_start();
        $controller->handle([
            'id' => 10,
            'auth_user' => ['user_id' => 5],
            'body' => ['reason' => 'Cambio de planes']
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Parámetros incompletos', $output);
        $this->assertStringContainsString('400', $output);
    }

    /**
     * @test
     * Retorna HTTP 200 cuando los parámetros son válidos y la reprogramación es exitosa.
     */
    public function testReturns200OnSuccessfulReschedule(): void
    {
        $useCase = $this->createMock(RescheduleAppointmentUseCase::class);
        $useCase->expects($this->once())
            ->method('execute')
            ->with($this->callback(function (RescheduleAppointmentDTO $dto) {
                return $dto->appointmentId === 10
                    && $dto->userId === 5
                    && $dto->newScheduledDate === '2026-12-21'
                    && $dto->newScheduledTime === '14:00'
                    && $dto->reason === 'Turno de tarde';
            }))
            ->willReturn([
                'appointment_id'          => 10,
                'previous_start'          => '2026-12-01 10:00:00',
                'new_scheduled_timestamp' => '2026-12-21 14:00:00',
                'new_estimated_end'       => '2026-12-21 15:00:00',
                'status'                  => 'CONFIRMED',
                'message'                 => 'Cita reprogramada exitosamente.'
            ]);

        $controller = new RescheduleAppointmentController($useCase);

        ob_start();
        $controller->handle([
            'id' => 10,
            'auth_user' => ['user_id' => 5, 'role' => 'CLIENT'],
            'body' => [
                'scheduled_date' => '2026-12-21',
                'scheduled_time' => '14:00',
                'reason'         => 'Turno de tarde'
            ]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Cita reprogramada exitosamente', $output);
        $this->assertStringContainsString('2026-12-21 14:00:00', $output);
    }

    /**
     * @test
     * Soporta formato alternativo con new_scheduled_timestamp.
     */
    public function testSupportsNewScheduledTimestampFormat(): void
    {
        $useCase = $this->createMock(RescheduleAppointmentUseCase::class);
        $useCase->expects($this->once())
            ->method('execute')
            ->with($this->callback(function (RescheduleAppointmentDTO $dto) {
                return $dto->appointmentId === 15
                    && $dto->newScheduledDate === '2026-12-22'
                    && $dto->newScheduledTime === '11:00:00';
            }))
            ->willReturn([
                'appointment_id'          => 15,
                'previous_start'          => '2026-12-05 10:00:00',
                'new_scheduled_timestamp' => '2026-12-22 11:00:00',
                'new_estimated_end'       => '2026-12-22 12:00:00',
                'status'                  => 'PENDING',
                'message'                 => 'Cita reprogramada exitosamente.'
            ]);

        $controller = new RescheduleAppointmentController($useCase);

        ob_start();
        $controller->handle([
            'id' => 15,
            'auth_user' => ['user_id' => 7],
            'body' => [
                'new_scheduled_timestamp' => '2026-12-22 11:00:00'
            ]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Cita reprogramada exitosamente', $output);
    }

    /**
     * @test
     * Retorna RFC 7807 con status 404 si la cita no existe.
     */
    public function testReturns404WhenAppointmentNotFound(): void
    {
        $useCase = $this->createMock(RescheduleAppointmentUseCase::class);
        $useCase->expects($this->once())
            ->method('execute')
            ->willThrowException(new NotFoundException('La cita #999 no fue encontrada.'));

        $controller = new RescheduleAppointmentController($useCase);

        ob_start();
        $controller->handle([
            'id' => 999,
            'auth_user' => ['user_id' => 5],
            'body' => [
                'scheduled_date' => '2026-12-21',
                'scheduled_time' => '14:00'
            ]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Cita no encontrada', $output);
        $this->assertStringContainsString('404', $output);
    }

    /**
     * @test
     * Retorna RFC 7807 con status 409 cuando hay colisión horaria (Skill 2: Concurrencia).
     */
    public function testReturns409WhenSlotConflictOccurs(): void
    {
        $useCase = $this->createMock(RescheduleAppointmentUseCase::class);
        $useCase->expects($this->once())
            ->method('execute')
            ->willThrowException(new ConflictException('El especialista seleccionado ya cuenta con un servicio agendado.', 409));

        $controller = new RescheduleAppointmentController($useCase);

        ob_start();
        $controller->handle([
            'id' => 10,
            'auth_user' => ['user_id' => 5],
            'body' => [
                'scheduled_date' => '2026-12-21',
                'scheduled_time' => '14:00'
            ]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Conflicto de Horario o Disponibilidad', $output);
        $this->assertStringContainsString('409', $output);
    }

    /**
     * @test
     * Retorna RFC 7807 con status 422 cuando se viola una regla de dominio.
     */
    public function testReturns422WhenDomainRuleIsViolated(): void
    {
        $useCase = $this->createMock(RescheduleAppointmentUseCase::class);
        $useCase->expects($this->once())
            ->method('execute')
            ->willThrowException(new DomainException('Solo se pueden reprogramar citas en estado PENDING o CONFIRMED.'));

        $controller = new RescheduleAppointmentController($useCase);

        ob_start();
        $controller->handle([
            'id' => 10,
            'auth_user' => ['user_id' => 5],
            'body' => [
                'scheduled_date' => '2026-12-21',
                'scheduled_time' => '14:00'
            ]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Conflicto de Regla de Negocio', $output);
        $this->assertStringContainsString('422', $output);
    }
}
