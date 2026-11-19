<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Billing;

use App\Application\Billing\GetPaymentHistory\GetClientPaymentHistoryDTO;
use App\Application\Billing\GetPaymentHistory\GetClientPaymentHistoryUseCase;
use App\Domain\Billing\Repositories\InvoiceRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * GetClientPaymentHistoryUseCaseTest
 *
 * Verifica la lógica del Use Case de historial de pagos del cliente.
 * Se testea de forma aislada usando mocks del repositorio (sin DB real).
 */
class GetClientPaymentHistoryUseCaseTest extends TestCase
{
    /** @var InvoiceRepositoryInterface&MockObject */
    private InvoiceRepositoryInterface $repoMock;

    private GetClientPaymentHistoryUseCase $useCase;

    protected function setUp(): void
    {
        $this->repoMock = $this->createMock(InvoiceRepositoryInterface::class);
        $this->useCase  = new GetClientPaymentHistoryUseCase($this->repoMock);
    }

    // ─── Escenario 1: Cliente con pagos ──────────────────────────────────────

    public function testExecuteReturnsPaymentsForAuthenticatedClient(): void
    {
        $fakeRows = [
            [
                'payment_id'          => 10,
                'appointment_id'      => 55,
                'amount'              => '85000.00',
                'payment_method'      => 'CASH',
                'payment_status'      => 'SUCCESS',
                'transaction_reference' => null,
                'payment_date'        => '2026-11-15 11:30:00',
                'scheduled_timestamp' => '2026-11-15 10:00:00',
                'final_price'         => '85000.00',
                'service_name'        => 'Corte de cabello',
                'professional_name'   => 'Valentina Ríos',
            ],
        ];

        $this->repoMock->expects($this->once())
            ->method('countPaymentsByClientUserId')
            ->with(7)
            ->willReturn(1);

        $this->repoMock->expects($this->once())
            ->method('findPaymentsByClientUserId')
            ->with(7, 10, 0)
            ->willReturn($fakeRows);

        $dto    = new GetClientPaymentHistoryDTO(7, 1, 10);
        $result = $this->useCase->execute($dto);

        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('meta', $result);
        $this->assertCount(1, $result['data']);

        $payment = $result['data'][0];
        $this->assertSame(10, $payment['payment_id']);
        $this->assertSame('Corte de cabello', $payment['service_name']);
        $this->assertSame('85000.00', $payment['amount']);
        $this->assertSame('SUCCESS', $payment['payment_status']);
    }

    // ─── Escenario 2: Cliente sin pagos ──────────────────────────────────────

    public function testExecuteReturnsEmptyDataWhenClientHasNoPayments(): void
    {
        $this->repoMock->expects($this->once())
            ->method('countPaymentsByClientUserId')
            ->with(99)
            ->willReturn(0);

        $this->repoMock->expects($this->once())
            ->method('findPaymentsByClientUserId')
            ->with(99, 10, 0)
            ->willReturn([]);

        $dto    = new GetClientPaymentHistoryDTO(99, 1, 10);
        $result = $this->useCase->execute($dto);

        $this->assertSame([], $result['data']);
        $this->assertSame(0, $result['meta']['total']);
        $this->assertSame(0, $result['meta']['total_pages']);
    }

    // ─── Escenario 3: Paginación correcta (page=2, perPage=5) ────────────────

    public function testExecuteCalculatesOffsetCorrectlyForSecondPage(): void
    {
        $this->repoMock->expects($this->once())
            ->method('countPaymentsByClientUserId')
            ->with(3)
            ->willReturn(12);

        // page=2, perPage=5 → offset=5
        $this->repoMock->expects($this->once())
            ->method('findPaymentsByClientUserId')
            ->with(3, 5, 5)
            ->willReturn([]);

        $dto    = new GetClientPaymentHistoryDTO(3, 2, 5);
        $result = $this->useCase->execute($dto);

        $this->assertSame(2, $result['meta']['page']);
        $this->assertSame(5, $result['meta']['per_page']);
        $this->assertSame(12, $result['meta']['total']);
        // 12 registros / 5 per_page = 3 páginas (ceil)
        $this->assertSame(3, $result['meta']['total_pages']);
    }

    // ─── Escenario 4: DTO con userId inválido lanza DomainException ───────────

    public function testDtoThrowsDomainExceptionForInvalidUserId(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/entero positivo/i');

        new GetClientPaymentHistoryDTO(0, 1, 10);
    }

    // ─── Escenario 5: DTO con userId negativo también lanza excepción ─────────

    public function testDtoThrowsDomainExceptionForNegativeUserId(): void
    {
        $this->expectException(DomainException::class);

        new GetClientPaymentHistoryDTO(-5, 1, 10);
    }

    // ─── Escenario 6: DTO con perPage fuera de límite ─────────────────────────

    public function testDtoThrowsDomainExceptionForPerPageOutOfRange(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/per_page/i');

        new GetClientPaymentHistoryDTO(1, 1, 999);
    }

    // ─── Escenario 7: Normalización de fechas por timezone ───────────────────

    public function testExecuteNormalizesPaymentDateToString(): void
    {
        $fakeRows = [
            [
                'payment_id'           => 1,
                'appointment_id'       => 2,
                'amount'               => '50000.00',
                'payment_method'       => 'CARD',
                'payment_status'       => 'SUCCESS',
                'transaction_reference' => 'TRX-001',
                'payment_date'         => '2026-10-01 09:00:00',
                'scheduled_timestamp'  => '2026-10-01 08:00:00',
                'final_price'          => '50000.00',
                'service_name'         => 'Manicure',
                'professional_name'    => 'Carolina Mora',
            ],
        ];

        $this->repoMock->method('countPaymentsByClientUserId')->willReturn(1);
        $this->repoMock->method('findPaymentsByClientUserId')->willReturn($fakeRows);

        $dto    = new GetClientPaymentHistoryDTO(1, 1, 10);
        $result = $this->useCase->execute($dto);

        $payment = $result['data'][0];
        // Verificar que las fechas sean strings en formato Y-m-d H:i:s
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',
            $payment['payment_date']
        );
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',
            $payment['scheduled_timestamp']
        );
    }
}
