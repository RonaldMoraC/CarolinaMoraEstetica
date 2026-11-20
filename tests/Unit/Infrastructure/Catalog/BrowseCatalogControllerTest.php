<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Catalog;

use App\Application\Catalog\BrowseCatalog\BrowseServiceCatalogUseCase;
use App\Domain\Catalog\Repositories\ServiceRepositoryInterface;
use App\Infrastructure\Catalog\Http\BrowseCatalogController;
use PHPUnit\Framework\TestCase;

/**
 * BrowseCatalogControllerTest
 *
 * Verifica el comportamiento HTTP del controlador de catálogo (F-09).
 *
 * Cumple:
 *  - Skill 1  — strict_types, inyección por constructor, tipado completo.
 *  - Skill 4  — Formato de error estandarizado RFC 7807 (application/problem+json).
 *  - Skill 10 — Principio Zero-Trust: validación perimetral estricta de IDs.
 */
final class BrowseCatalogControllerTest extends TestCase
{
    // -------------------------------------------------------------------------
    // Helper: construye el controlador con mocks listos
    // -------------------------------------------------------------------------

    /**
     * @param array<string, mixed>|null $serviceToReturn  El servicio que findById devuelve.
     */
    private function buildController(?array $serviceToReturn = null): BrowseCatalogController
    {
        $browseUseCase = $this->createMock(BrowseServiceCatalogUseCase::class);
        $browseUseCase->method('execute')->willReturn([
            'data' => [],
            'meta' => ['total_records' => 0, 'current_page' => 1, 'total_pages' => 1],
        ]);

        $serviceRepo = $this->createMock(ServiceRepositoryInterface::class);
        $serviceRepo->method('findById')->willReturn($serviceToReturn);

        return new BrowseCatalogController($browseUseCase, $serviceRepo);
    }

    // -------------------------------------------------------------------------
    // Tests: show() — GET /api/v1/catalog/services/{id}
    // -------------------------------------------------------------------------

    /**
     * @test
     * Rechaza con HTTP 400 si el ID del servicio es 0 o negativo (Skill 10: Zero-Trust).
     */
    public function testShowReturns400WhenServiceIdIsInvalid(): void
    {
        $controller = $this->buildController();

        ob_start();
        $controller->show(['id' => 0]);
        $output = ob_get_clean();

        $this->assertStringContainsString('400', $output);
        $this->assertStringContainsString('ID de servicio inválido', $output);
    }

    /**
     * @test
     * Rechaza con HTTP 400 si el ID es negativo.
     */
    public function testShowReturns400WhenServiceIdIsNegative(): void
    {
        $controller = $this->buildController();

        ob_start();
        $controller->show(['id' => -5]);
        $output = ob_get_clean();

        $this->assertStringContainsString('400', $output);
        $this->assertStringContainsString('invalid-id', $output);
    }

    /**
     * @test
     * Devuelve HTTP 404 cuando el repositorio retorna null (servicio inexistente).
     */
    public function testShowReturns404WhenServiceDoesNotExist(): void
    {
        $controller = $this->buildController(serviceToReturn: null);

        ob_start();
        $controller->show(['id' => 999]);
        $output = ob_get_clean();

        $this->assertStringContainsString('404', $output);
        $this->assertStringContainsString('Servicio no encontrado', $output);
    }

    /**
     * @test
     * Devuelve HTTP 200 con la estructura completa del servicio cuando existe (F-09 happy path).
     */
    public function testShowReturns200WithServiceDataWhenFound(): void
    {
        $serviceData = [
            'service_id'              => 7,
            'category_id'             => 2,
            'category_name'           => 'Facial',
            'name'                    => 'Limpieza Facial Profunda',
            'description'             => 'Tratamiento profundo de limpieza con vapor y extracción.',
            'duration_minutes'        => 60,
            'base_price'              => '85000.00',
            'cleanup_margin_minutes'  => 10,
            'is_active'               => 1,
            'created_at'              => '2026-01-15 10:00:00',
            'updated_at'              => '2026-11-01 08:30:00',
        ];

        $controller = $this->buildController(serviceToReturn: $serviceData);

        ob_start();
        $controller->show(['id' => 7]);
        $output = ob_get_clean();

        $this->assertStringContainsString('true', $output);
        $this->assertStringContainsString('Limpieza Facial Profunda', $output);
        $this->assertStringContainsString('Detalle del servicio obtenido exitosamente', $output);
        $this->assertStringContainsString('85000', $output);
    }

    /**
     * @test
     * findById NO es invocado cuando el ID es inválido (Skill 10: Zero-Trust).
     */
    public function testRepositoryIsNotCalledWhenIdIsInvalid(): void
    {
        $browseUseCase = $this->createMock(BrowseServiceCatalogUseCase::class);
        $serviceRepo   = $this->createMock(ServiceRepositoryInterface::class);
        $serviceRepo->expects($this->never())->method('findById');

        $controller = new BrowseCatalogController($browseUseCase, $serviceRepo);

        ob_start();
        $controller->show(['id' => 0]);
        ob_get_clean();
    }

    /**
     * @test
     * El listado (handle) devuelve HTTP 200 con estructura data+meta correcta.
     */
    public function testHandleReturns200WithPaginatedData(): void
    {
        $browseUseCase = $this->createMock(BrowseServiceCatalogUseCase::class);
        $browseUseCase->method('execute')->willReturn([
            'data' => [
                ['service_id' => 1, 'name' => 'Corte de Cabello', 'base_price' => '30000.00', 'duration_minutes' => 30],
                ['service_id' => 2, 'name' => 'Manicure', 'base_price' => '25000.00', 'duration_minutes' => 45],
            ],
            'meta' => ['total_records' => 2, 'current_page' => 1, 'total_pages' => 1],
        ]);

        $serviceRepo = $this->createMock(ServiceRepositoryInterface::class);
        $controller  = new BrowseCatalogController($browseUseCase, $serviceRepo);

        ob_start();
        $controller->handle([]);
        $output = ob_get_clean();

        $this->assertStringContainsString('true', $output);
        $this->assertStringContainsString('Corte de Cabello', $output);
        $this->assertStringContainsString('Manicure', $output);
        $this->assertStringContainsString('Catálogo de servicios obtenido exitosamente', $output);
    }

    public function testHandleExtractsProfessionalIdQueryParam(): void
    {
        $browseUseCase = $this->createMock(BrowseServiceCatalogUseCase::class);
        $browseUseCase->expects($this->once())
            ->method('execute')
            ->with(1, 15, '', null, null, 8)
            ->willReturn([
                'data' => [
                    ['service_id' => 2, 'name' => 'Manicure Spa', 'base_price' => '35000.00', 'duration_minutes' => 45],
                ],
                'meta' => ['total_records' => 1, 'current_page' => 1, 'total_pages' => 1],
            ]);

        $serviceRepo = $this->createMock(ServiceRepositoryInterface::class);
        $controller  = new BrowseCatalogController($browseUseCase, $serviceRepo);

        $_GET['professional_id'] = '8';

        ob_start();
        $controller->handle([]);
        $output = ob_get_clean();

        unset($_GET['professional_id']);

        $this->assertStringContainsString('Manicure Spa', $output);
        $this->assertStringContainsString('Catálogo de servicios obtenido exitosamente', $output);
    }
}
