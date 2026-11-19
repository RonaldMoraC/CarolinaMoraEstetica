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
 * Admite escalafones dinámicos configurados desde la base de datos o
 * la configuración por defecto del sistema.
 *
 * Skill 1: Tipado estricto, lógica pura de Dominio sin efectos secundarios.
 */
class LoyaltyPolicy
{
    public const COP_PER_POINT = 1000.0;

    /**
     * Determina el nivel de fidelidad actual según las visitas completadas.
     * Evalúa los tiers activos ordenados de mayor a menor visitas mínimas.
     *
     * @param int $completedVisits Número de citas con estado COMPLETED
     * @param array<int, LoyaltyTier> $tiers Tiers disponibles (si está vacío, usa defaultTiers)
     * @return LoyaltyTier Nivel correspondiente
     */
    public function resolveTier(int $completedVisits, array $tiers = []): LoyaltyTier
    {
        $tiersList = !empty($tiers) ? $tiers : LoyaltyTier::defaultTiers();

        // Filtrar solo activos y ordenar descendente por minVisits
        $activeTiers = array_filter($tiersList, static fn(LoyaltyTier $t) => $t->isActive);
        if (empty($activeTiers)) {
            $activeTiers = LoyaltyTier::defaultTiers();
        }

        usort($activeTiers, static fn(LoyaltyTier $a, LoyaltyTier $b) => $b->minVisits <=> $a->minVisits);

        foreach ($activeTiers as $tier) {
            if ($completedVisits >= $tier->minVisits) {
                return $tier;
            }
        }

        // Si por alguna razón ninguna coincide, retornar el de menor requerimiento
        return end($activeTiers);
    }

    /**
     * Determina el siguiente nivel al que puede aspirar el cliente.
     * Retorna null si ya se encuentra en el rango máximo disponible.
     *
     * @param LoyaltyTier $currentTier Nivel actual
     * @param array<int, LoyaltyTier> $tiers Tiers disponibles (si está vacío, usa defaultTiers)
     * @return LoyaltyTier|null
     */
    public function resolveNextTier(LoyaltyTier $currentTier, array $tiers = []): ?LoyaltyTier
    {
        $tiersList = !empty($tiers) ? $tiers : LoyaltyTier::defaultTiers();

        $activeTiers = array_filter($tiersList, static fn(LoyaltyTier $t) => $t->isActive);
        if (empty($activeTiers)) {
            $activeTiers = LoyaltyTier::defaultTiers();
        }

        // Ordenar ascendente por minVisits
        usort($activeTiers, static fn(LoyaltyTier $a, LoyaltyTier $b) => $a->minVisits <=> $b->minVisits);

        foreach ($activeTiers as $tier) {
            if ($tier->minVisits > $currentTier->minVisits) {
                return $tier;
            }
        }

        return null; // Rango máximo alcanzado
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
                'visits_remaining'    => 0,
                'visits_required'     => $currentTier->minVisits,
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
            'visits_remaining'    => $visitsRemaining,
            'visits_required'     => $visitsRequired,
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
