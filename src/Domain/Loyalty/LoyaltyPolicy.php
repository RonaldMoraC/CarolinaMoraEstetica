<?php

declare(strict_types=1);

namespace App\Domain\Loyalty;

/**
 * LoyaltyPolicy
 *
 * Servicio de Dominio que encapsula las reglas de negocio para determinar
 * el escalafón (LoyaltyTier), el cálculo de puntos y el avance porcentual
 * hacia el siguiente rango de fidelidad.
 *
 * Skill 1: Tipado estricto, lógica pura de Dominio sin efectos secundarios.
 */
class LoyaltyPolicy
{
    public const COP_PER_POINT = 1000.0;

    /**
     * Determina el nivel de fidelidad actual según las visitas completadas.
     *
     * @param int $completedVisits Número de citas con estado COMPLETED
     * @return LoyaltyTier Nivel correspondiente
     */
    public function resolveTier(int $completedVisits): LoyaltyTier
    {
        if ($completedVisits >= 10) {
            return LoyaltyTier::diamante();
        }

        if ($completedVisits >= 6) {
            return LoyaltyTier::oro();
        }

        if ($completedVisits >= 3) {
            return LoyaltyTier::plata();
        }

        return LoyaltyTier::bronce();
    }

    /**
     * Determina el siguiente nivel al que puede aspirar el cliente.
     * Si ya es Diamante, retorna null (rango máximo alcanzado).
     */
    public function resolveNextTier(LoyaltyTier $currentTier): ?LoyaltyTier
    {
        return match ($currentTier->id) {
            LoyaltyTier::TIER_BRONCE => LoyaltyTier::plata(),
            LoyaltyTier::TIER_PLATA => LoyaltyTier::oro(),
            LoyaltyTier::TIER_ORO => LoyaltyTier::diamante(),
            LoyaltyTier::TIER_DIAMANTE => null,
            default => null,
        };
    }

    /**
     * Calcula las visitas restantes y el porcentaje de progreso hacia el siguiente nivel.
     *
     * @param int $completedVisits Visitas actuales
     * @param LoyaltyTier $currentTier Nivel actual
     * @param LoyaltyTier|null $nextTier Siguiente nivel (si existe)
     * @return array{visits_remaining: int, visits_required: int, progress_percentage: float}
     */
    public function calculateProgress(int $completedVisits, LoyaltyTier $currentTier, ?LoyaltyTier $nextTier): array
    {
        if ($nextTier === null) {
            return [
                'visits_remaining' => 0,
                'visits_required' => $currentTier->minVisits,
                'progress_percentage' => 100.0
            ];
        }

        $visitsRequired = $nextTier->minVisits;
        $visitsRemaining = max(0, $visitsRequired - $completedVisits);

        // Progreso dentro del tramo actual
        $floorVisits = $currentTier->minVisits;
        $span = max(1, $visitsRequired - $floorVisits);
        $progress = ($completedVisits - $floorVisits) / $span;
        $progressPct = max(0.0, min(100.0, round($progress * 100, 1)));

        return [
            'visits_remaining' => $visitsRemaining,
            'visits_required' => $visitsRequired,
            'progress_percentage' => $progressPct
        ];
    }

    /**
     * Calcula los puntos de bienestar acumulados en base al monto total invertido.
     * Regla: 1 punto por cada $1,000 COP en tratamientos completados.
     */
    public function calculatePoints(float $totalSpent): int
    {
        if ($totalSpent <= 0.0) {
            return 0;
        }

        return (int) floor($totalSpent / self::COP_PER_POINT);
    }

    /**
     * Aplica el porcentaje de descuento de un nivel a un precio base.
     */
    public function applyTierDiscount(float $basePrice, LoyaltyTier $tier): float
    {
        if ($basePrice <= 0.0 || $tier->discountPercentage <= 0) {
            return $basePrice;
        }

        $discount = $basePrice * ($tier->discountPercentage / 100);
        return max(0.0, round($basePrice - $discount, 2));
    }
}
