<?php

declare(strict_types=1);

namespace App\Application\Loyalty\GetLoyaltyStatus;

use App\Domain\Loyalty\LoyaltyPolicy;
use App\Domain\Loyalty\Repositories\LoyaltyRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;

/**
 * GetClientLoyaltyStatusUseCase
 *
 * Caso de Uso: Consolida el estado completo del Programa de Fidelidad
 * para el cliente autenticado: visitas completadas, nivel actual, siguiente
 * nivel, progreso porcentual, puntos acumulados y últimas citas que sumaron.
 *
 * NOTA: Sin `final` para permitir mocking en PHPUnit.
 *
 * Skill 1: Tipado estricto.
 * Skill 7: Normalización de fechas a America/Bogota.
 * Skill 12: Consulta agregada sin N+1.
 */
class GetClientLoyaltyStatusUseCase
{
    private const TIMEZONE = 'America/Bogota';

    public function __construct(
        private readonly LoyaltyRepositoryInterface $loyaltyRepository,
        private readonly LoyaltyPolicy $loyaltyPolicy
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(GetLoyaltyStatusDTO $dto): array
    {
        $tz = new DateTimeZone(self::TIMEZONE);

        // 1. Obtener métricas agregadas desde la base de datos
        $metrics = $this->loyaltyRepository->getClientLoyaltyMetrics($dto->clientId);
        $completedVisits = $metrics['completed_visits'];
        $totalSpent = $metrics['total_spent'];
        $clientName = $metrics['client_name'];

        // 2. Calcular puntos de bienestar
        $points = $this->loyaltyPolicy->calculatePoints($totalSpent);

        // 3. Resolver nivel actual y siguiente
        $currentTier = $this->loyaltyPolicy->resolveTier($completedVisits);
        $nextTier = $this->loyaltyPolicy->resolveNextTier($currentTier);

        // 4. Calcular avance y visitas restantes
        $progress = $this->loyaltyPolicy->calculateProgress($completedVisits, $currentTier, $nextTier);

        // 5. Obtener historial reciente de visitas completadas
        $rawHistory = $this->loyaltyRepository->getCompletedVisitsHistory($dto->clientId, $dto->historyLimit);

        // 6. Normalizar fechas del historial a America/Bogota
        $history = array_map(function (array $item) use ($tz): array {
            $dateStr = $item['scheduled_timestamp'] ?? '';
            if (!empty($dateStr)) {
                $dt = new DateTimeImmutable($dateStr, $tz);
                $item['scheduled_timestamp'] = $dt->format('Y-m-d H:i:s');
            }
            $item['final_price'] = number_format((float) $item['final_price'], 2, '.', '');
            return $item;
        }, $rawHistory);

        return [
            'client_id'          => $dto->clientId,
            'client_name'        => $clientName,
            'completed_visits'   => $completedVisits,
            'total_spent'        => number_format($totalSpent, 2, '.', ''),
            'points'             => $points,
            'current_tier'       => $currentTier->toArray(),
            'next_tier'          => $nextTier?->toArray(),
            'visits_required'    => $progress['visits_required'],
            'visits_remaining'   => $progress['visits_remaining'],
            'progress_percentage'=> $progress['progress_percentage'],
            'benefits'           => $currentTier->benefits,
            'history'            => $history,
        ];
    }
}
