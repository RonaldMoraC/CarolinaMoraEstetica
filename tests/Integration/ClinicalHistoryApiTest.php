<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Clinical\CaptureClinicalHistoryUseCase;
use App\Application\Clinical\GetClinicalHistoryUseCase;
use App\Application\Clinical\CaptureClinicalHistoryDTO;
use App\Domain\Booking\Entities\Appointment;
use App\Domain\Clinical\Repositories\ClinicalHistoryRepositoryInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Test de integración para la API de Historia Clínica.
 * Prueba el flujo completo: HTTP Controller → Use Case → Repositorio → BD.
 */
#[Group('integration')]
final class ClinicalHistoryApiTest extends TestCase
{
    private ?CaptureClinicalHistoryUseCase $captureUseCase = null;
    private ?GetClinicalHistoryUseCase $getUseCase = null;
    private ?ClinicalHistoryRepositoryInterface $repository = null;
    private \PDO|null $pdo = null;

    protected function setUp(): void
    {
        parent::setUp();

        try {
            $router = require __DIR__ . '/../../bootstrap.php';
            $reflection = new \ReflectionClass($router);
            $containerProp = $reflection->getProperty('container');
            $container = $containerProp->getValue($router);

            $this->captureUseCase = $container(CaptureClinicalHistoryUseCase::class);
            $this->getUseCase = $container(GetClinicalHistoryUseCase::class);
            $this->repository = $container(ClinicalHistoryRepositoryInterface::class);
            $this->pdo = $container(\PDO::class);
        } catch (\Throwable $e) {
            restore_error_handler();
            restore_exception_handler();
            $this->markTestSkipped('Base de datos no disponible para test de integración: ' . $e->getMessage());
        }
    }

    protected function tearDown(): void
    {
        if ($this->pdo !== null) {
            restore_error_handler();
            restore_exception_handler();
        }
        parent::tearDown();
    }

    public function test_capture_clinical_history_creates_new_record(): void
    {
        // Buscar una cita
        $stmt = $this->pdo->query("SELECT appointment_id FROM appointment LIMIT 1");
        $appointment = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$appointment) {
            $this->markTestSkipped('No hay citas disponibles para test');
        }

        $appointmentId = (int) $appointment['appointment_id'];

        // Asegurar que la cita esté en IN_PROGRESS (status_id = 4)
        $this->pdo->prepare('UPDATE appointment SET status_id = 4 WHERE appointment_id = ?')->execute([$appointmentId]);

        // Limpiar historial clínico previo si existe
        $this->pdo->prepare('DELETE FROM clinical_history WHERE appointment_id = ?')->execute([$appointmentId]);

        $dto = new CaptureClinicalHistoryDTO(
            appointmentId: $appointmentId,
            actorId: 1,
            actorRoles: ['SPECIALIST'],
            anamnesis: 'Paciente refiere dolor en zona cervical desde hace 3 días. Antecedentes de migraña.',
            diagnostico: 'Contractura cervical',
            tratamientoPlan: 'Masaje descontracturante + ejercicios de estiramiento',
            observacionesEvolucion: 'Primera sesión. Paciente tolera bien el tratamiento.',
            fotosAntesDespues: []
        );

        $result = $this->captureUseCase->execute($dto, 1, ['SPECIALIST']);

