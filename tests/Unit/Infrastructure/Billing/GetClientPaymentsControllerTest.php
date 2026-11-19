<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Billing;

use App\Application\Billing\GetPaymentHistory\GetClientPaymentHistoryDTO;
use App\Application\Billing\GetPaymentHistory\GetClientPaymentHistoryUseCase;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Billing\Http\GetClientPaymentsController;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class GetClientPaymentsControllerTest extends TestCase
{
    /** @var GetClientPaymentHistoryUseCase&MockObject */
    private GetClientPaymentHistoryUseCase $useCaseMock;
    private GetClientPaymentsController $controller;

    protected function setUp(): void
    {
        $this->useCaseMock = $this->createMock(GetClientPaymentHistoryUseCase::class);
        $this->controller = new GetClientPaymentsController($this->useCaseMock);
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

    public function testReturnsUnauthorizedWhenUserIdEmpty(): void
    {
        ob_start();
        $this->controller->handle(['auth_user' => ['user_id' => 0]]);
        $output = ob_get_clean();

        $this->assertStringContainsString('unauthorized', $output);
    }

    public function testReturnsPaymentsSuccessfully(): void
    {
        $expectedResult = [
            'data' => [
                [
                    'payment_id' => 10,
                    'appointment_id' => 55,
                    'amount' => '85000.00',
                    'payment_method' => 'CASH',
                    'payment_status' => 'SUCCESS',
                    'transaction_reference' => null,
                    'payment_date' => '2026-11-15 11:30:00',
                    'scheduled_timestamp' => '2026-11-15 10:00:00',
                    'final_price' => '85000.00',
                    'service_name' => 'Corte de cabello',
                    'professional_name' => 'Valentina Ríos',
                ]
            ],
            'meta' => [
                'total' => 1,
                'page' => 1,
                'per_page' => 10,
                'total_pages' => 1
            ]
        ];

        $this->useCaseMock->expects($this->once())
            ->method('execute')
            ->willReturn($expectedResult);

        $_GET['page'] = '1';
        $_GET['per_page'] = '10';

        ob_start();
        $this->controller->handle([
            'auth_user' => ['user_id' => 7]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Corte de cabello', $output);
        $this->assertStringContainsString('85000.00', $output);
        $this->assertStringContainsString('Valentina Ríos', $output);
    }

    public function testHandlesDomainExceptionGracefully(): void
    {
        $this->useCaseMock->expects($this->once())
            ->method('execute')
            ->willThrowException(new DomainException('Parámetros de consulta no válidos'));

        ob_start();
        $this->controller->handle([
            'auth_user' => ['user_id' => 7]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('validation', $output);
        $this->assertStringContainsString('Parámetros inválidos', $output);
    }

    public function testHandlesGenericExceptionGracefully(): void
    {
        $this->useCaseMock->expects($this->once())
            ->method('execute')
            ->willThrowException(new \RuntimeException('DB connection failure'));

        ob_start();
        $this->controller->handle([
            'auth_user' => ['user_id' => 7]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('internal-server-error', $output);
        $this->assertStringContainsString('Error interno del servidor', $output);
    }
}
