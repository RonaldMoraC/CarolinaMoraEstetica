<?php
declare(strict_types=1);

namespace App\Domain\Catalog\Repositories;

/**
 * CategoryRepositoryInterface
 *
 * Contrato del Dominio para la gestión de categorías de servicios.
 *
 * Skill 1: Interface pura, sin dependencias de infraestructura.
 */
interface CategoryRepositoryInterface
{
    /**
     * Retorna todas las categorías con el conteo de servicios asociados.
     *
     * @return list<array<string, mixed>>
     */
    public function findAllWithServiceCount(): array;

    /**
     * Busca una categoría por su ID (incluyendo services_count).
     *
     * @param int $categoryId
     * @return array<string, mixed>|null
     */
    public function findById(int $categoryId): ?array;

    /**
     * Busca una categoría por nombre exacto (case-insensitive).
     *
     * @param string $name
     * @return array<string, mixed>|null
     */
    public function findByName(string $name): ?array;

    /**
     * Crea una nueva categoría de servicio.
     *
     * @param string      $name
     * @param string|null $description
     * @param string|null $iconUrl
     * @return int ID generado (category_id)
     */
    public function create(string $name, ?string $description = null, ?string $iconUrl = null): int;

    /**
     * Actualiza una categoría existente.
     *
     * @param int         $categoryId
     * @param string      $name
     * @param string|null $description
     * @param string|null $iconUrl
     * @return bool
     */
    public function update(int $categoryId, string $name, ?string $description = null, ?string $iconUrl = null): bool;

    /**
     * Elimina una categoría de forma segura dentro de una transacción.
     * Si posee servicios asociados, exige un ID de categoría destino válido
     * para reasignarlos atómicamente antes de eliminar.
     *
     * @param int      $categoryId
     * @param int|null $reassignToCategoryId
     * @return array{deleted_category: array<string, mixed>, reassigned_services_count: int, target_category: array<string, mixed>|null}
     */
    public function deleteSafely(int $categoryId, ?int $reassignToCategoryId = null): array;
}