        $this->assertNotNull($result);
        $this->assertTrue($result->isNew);
        $this->assertNotNull($result->clinicalHistory);
        $this->assertEquals($appointmentId, $result->clinicalHistory->getAppointmentId());
        $this->assertEquals('Contractura cervical', $result->clinicalHistory->getDiagnostico());
    }

    public function test_capture_clinical_history_updates_existing_record(): void
    {
        // Buscar una cita
        $stmt = $this->pdo->query("SELECT appointment_id FROM appointment LIMIT 1");
        $appointment = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$appointment) {
            $this->markTestSkipped('No hay citas disponibles para test');
        }

        $appointmentId = (int) $appointment['appointment_id'];
        $this->pdo->prepare('UPDATE appointment SET status_id = 4 WHERE appointment_id = ?')->execute([$appointmentId]);

        // Crear historial inicial
        $dto1 = new CaptureClinicalHistoryDTO(
            appointmentId: $appointmentId,
            actorId: 1,
            actorRoles: ['SPECIALIST'],
            anamnesis: 'Anamnesis inicial',
            diagnostico: 'Diagnóstico inicial',
            tratamientoPlan: 'Plan inicial',
            observacionesEvolucion: 'Observación inicial',
            fotosAntesDespues: []
        );
        $this->captureUseCase->execute($dto1, 1, ['SPECIALIST']);

        // Actualizar el historial
        $dto2 = new CaptureClinicalHistoryDTO(
            appointmentId: $appointmentId,
            actorId: 1,
            actorRoles: ['SPECIALIST'],
            anamnesis: 'Anamnesis actualizada',
            diagnostico: 'Diagnóstico actualizado',
            tratamientoPlan: 'Plan actualizado',
            observacionesEvolucion: 'Observación actualizada',
            fotosAntesDespues: []
        );

        $result = $this->captureUseCase->execute($dto2, 1, ['SPECIALIST']);

        $this->assertNotNull($result);
        $this->assertFalse($result->isNew);
        $this->assertEquals('Diagnóstico actualizado', $result->clinicalHistory->getDiagnostico());
    }

    public function test_get_clinical_history_returns_existing_record(): void
    {
        // Buscar una cita con historial clínico existente
        $stmt = $this->pdo->query("
            SELECT a.appointment_id FROM appointment a
            INNER JOIN clinical_history ch ON ch.appointment_id = a.appointment_id
            LIMIT 1
        ");
        $appointment = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$appointment) {
            $this->markTestSkipped('No hay citas con historial clínico para test');
        }

        $appointmentId = (int) $appointment['appointment_id'];

        $result = $this->getUseCase->execute(
            appointmentId: $appointmentId,
            actorId: 1,
            actorRoles: ['SPECIALIST']
        );

        $this->assertNotNull($result);
        $this->assertEquals($appointmentId, $result->getAppointmentId());
    }

    public function test_capture_clinical_history_fails_for_non_in_progress_appointment(): void
    {
        // Buscar una cita NO IN_PROGRESS (estatus inicial es 2)
        $stmt = $this->pdo->query("SELECT appointment_id FROM appointment WHERE status_id != 4 LIMIT 1");
        $appointment = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$appointment) {
            $this->markTestSkipped('No hay citas en estado distinto a IN_PROGRESS para test');
        }

        $appointmentId = (int) $appointment['appointment_id'];

        $dto = new CaptureClinicalHistoryDTO(
            appointmentId: $appointmentId,
            actorId: 1,
            actorRoles: ['SPECIALIST'],
            anamnesis: 'Test',
            diagnostico: 'Test',
            tratamientoPlan: 'Test',
            observacionesEvolucion: 'Test',
            fotosAntesDespues: []
        );

        $this->expectException(\App\Domain\Shared\Exceptions\DomainException::class);
        $this->expectExceptionMessage('La cita debe estar en estado IN_PROGRESS');

        $this->captureUseCase->execute($dto, 1, ['SPECIALIST']);
    }

    public function test_capture_clinical_history_denies_receptionist(): void
    {
        $stmt = $this->pdo->query("SELECT appointment_id FROM appointment LIMIT 1");
        $appointment = $stmt->fetch(\PDO::FETCH_ASSOC);
        $appointmentId = (int) $appointment['appointment_id'];
        $this->pdo->prepare('UPDATE appointment SET status_id = 4 WHERE appointment_id = ?')->execute([$appointmentId]);

        $dto = new CaptureClinicalHistoryDTO(
            appointmentId: $appointmentId,
            actorId: 1,
            actorRoles: ['RECEPTIONIST'],
            anamnesis: 'Test',
            diagnostico: 'Test',
            tratamientoPlan: 'Test',
            observacionesEvolucion: 'Test',
            fotosAntesDespues: []
        );

        $this->expectException(\App\Domain\Shared\Exceptions\AuthorizationException::class);

        $this->captureUseCase->execute($dto, 1, ['RECEPTIONIST']);
    }
}