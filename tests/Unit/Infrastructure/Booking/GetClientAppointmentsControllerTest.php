<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Booking;

use App\Domain\Booking\Repositories\AppointmentRepositoryInterface;
use App\Infrastructure\Booking\Http\GetClientAppointmentsController;
use PHPUnit\Framework\TestCase;

/**
 * GetClientAppointmentsControllerTest
 *
 * Verifica el comportamiento del controlador GET /api/v1/app/appointments.
 *
 * Cumple:
 *  - Skill 1  — strict_types, tipado estricto.
 *  - Skill 10 — Zero-Trust: valida que auth_user sea obligatorio.
 *
 * NOTA: ResponseHelper::json() y GlobalExceptionHandler::emitRfc7807Response()
 * emiten headers y output. Usamos output buffering para capturar y evitar
 * errores de "headers already sent" en el entorno de test.
 */
final class GetClientAppointmentsControllerTest extends TestCase
{
    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Construye el controller con un mock del repositorio ya configurado.
     *
     * @param array<int, array<string,mixed>> $appointmentsToReturn
     */
    private function buildController(array $appointmentsToReturn = []): array
    {
        $repo = $this->createMock(AppointmentRepositoryInterface::class);
        $repo->method('findByClientId')->willReturn($appointmentsToReturn);

        $controller = new GetClientAppointmentsController($repo);

        return [$controller, $repo];
    }

    // -------------------------------------------------------------------------
    // Tests: autenticación (Zero-Trust)
    // -------------------------------------------------------------------------

    /**
     * @test
     * Sin auth_user → el repositorio NO debe ser llamado.
     */
    public function testRepositoryIsNotCalledWhenAuthUserIsAbsent(): void
    {
        $repo = $this->createMock(AppointmentRepositoryInterface::class);
        $repo->expects($this->never())->method('findByClientId');

        $controller = new GetClientAppointmentsController($repo);

        ob_start();
        $controller->handle([]);
        ob_end_clean();
    }

    /**
     * @test
     * auth_user sin user_id → el repositorio NO debe ser llamado.
     */
    public function testRepositoryIsNotCalledWhenUserIdIsMissing(): void
    {
        $repo = $this->createMock(AppointmentRepositoryInterface::class);
        $repo->expects($this->never())->method('findByClientId');

        $controller = new GetClientAppointmentsController($repo);

        ob_start();
        $controller->handle(['auth_user' => ['email' => 'test@example.com']]);
        ob_end_clean();
    }

    // -------------------------------------------------------------------------
    // Tests: flujo exitoso
    // -------------------------------------------------------------------------

    /**
     * @test
     * Con auth_user válido → findByClientId() es llamado con el user_id correcto.
     */
    public function testFindByClientIdIsCalledWithCorrectClientId(): void
    {
        $repo = $this->createMock(AppointmentRepositoryInterface::class);
        $repo->expects($this->once())
             ->method('findByClientId')
             ->with(42)
             ->willReturn([]);

        $controller = new GetClientAppointmentsController($repo);

        ob_start();
        $controller->handle(['auth_user' => ['user_id' => 42]]);
        ob_end_clean();
    }

    /**
     * @test
     * El repositorio retorna citas con todos los campos de F-04 (detalle completo).
     * Verifica que findByClientId es llamado y retorna el payload enriquecido.
     */
    public function testRepositoryReturnsFullAppointmentDetailFields(): void
    {
        $expectedAppointment = [
            'id'                      => 1,
            'service_name'            => 'Keratina Premium',
            'category'                => 'Cabello',
            'date'                    => '2026-12-15',
            'time'                    => '10:00:00',
            'fecha_formateada'        => 'lunes, 15 de diciembre de 2026',
            'status'                  => 'CONFIRMED',
            'estado'                  => 'Confirmada',
            'price'                   => 180000,
            'precio'                  => '$180.000',
            'branch_name'             => 'Sede Principal',
            'notes'                   => 'Alergia a productos con amoniaco',
            'professional_name'       => 'Valentina Ríos',
            'professional_profile_id' => 5,
            'duration_minutes'        => 180,
            'professional_bio'        => 'Especialista en tratamientos capilares',
            'rating_id'               => null,
            'rating_score'            => null,
            'rating_comments'         => null,
            // F-04: nuevos campos de detalle completo
            'cancellation_reason'     => null,
            'created_at'              => '2026-11-10 09:30:00',
        ];

        $repo = $this->createMock(AppointmentRepositoryInterface::class);
        $repo->expects($this->once())
             ->method('findByClientId')
             ->with(7)
             ->willReturn([$expectedAppointment]);

        $controller = new GetClientAppointmentsController($repo);

        ob_start();
        $controller->handle(['auth_user' => ['user_id' => 7]]);
        $output = ob_get_clean();

        // Verificamos que el output JSON contiene los campos de F-04
        $this->assertStringContainsString('Keratina Premium', $output);
        $this->assertStringContainsString('Valentina Ríos', $output);
        $this->assertStringContainsString('2026-11-10 09:30:00', $output);
    }

