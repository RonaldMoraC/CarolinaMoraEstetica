<?php

declare(strict_types=1);

namespace App\Domain\Loyalty\Repositories;

use App\Domain\Loyalty\LoyaltyTier;

/**
 * LoyaltyRepositoryInterface
 *
 * Contrato de repositorio para consultar el historial y métricas
 * agregadas de fidelidad del cliente, así como gestionar los tiers dinámicos.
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

    /**
     * Obtiene todos los niveles de fidelidad activos ordenados por min_visits ASC.
     *
     * @return array<int, LoyaltyTier>
     */
    public function getAllActiveTiers(): array;

    /**
     * Obtiene todos los niveles de fidelidad (activos e inactivos) para gestión administrativa.
     *
     * @return array<int, LoyaltyTier>
     */
    public function getAllTiers(): array;

    /**
     * Busca un nivel de fidelidad por su ID primario.
     *
     * @param int $tierId
     * @return LoyaltyTier|null
     */
    public function findTierById(int $tierId): ?LoyaltyTier;

    /**
     * Busca un nivel de fidelidad por su código único.
     *
     * @param string $code
     * @return LoyaltyTier|null
     */
    public function findTierByCode(string $code): ?LoyaltyTier;

    /**
     * Crea un nuevo nivel de fidelidad y retorna su ID generado.
     *
     * @param array<string, mixed> $data
     * @return int
     */
    public function createTier(array $data): int;

    /**
     * Actualiza la configuración de un nivel de fidelidad.
     *
     * @param int $tierId
     * @param array<string, mixed> $data Campos a actualizar (name, min_visits, discount_percentage, benefits, is_active, icon, etc.)
     * @return bool
     */
    public function updateTier(int $tierId, array $data): bool;
}
