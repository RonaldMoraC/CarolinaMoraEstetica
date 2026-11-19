<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Repositories;

/**
 * LoyaltyRepositoryInterface
 *
 * Contrato de repositorio para consultar el historial y métricas
 * agregadas de fidelidad del cliente.
 *
 * Skill 1: Clean Architecture, inversión de dependencias mediante interfaces.
 */
interface LoyaltyRepositoryInterface
{
    /**
     * Obtiene el conteo de visitas completadas y el total acumulado en dinero.
     *
     * @param int $clientProfileId ID del cliente autenticado
     * @return array{
     *   completed_visits: int,
     *   total_spent: float,
     *   client_name: string
     * }
     */
    public function getClientLoyaltyMetrics(int $clientProfileId): array;

    /**
     * Obtiene el historial de las últimas visitas completadas del cliente.
     *
     * @param int $clientProfileId ID del cliente
     * @param int $limit Número de registros a recuperar
     * @return array<int, array<string, mixed>>
     */
    public function getCompletedVisitsHistory(int $clientProfileId, int $limit = 5): array;
}
