<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Booking;

use App\Application\Booking\CancelBooking\CancelAppointmentDTO;
use App\Application\Booking\CancelBooking\CancelAppointmentUseCase;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Booking\Http\CancelAppointmentController;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;
use PHPUnit\Framework\TestCase;

/**
 * CancelAppointmentControllerTest
 *
 * Valida la capa HTTP del controlador de cancelación de citas (F-06).
 *
 * Cumple:
 *  - Skill 1  — strict_types, inyección por constructor.
 *  - Skill 4  — Formato de error estandarizado RFC 7807 (application/problem+json).
 *  - Skill 10 — Principio Zero-Trust: auth_user obligatorio y sanitización perimetral.
 */
final class CancelAppointmentControllerTest extends TestCase
{
    /**
     * @test
     * Rechaza con HTTP 400 si el ID de la cita no es un entero positivo.
     */
    public function testReturns400WhenAppointmentIdIsInvalid(): void
    {
        $useCase = $this->createMock(CancelAppointmentUseCase::class);
        $useCase->expects($this->never())->method('execute');

        $controller = new CancelAppointmentController($useCase);

        ob_start();
        $controller->handle(['id' => 0, 'auth_user' => ['user_id' => 12]]);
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
        $useCase = $this->createMock(CancelAppointmentUseCase::class);
        $useCase->expects($this->never())->method('execute');

        $controller = new CancelAppointmentController($useCase);

        ob_start();
        $controller->handle(['id' => 25]);
        $output = ob_get_clean();

        $this->assertStringContainsString('No autorizado', $output);
        $this->assertStringContainsString('401', $output);
    }

    /**
     * @test
     * Retorna HTTP 200 en cancelación exitosa sin motivo explícito.
     */
    public function testReturns200OnSuccessfulCancellationWithoutReason(): void
    {
        $useCase = $this->createMock(CancelAppointmentUseCase::class);
        $useCase->expects($this->once())
            ->method('execute')
            ->with($this->callback(function (CancelAppointmentDTO $dto) {
                return $dto->appointmentId === 30
                    && $dto->userId === 8
                    && $dto->userRole === 'CLIENT'
                    && $dto->reason === null;
            }))
            ->willReturn([
                'appointment_id'  => 30,
                'previous_status' => 'CONFIRMED',
                'new_status'      => 'CANCELLED',
                'cancelled_at'    => '2026-11-12 17:00:00'
            ]);

        $controller = new CancelAppointmentController($useCase);

        ob_start();
        $controller->handle([
            'id' => 30,
            'auth_user' => ['user_id' => 8, 'role' => 'CLIENT']
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Cita cancelada exitosamente', $output);
        $this->assertStringContainsString('CANCELLED', $output);
    }

    /**
     * @test
     * Retorna HTTP 200 y transmite el motivo (reason) cuando el cliente lo envía en el body JSON (F-06).
     */
    public function testReturns200OnSuccessfulCancellationWithReason(): void
    {
        $useCase = $this->createMock(CancelAppointmentUseCase::class);
        $useCase->expects($this->once())
            ->method('execute')
            ->with($this->callback(function (CancelAppointmentDTO $dto) {
                return $dto->appointmentId === 45
                    && $dto->userId === 14
                    && $dto->reason === 'Imprevisto laboral de última hora';
            }))
            ->willReturn([
                'appointment_id'  => 45,
                'previous_status' => 'PENDING',
                'new_status'      => 'CANCELLED',
                'cancelled_at'    => '2026-11-12 17:05:00'
            ]);

        $controller = new CancelAppointmentController($useCase);

        ob_start();
        $controller->handle([
            'id' => 45,
            'auth_user' => ['user_id' => 14, 'role' => 'CLIENT'],
            'body' => [
                'reason' => 'Imprevisto laboral de última hora'
            ]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Cita cancelada exitosamente', $output);
    }

    /**
     * @test
     * Retorna RFC 7807 con status 404 si la cita no existe.
     */
    public function testReturns404WhenAppointmentNotFound(): void
    {
        $useCase = $this->createMock(CancelAppointmentUseCase::class);
        $useCase->expects($this->once())
            ->method('execute')
            ->willThrowException(new NotFoundException('La cita #888 no fue encontrada.'));

        $controller = new CancelAppointmentController($useCase);

        ob_start();
        $controller->handle([
            'id' => 888,
            'auth_user' => ['user_id' => 5],
            'body' => ['reason' => 'Ya no deseo el servicio']
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Cita no encontrada', $output);
        $this->assertStringContainsString('404', $output);
    }

    /**
     * @test
     * Retorna RFC 7807 con status 422 si la cita pertenece a otro cliente.
     */
    public function testReturns422WhenClientDoesNotOwnAppointment(): void
    {
        $useCase = $this->createMock(CancelAppointmentUseCase::class);
        $useCase->expects($this->once())
            ->method('execute')
            ->willThrowException(new DomainException('No tienes permisos para cancelar la cita #50. La cita pertenece a otro cliente.'));

        $controller = new CancelAppointmentController($useCase);

        ob_start();
        $controller->handle([
            'id' => 50,
            'auth_user' => ['user_id' => 99, 'role' => 'CLIENT']
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Operación no permitida', $output);
        $this->assertStringContainsString('422', $output);
    }

    /**
     * @test
     * Retorna RFC 7807 con status 422 si faltan menos de 24 horas para la cita.
     */
    public function testReturns422WhenLessThan24HoursRemaining(): void
    {
        $useCase = $this->createMock(CancelAppointmentUseCase::class);
        $useCase->expects($this->once())
            ->method('execute')
            ->willThrowException(new DomainException('La cita #60 no puede ser cancelada con menos de 24 horas de anticipación.'));

        $controller = new CancelAppointmentController($useCase);

        ob_start();
        $controller->handle([
            'id' => 60,
            'auth_user' => ['user_id' => 5, 'role' => 'CLIENT'],
            'body' => ['reason' => 'No puedo asistir']
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('menos de 24 horas', $output);
        $this->assertStringContainsString('422', $output);
    }

    /**
     * @test
     * Retorna RFC 7807 con status 422 si el estado actual de la cita no es cancelable.
     */
    public function testReturns422WhenStatusNotCancellable(): void
    {
        $useCase = $this->createMock(CancelAppointmentUseCase::class);
        $useCase->expects($this->once())
            ->method('execute')
            ->willThrowException(new DomainException("Solo se pueden cancelar citas en estado PENDING o CONFIRMED."));

        $controller = new CancelAppointmentController($useCase);

        ob_start();
        $controller->handle([
            'id' => 70,
            'auth_user' => ['user_id' => 5, 'role' => 'CLIENT']
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Solo se pueden cancelar citas en estado PENDING o CONFIRMED', $output);
        $this->assertStringContainsString('422', $output);
    }
}
