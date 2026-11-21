<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Catalog;

use App\Domain\Catalog\Repositories\BranchRepositoryInterface;
use App\Infrastructure\Catalog\Http\GetBranchesController;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use PHPUnit\Framework\TestCase;

/**
 * GetBranchesControllerTest
 *
 * Valida la capa HTTP del controlador de sucursales (CRÍTICO-06).
 *
 * Cumple:
 *  - Skill 1: strict_types=1, Clean Architecture.
 *  - Skill 4: Respuestas con ResponseHelper y códigos HTTP estandarizados.
 */
final class GetBranchesControllerTest extends TestCase
{
    protected function setUp(): void
    {
        ResponseHelper::$stopExecution = false;
    }

    public function testReturnsActiveBranchesSuccessfully(): void
    {
        $repository = $this->createMock(BranchRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('findAll')
            ->willReturn([
                ['branch_id' => 1, 'name' => 'Sede Principal', 'address' => 'Calle 100', 'is_active' => 1],
                ['branch_id' => 2, 'name' => 'Sede Inactiva', 'address' => 'Calle 200', 'is_active' => 0],
                ['branch_id' => 3, 'name' => 'Sede Poblado', 'address' => 'Cra 43A', 'is_active' => 1],
            ]);

        $controller = new GetBranchesController($repository);

        ob_start();
        $controller->handle();
        $output = ob_get_clean();

        $data = json_decode((string) $output, true);

        $this->assertTrue($data['success']);
        $this->assertCount(2, $data['data']);
        $this->assertSame(1, $data['data'][0]['branch_id']);
        $this->assertSame('Sede Principal', $data['data'][0]['name']);
        $this->assertSame(3, $data['data'][1]['branch_id']);
        $this->assertSame('Sede Poblado', $data['data'][1]['name']);
    }

    public function testReturnsFallbackCanonicalBranchWhenRepositoryIsEmpty(): void
    {
        $repository = $this->createMock(BranchRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('findAll')
            ->willReturn([]);

        $controller = new GetBranchesController($repository);

        ob_start();
        $controller->handle();
        $output = ob_get_clean();

        $data = json_decode((string) $output, true);

        $this->assertTrue($data['success']);
        $this->assertCount(1, $data['data']);
        $this->assertSame(1, $data['data'][0]['branch_id']);
        $this->assertSame('Carolina Mora Estética y SPA', $data['data'][0]['name']);
    }

    public function testReturns500OnError(): void
    {
        $repository = $this->createMock(BranchRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('findAll')
            ->willThrowException(new \RuntimeException('Fallo de conexión'));

        $controller = new GetBranchesController($repository);

        ob_start();
        $controller->handle();
        $output = ob_get_clean();

        $data = json_decode((string) $output, true);

        $this->assertFalse($data['success']);
        $this->assertStringContainsString('Error interno', $data['message']);
    }
}
