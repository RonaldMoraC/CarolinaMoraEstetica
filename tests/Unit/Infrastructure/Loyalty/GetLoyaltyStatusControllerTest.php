<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Loyalty;

use App\Application\Loyalty\GetLoyaltyStatus\GetClientLoyaltyStatusUseCase;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Loyalty\Http\GetLoyaltyStatusController;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class GetLoyaltyStatusControllerTest extends TestCase
{
    /** @var GetClientLoyaltyStatusUseCase&MockObject */
    private GetClientLoyaltyStatusUseCase $useCaseMock;
    private GetLoyaltyStatusController $controller;

    protected function setUp(): void
    {
        $this->useCaseMock = $this->createMock(GetClientLoyaltyStatusUseCase::class);
        $this->controller = new GetLoyaltyStatusController($this->useCaseMock);
        $_GET = [];
    }

    protected function tearDown(): void
    {
        $_GET = [];
    }

    public function testReturnsUnauthorizedWhenAuthUserMissing(): void
    {
        ob_start();
        $this->controller->handle([]);
        $output = ob_get_clean();

        $this->assertStringContainsString('unauthorized', $output);
        $this->assertStringContainsString('No autorizado', $output);
    }

    public function testReturnsLoyaltyStatusSuccessfully(): void
    {
        $expectedResult = [
            'client_id' => 7,
            'client_name' => 'Valentina Mora',
            'completed_visits' => 4,
            'total_spent' => '380000.00',
            'points' => 380,
            'current_tier' => [
                'id' => 'PLATA',
                'name' => 'Nivel Plata',
                'discount_percentage' => 5
            ]
        ];

        $this->useCaseMock->expects($this->once())
            ->method('execute')
            ->willReturn($expectedResult);

        $_GET['limit'] = '5';

        ob_start();
        $this->controller->handle([
            'auth_user' => ['user_id' => 7]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Valentina Mora', $output);
        $this->assertStringContainsString('PLATA', $output);
        $this->assertStringContainsString('380', $output);
    }

    public function testHandlesDomainExceptionGracefully(): void
    {
        $this->useCaseMock->expects($this->once())
            ->method('execute')
            ->willThrowException(new DomainException('Parámetro no válido'));

        ob_start();
        $this->controller->handle([
            'auth_user' => ['user_id' => 7]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('validation', $output);
        $this->assertStringContainsString('Parámetros no válidos', $output);
    }

    public function testHandlesGenericExceptionGracefully(): void
    {
        $this->useCaseMock->expects($this->once())
            ->method('execute')
            ->willThrowException(new \RuntimeException('DB failure'));

        ob_start();
        $this->controller->handle([
            'auth_user' => ['user_id' => 7]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('internal-server-error', $output);
        $this->assertStringContainsString('Error interno del servidor', $output);
    }
}
