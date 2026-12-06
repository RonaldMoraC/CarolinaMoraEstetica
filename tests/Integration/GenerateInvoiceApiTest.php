<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Billing\GenerateInvoiceFromAppointmentUseCase;
use App\Application\Billing\GenerateInvoiceDTO;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Test de integración para la API de Facturación (GenerateInvoiceApiTest).
 * Prueba la generación de facturas desde citas completadas y la idempotencia financiera.
 */
#[Group('integration')]
final class GenerateInvoiceApiTest extends TestCase
{
    private ?GenerateInvoiceFromAppointmentUseCase $useCase = null;
    private ?\PDO $pdo = null;

    protected function setUp(): void
    {
        parent::setUp();

        try {
            $router = require __DIR__ . '/../../bootstrap.php';
            $reflection = new \ReflectionClass($router);
            $containerProp = $reflection->getProperty('container');
            $container = $containerProp->getValue($router);

            $this->useCase = $container(GenerateInvoiceFromAppointmentUseCase::class);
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

    public function test_generate_invoice_from_appointment_successfully(): void
    {
        // Buscar una cita
        $stmt = $this->pdo->query("SELECT appointment_id FROM appointment LIMIT 1");
        $appointment = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$appointment) {
            $this->markTestSkipped('No hay citas disponibles para test');
        }

        $appointmentId = (int) $appointment['appointment_id'];

        // Asegurar estado COMPLETED (status_id = 5) para poder facturar
        $this->pdo->prepare('UPDATE appointment SET status_id = 5 WHERE appointment_id = ?')->execute([$appointmentId]);

        // Eliminar factura previa si existe
        $this->pdo->prepare('DELETE FROM invoice WHERE appointment_id = ?')->execute([$appointmentId]);

        $dto = new GenerateInvoiceDTO(
            appointmentId: $appointmentId,
            actorId: 1,
            actorRoles: ['RECEPTIONIST'],
            paymentMethod: 'CASH',
            gatewayRef: null,
            notes: 'Factura generada desde test de integración'
        );

        $result = $this->useCase->execute($dto);

        $this->assertNotNull($result);
        $this->assertNotNull($result->invoice);
        $this->assertEquals($appointmentId, $result->invoice->getAppointmentId());
        $this->assertFalse($result->alreadyExists);
    }

    public function test_generate_invoice_is_idempotent(): void
    {
        // Buscar una cita con factura o poner una en COMPLETED
        $stmt = $this->pdo->query("SELECT appointment_id FROM appointment LIMIT 1");
        $appointment = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$appointment) {
            $this->markTestSkipped('No hay citas disponibles para test');
        }

        $appointmentId = (int) $appointment['appointment_id'];
        $this->pdo->prepare('UPDATE appointment SET status_id = 5 WHERE appointment_id = ?')->execute([$appointmentId]);

        $dto = new GenerateInvoiceDTO(
            appointmentId: $appointmentId,
            actorId: 1,
            actorRoles: ['RECEPTIONIST'],
            paymentMethod: 'CASH',
            gatewayRef: null,
            notes: 'Factura idempotente'
        );

        // Primera ejecución
        $result1 = $this->useCase->execute($dto);
        $this->assertFalse($result1->alreadyExists);

        // Segunda ejecución (idempotente)
        $result2 = $this->useCase->execute($dto);
        $this->assertTrue($result2->alreadyExists);
        $this->assertEquals($result1->invoice->getInvoiceId(), $result2->invoice->getInvoiceId());
    }
}
