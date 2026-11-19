<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Loyalty;

use App\Domain\Loyalty\LoyaltyPolicy;
use App\Domain\Loyalty\LoyaltyTier;
use PHPUnit\Framework\TestCase;

final class LoyaltyPolicyTest extends TestCase
{
    private LoyaltyPolicy $policy;

    protected function setUp(): void
    {
        $this->policy = new LoyaltyPolicy();
    }

    public function testResolvesBronceTierForZeroOrLowVisits(): void
    {
        $tier0 = $this->policy->resolveTier(0);
        $tier2 = $this->policy->resolveTier(2);

        $this->assertSame(LoyaltyTier::TIER_BRONCE, $tier0->id);
        $this->assertSame(0, $tier0->discountPercentage);
        $this->assertSame(LoyaltyTier::TIER_BRONCE, $tier2->id);
    }

    public function testResolvesPlataTierForThreeToFiveVisits(): void
    {
        $tier3 = $this->policy->resolveTier(3);
        $tier5 = $this->policy->resolveTier(5);

        $this->assertSame(LoyaltyTier::TIER_PLATA, $tier3->id);
        $this->assertSame(5, $tier3->discountPercentage);
        $this->assertSame(LoyaltyTier::TIER_PLATA, $tier5->id);
    }

    public function testResolvesOroTierForSixToNineVisits(): void
    {
        $tier6 = $this->policy->resolveTier(6);
        $tier9 = $this->policy->resolveTier(9);

        $this->assertSame(LoyaltyTier::TIER_ORO, $tier6->id);
        $this->assertSame(10, $tier6->discountPercentage);
        $this->assertSame(LoyaltyTier::TIER_ORO, $tier9->id);
    }

    public function testResolvesDiamanteTierForTenOrMoreVisits(): void
    {
        $tier10 = $this->policy->resolveTier(10);
        $tier25 = $this->policy->resolveTier(25);

        $this->assertSame(LoyaltyTier::TIER_DIAMANTE, $tier10->id);
        $this->assertSame(15, $tier10->discountPercentage);
        $this->assertSame(LoyaltyTier::TIER_DIAMANTE, $tier25->id);
    }

    public function testResolvesNextTierCorrectly(): void
    {
        $nextBronce = $this->policy->resolveNextTier(LoyaltyTier::bronce());
        $nextPlata = $this->policy->resolveNextTier(LoyaltyTier::plata());
        $nextOro = $this->policy->resolveNextTier(LoyaltyTier::oro());
        $nextDiamante = $this->policy->resolveNextTier(LoyaltyTier::diamante());

        $this->assertNotNull($nextBronce);
        $this->assertSame(LoyaltyTier::TIER_PLATA, $nextBronce->id);

        $this->assertNotNull($nextPlata);
        $this->assertSame(LoyaltyTier::TIER_ORO, $nextPlata->id);

        $this->assertNotNull($nextOro);
        $this->assertSame(LoyaltyTier::TIER_DIAMANTE, $nextOro->id);

        $this->assertNull($nextDiamante);
    }

    public function testCalculatesProgressTowardNextTier(): void
    {
        $bronce = LoyaltyTier::bronce();
        $plata = LoyaltyTier::plata();

        // 1 visita teniendo Bronce (meta Plata = 3 visitas) -> 1 restante: 2, progreso 1/3 = 33.3%
        $progress1 = $this->policy->calculateProgress(1, $bronce, $plata);
        $this->assertSame(2, $progress1['visits_remaining']);
        $this->assertSame(3, $progress1['visits_required']);
        $this->assertSame(33.3, $progress1['progress_percentage']);

        // 4 visitas teniendo Plata (meta Oro = 6 visitas, base Plata = 3, tramo = 3) -> 1/3 = 33.3%
        $oro = LoyaltyTier::oro();
        $progress4 = $this->policy->calculateProgress(4, $plata, $oro);
        $this->assertSame(2, $progress4['visits_remaining']);
        $this->assertSame(6, $progress4['visits_required']);
        $this->assertSame(33.3, $progress4['progress_percentage']);
    }

    public function testCalculatesProgressForMaximumDiamanteTier(): void
    {
        $diamante = LoyaltyTier::diamante();
        $progress = $this->policy->calculateProgress(15, $diamante, null);

        $this->assertSame(0, $progress['visits_remaining']);
        $this->assertSame(10, $progress['visits_required']);
        $this->assertSame(100.0, $progress['progress_percentage']);
    }

    public function testCalculatesPointsAccurately(): void
    {
        $this->assertSame(0, $this->policy->calculatePoints(0.0));
        $this->assertSame(0, $this->policy->calculatePoints(500.0));
        $this->assertSame(85, $this->policy->calculatePoints(85000.0));
        $this->assertSame(240, $this->policy->calculatePoints(240900.0));
    }

    public function testAppliesTierDiscountsCorrectly(): void
    {
        $basePrice = 100000.0;

        $this->assertSame(100000.0, $this->policy->applyTierDiscount($basePrice, LoyaltyTier::bronce()));
        $this->assertSame(95000.0, $this->policy->applyTierDiscount($basePrice, LoyaltyTier::plata()));
        $this->assertSame(90000.0, $this->policy->applyTierDiscount($basePrice, LoyaltyTier::oro()));
        $this->assertSame(85000.0, $this->policy->applyTierDiscount($basePrice, LoyaltyTier::diamante()));
    }
}
