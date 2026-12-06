<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Booking\Operation\AddServiceProductDuringAppointmentUseCase;
use App\Application\Booking\Operation\AddServiceProductDTO;
use App\Domain\Shared\ValueObjects\Money;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Test de integración para modificaciones durante la cita (In-Progress Modifications).
 * Prueba la adición de servicios extra y productos con control de stock y transacciones.
 */
#[Group('integration')]
final class InProgressModificationsApiTest extends TestCase
{
    private ?AddServiceProductDuringAppointmentUseCase $useCase = null;
    private ?\PDO $pdo = null;

    protected function setUp(): void
    {
        parent::setUp();

        try {
            $router = require __DIR__ . '/../../bootstrap.php';
            $reflection = new \ReflectionClass($router);
            $containerProp = $reflection->getProperty('container');
            $container = $containerProp->getValue($router);

            $this->useCase = $container(AddServiceProductDuringAppointmentUseCase::class);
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

    public function test_add_service_extra_during_appointment(): void
    {
        $stmt = $this->pdo->query("SELECT appointment_id FROM appointment LIMIT 1");
        $appointment = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$appointment) {
            $this->markTestSkipped('No hay citas disponibles para test');
        }

        $appointmentId = (int) $appointment['appointment_id'];
        $this->pdo->prepare('UPDATE appointment SET status_id = 4 WHERE appointment_id = ?')->execute([$appointmentId]);

        // Buscar un servicio activo
        $stmtService = $this->pdo->query("SELECT service_id FROM service WHERE is_active = 1 LIMIT 1");
        $service = $stmtService->fetch(\PDO::FETCH_ASSOC);

        if (!$service) {
            $this->markTestSkipped('No hay servicios activos disponibles para test');
        }

        $serviceId = (int) $service['service_id'];

        $dto = new AddServiceProductDTO(
            appointmentId: $appointmentId,
            itemType: 'SERVICE',
            referenceId: $serviceId,
            quantity: 1.0,
            agreedPrice: Money::fromDecimal(150.00),
            notes: 'Servicio extra de prueba integrado',
            actorId: 1,
            actorRoles: ['SPECIALIST']
        );

        $result = $this->useCase->execute($dto, 1, ['SPECIALIST'], 1);

        $this->assertNotNull($result);
        $this->assertEquals('SERVICE', $result->itemType);
        $this->assertNotNull($result->entity);
    }

    public function test_add_product_during_appointment(): void
    {
        $stmt = $this->pdo->query("SELECT appointment_id FROM appointment LIMIT 1");
        $appointment = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$appointment) {
            $this->markTestSkipped('No hay citas disponibles para test');
        }

        $appointmentId = (int) $appointment['appointment_id'];
        $this->pdo->prepare('UPDATE appointment SET status_id = 4 WHERE appointment_id = ?')->execute([$appointmentId]);

        // Buscar un producto con stock
        $stmtProduct = $this->pdo->query("SELECT inventory_item_id, stock FROM inventory_catalog WHERE stock > 0 LIMIT 1");
        $product = $stmtProduct->fetch(\PDO::FETCH_ASSOC);

        if (!$product) {
            $this->markTestSkipped('No hay productos con stock disponibles para test');
        }

        $productId = (int) $product['inventory_item_id'];

        $dto = new AddServiceProductDTO(
            appointmentId: $appointmentId,
            itemType: 'PRODUCT',
            referenceId: $productId,
            quantity: 1.0,
            agreedPrice: Money::fromDecimal(45.00),
            notes: 'Producto suministrado de prueba',
            actorId: 1,
            actorRoles: ['SPECIALIST']
        );

        $result = $this->useCase->execute($dto, 1, ['SPECIALIST'], 1);

        $this->assertNotNull($result);
        $this->assertEquals('PRODUCT', $result->itemType);
        $this->assertNotNull($result->entity);
    }
}
