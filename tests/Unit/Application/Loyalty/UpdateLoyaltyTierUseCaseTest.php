<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Loyalty;

use App\Application\Loyalty\ManageTiers\UpdateLoyaltyTierDTO;
use App\Application\Loyalty\ManageTiers\UpdateLoyaltyTierUseCase;
use App\Application\Shared\Audit\AuditService;
use App\Domain\Loyalty\LoyaltyTier;
use App\Domain\Loyalty\Repositories\LoyaltyRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class UpdateLoyaltyTierUseCaseTest extends TestCase
{
    /** @var LoyaltyRepositoryInterface&MockObject */
    private LoyaltyRepositoryInterface $repoMock;
    /** @var AuditService&MockObject */
    private AuditService $auditMock;
    private UpdateLoyaltyTierUseCase $useCase;

    protected function setUp(): void
    {
        $this->repoMock = $this->createMock(LoyaltyRepositoryInterface::class);
        $this->auditMock = $this->createMock(AuditService::class);
        $this->useCase = new UpdateLoyaltyTierUseCase($this->repoMock, $this->auditMock);
    }

    public function testUpdatesLoyaltyTierSuccessfullyAndAuditsAction(): void
    {
        $existingTier = LoyaltyTier::oro();
        $this->repoMock->expects($this->exactly(2))
            ->method('findTierById')
            ->with(3)
            ->willReturnOnConsecutiveCalls(
                $existingTier,
                new LoyaltyTier(
                    tierId: 3,
                    id: 'ORO',
                    code: 'ORO',
                    name: 'Nivel Oro VIP Modificado',
                    icon: '👑',
                    discountPercentage: 12,
                    minVisits: 7,
                    badgeClass: 'badge-oro',
                    gradient: 'gradient-oro',
                    benefits: ['12% de descuento', 'Prioridad de agenda'],
                    isActive: true
                )
            );

        $this->repoMock->expects($this->once())
            ->method('updateTier')
            ->with(3, $this->callback(function (array $data) {
                return $data['name'] === 'Nivel Oro VIP Modificado'
                    && $data['min_visits'] === 7
                    && $data['discount_percentage'] === 12
                    && $data['icon'] === '👑';
            }))
            ->willReturn(true);

        $this->auditMock->expects($this->once())
            ->method('record')
            ->with(
                99,
                'UPDATE_LOYALTY_TIER',
                'loyalty_tier',
                3,
                $this->isType('array'),
                $this->isType('array')
            );

        $dto = UpdateLoyaltyTierDTO::fromArray(3, [
            'name' => 'Nivel Oro VIP Modificado',
            'icon' => '👑',
            'min_visits' => 7,
            'discount_percentage' => 12,
            'benefits' => ['12% de descuento', 'Prioridad de agenda'],
            'is_active' => 1
        ]);

        $result = $this->useCase->execute($dto, 99);

        $this->assertSame('Nivel Oro VIP Modificado', $result['name']);
        $this->assertSame(12, $result['discount_percentage']);
        $this->assertSame(7, $result['min_visits']);
        $this->assertSame('👑', $result['icon']);
    }

    public function testThrowsExceptionWhenTierNotFound(): void
    {
        $this->repoMock->expects($this->once())
            ->method('findTierById')
            ->with(999)
            ->willReturn(null);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/no fue encontrado/i');

        $dto = UpdateLoyaltyTierDTO::fromArray(999, [
            'name' => 'Inexistente',
            'min_visits' => 5,
            'discount_percentage' => 10,
        ]);

        $this->useCase->execute($dto, 1);
    }

    public function testValidationFailsForInvalidMinVisits(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/visitas mínimas no pueden ser negativas/i');

        new UpdateLoyaltyTierDTO(
            tierId: 1,
            name: 'Bronce',
            icon: '🥉',
            minVisits: -1,
            discountPercentage: 5,
            badgeClass: '',
            gradient: '',
            benefits: [],
            isActive: true
        );
    }

    public function testValidationFailsForInvalidDiscountPercentage(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/porcentaje de descuento/i');

        new UpdateLoyaltyTierDTO(
            tierId: 1,
            name: 'Bronce',
            icon: '🥉',
            minVisits: 0,
            discountPercentage: 150,
            badgeClass: '',
            gradient: '',
            benefits: [],
            isActive: true
        );
    }
}
