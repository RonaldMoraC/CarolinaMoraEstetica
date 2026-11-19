<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Loyalty;

use App\Application\Loyalty\GetLoyaltyStatus\GetClientLoyaltyStatusUseCase;
use App\Application\Loyalty\GetLoyaltyStatus\GetLoyaltyStatusDTO;
use App\Domain\Loyalty\LoyaltyPolicy;
use App\Domain\Loyalty\Repositories\LoyaltyRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class GetClientLoyaltyStatusUseCaseTest extends TestCase
{
    /** @var LoyaltyRepositoryInterface&MockObject */
    private LoyaltyRepositoryInterface $repositoryMock;
    private LoyaltyPolicy $policy;
    private GetClientLoyaltyStatusUseCase $useCase;

    protected function setUp(): void
    {
        $this->repositoryMock = $this->createMock(LoyaltyRepositoryInterface::class);
        $this->repositoryMock->method('getAllActiveTiers')->willReturn(\App\Domain\Loyalty\LoyaltyTier::defaultTiers());
        $this->policy = new LoyaltyPolicy();
        $this->useCase = new GetClientLoyaltyStatusUseCase($this->repositoryMock, $this->policy);
    }

    public function testReturnsCompleteLoyaltySummaryForFrequentClient(): void
    {
        $this->repositoryMock->expects($this->once())
            ->method('getClientLoyaltyMetrics')
            ->with(7)
            ->willReturn([
                'completed_visits' => 4,
                'total_spent' => 380000.0,
                'client_name' => 'Valentina Mora'
            ]);

        $this->repositoryMock->expects($this->once())
            ->method('getCompletedVisitsHistory')
            ->with(7, 5)
            ->willReturn([
                [
                    'appointment_id' => 101,
                    'service_name' => 'Limpieza Facial',
                    'scheduled_timestamp' => '2026-11-01 10:00:00',
                    'final_price' => 85000.0,
                    'points_earned' => 85
                ]
            ]);

        $dto = new GetLoyaltyStatusDTO(7, 5);
        $result = $this->useCase->execute($dto);

        $this->assertSame(7, $result['client_id']);
        $this->assertSame('Valentina Mora', $result['client_name']);
        $this->assertSame(4, $result['completed_visits']);
        $this->assertSame('380000.00', $result['total_spent']);
        $this->assertSame(380, $result['points']);
        $this->assertSame('PLATA', $result['current_tier']['id']);
        $this->assertSame(5, $result['current_tier']['discount_percentage']);
        $this->assertNotNull($result['next_tier']);
        $this->assertSame('ORO', $result['next_tier']['id']);
        $this->assertSame(2, $result['visits_remaining']);
        $this->assertCount(1, $result['history']);
        $this->assertSame('Limpieza Facial', $result['history'][0]['service_name']);
    }

    public function testReturnsCleanBronceStatusForNewClient(): void
    {
        $this->repositoryMock->expects($this->once())
            ->method('getClientLoyaltyMetrics')
            ->with(15)
            ->willReturn([
                'completed_visits' => 0,
                'total_spent' => 0.0,
                'client_name' => 'Cliente Nuevo'
            ]);

        $this->repositoryMock->expects($this->once())
            ->method('getCompletedVisitsHistory')
            ->with(15, 5)
            ->willReturn([]);

        $dto = new GetLoyaltyStatusDTO(15, 5);
        $result = $this->useCase->execute($dto);

        $this->assertSame(0, $result['completed_visits']);
        $this->assertSame(0, $result['points']);
        $this->assertSame('BRONCE', $result['current_tier']['id']);
        $this->assertSame(0, $result['current_tier']['discount_percentage']);
        $this->assertSame('PLATA', $result['next_tier']['id']);
        $this->assertSame(3, $result['visits_remaining']);
        $this->assertSame([], $result['history']);
    }

    public function testResolvesCustomDynamicTiersConfiguredInDatabase(): void
    {
        $customTiers = [
            new \App\Domain\Loyalty\LoyaltyTier(
                tierId: 10,
                id: 'BRONCE',
                code: 'BRONCE',
                name: 'Bronce Especial',
                icon: '🥉',
                discountPercentage: 0,
                minVisits: 0,
                badgeClass: '',
                gradient: '',
                benefits: ['Acceso estándar'],
                isActive: true
            ),
            new \App\Domain\Loyalty\LoyaltyTier(
                tierId: 20,
                id: 'VIP_PLUS',
                code: 'VIP_PLUS',
                name: 'Nivel VIP Plus',
                icon: '🌟',
                discountPercentage: 20,
                minVisits: 5,
                badgeClass: '',
                gradient: '',
                benefits: ['20% de descuento'],
                isActive: true
            ),
        ];

        $repo = $this->createMock(LoyaltyRepositoryInterface::class);
        $repo->method('getAllActiveTiers')->willReturn($customTiers);
        $repo->method('getClientLoyaltyMetrics')->willReturn([
            'completed_visits' => 6,
            'total_spent' => 500000.0,
            'client_name' => 'Cliente VIP'
        ]);
        $repo->method('getCompletedVisitsHistory')->willReturn([]);

        $useCase = new GetClientLoyaltyStatusUseCase($repo, new LoyaltyPolicy());
        $res = $useCase->execute(new GetLoyaltyStatusDTO(1));

        $this->assertSame('VIP_PLUS', $res['current_tier']['id']);
        $this->assertSame(20, $res['current_tier']['discount_percentage']);
        $this->assertNull($res['next_tier']);
    }

    public function testDtoThrowsExceptionForInvalidClientId(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/ID de cliente/i');

        new GetLoyaltyStatusDTO(0);
    }

    public function testDtoThrowsExceptionForInvalidHistoryLimit(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/límite de historial/i');

        new GetLoyaltyStatusDTO(1, 99);
    }
}