    /**
     * @test
     * Cita cancelada con motivo → cancellation_reason presente en el payload.
     */
    public function testRepositoryReturnsCancellationReasonForCancelledAppointment(): void
    {
        $cancelledAppointment = [
            'id'                      => 99,
            'service_name'            => 'Manicure Gel',
            'category'                => 'Uñas',
            'date'                    => '2026-11-01',
            'time'                    => '14:00:00',
            'fecha_formateada'        => 'domingo, 1 de noviembre de 2026',
            'status'                  => 'CANCELLED',
            'estado'                  => 'Cancelada',
            'price'                   => 55000,
            'precio'                  => '$55.000',
            'branch_name'             => 'Sede Norte',
            'notes'                   => null,
            'professional_name'       => 'Camila Torres',
            'professional_profile_id' => 3,
            'duration_minutes'        => 60,
            'professional_bio'        => null,
            'rating_id'               => null,
            'rating_score'            => null,
            'rating_comments'         => null,
            // F-04: motivo de cancelación presente
            'cancellation_reason'     => 'Cliente solicitó cancelación por viaje',
            'created_at'              => '2026-10-28 11:00:00',
        ];

        $repo = $this->createMock(AppointmentRepositoryInterface::class);
        $repo->expects($this->once())
             ->method('findByClientId')
             ->with(15)
             ->willReturn([$cancelledAppointment]);

        $controller = new GetClientAppointmentsController($repo);

        ob_start();
        $controller->handle(['auth_user' => ['user_id' => 15]]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Cliente solicitó cancelación por viaje', $output);
        $this->assertStringContainsString('CANCELLED', $output);
    }

    /**
     * @test
     * Cita completada con calificación → rating_score y rating_comments presentes.
     */
    public function testRepositoryReturnsRatingFieldsForCompletedAppointment(): void
    {
        $ratedAppointment = [
            'id'                      => 55,
            'service_name'            => 'Hidratación Profunda',
            'category'                => 'Facial',
            'date'                    => '2026-10-20',
            'time'                    => '09:00:00',
            'fecha_formateada'        => 'martes, 20 de octubre de 2026',
            'status'                  => 'COMPLETED',
            'estado'                  => 'Completada',
            'price'                   => 95000,
            'precio'                  => '$95.000',
            'branch_name'             => 'Sede Sur',
            'notes'                   => 'Piel sensible',
            'professional_name'       => 'Andrea López',
            'professional_profile_id' => 8,
            'duration_minutes'        => 75,
            'professional_bio'        => 'Especialista en tratamientos faciales',
            'rating_id'               => 12,
            'rating_score'            => 5,
            'rating_comments'         => 'Excelente servicio, muy profesional',
            // F-04: campos de detalle completo
            'cancellation_reason'     => null,
            'created_at'              => '2026-10-15 16:45:00',
        ];

        $repo = $this->createMock(AppointmentRepositoryInterface::class);
        $repo->expects($this->once())
             ->method('findByClientId')
             ->with(23)
             ->willReturn([$ratedAppointment]);

        $controller = new GetClientAppointmentsController($repo);

        ob_start();
        $controller->handle(['auth_user' => ['user_id' => 23]]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Excelente servicio, muy profesional', $output);
        $this->assertStringContainsString('Hidratación Profunda', $output);
        $this->assertStringContainsString('2026-10-15 16:45:00', $output);
    }

    /**
     * @test
     * Cuando el repositorio no encuentra citas → retorna array vacío.
     */
    public function testReturnsEmptyArrayWhenClientHasNoAppointments(): void
    {
        $repo = $this->createMock(AppointmentRepositoryInterface::class);
        $repo->expects($this->once())
             ->method('findByClientId')
             ->with(99)
             ->willReturn([]);

        $controller = new GetClientAppointmentsController($repo);

        ob_start();
        $controller->handle(['auth_user' => ['user_id' => 99]]);
        $output = ob_get_clean();

        // El output debe contener el mensaje de éxito y data vacía
        $this->assertStringContainsString('exitosamente', $output);
    }
}
