<?php
declare(strict_types=1);

namespace App\Domain\Inventory\Repositories;

/**
 * InventoryCatalogRepositoryInterface
 *
 * Contrato del Dominio para la gestión CRUD de catálogos de inventario:
 * Categorías de productos (categories), Marcas (brands) y Proveedores (suppliers).
 *
 * Skill 1: Interface pura, sin dependencias de infraestructura.
 */
interface InventoryCatalogRepositoryInterface
{
    public const TYPE_CATEGORIES = 'categories';
    public const TYPE_BRANDS     = 'brands';
    public const TYPE_SUPPLIERS  = 'suppliers';

    /**
     * Lista todos los registros de un tipo con el conteo de productos asociados.
     *
     * @param string $type categories|brands|suppliers
     * @return list<array<string, mixed>>
     */
    public function findAllWithProductCount(string $type): array;

    /**
     * Busca un registro por su ID incluyendo products_count.
     *
     * @param string $type
     * @param int    $id
     * @return array<string, mixed>|null
     */
    public function findById(string $type, int $id): ?array;

    /**
     * Busca un registro por nombre exacto (case-insensitive).
     *
     * @param string $type
     * @param string $name
     * @return array<string, mixed>|null
     */
    public function findByName(string $type, string $name): ?array;

    /**
     * Crea un nuevo registro en el catálogo indicado.
     *
     * @param string               $type
     * @param array<string, mixed> $data
     * @return int ID generado
     */
    public function create(string $type, array $data): int;

    /**
     * Actualiza un registro existente.
     *
     * @param string               $type
     * @param int                  $id
     * @param array<string, mixed> $data
     * @return bool
     */
    public function update(string $type, int $id, array $data): bool;

    /**
     * Elimina un registro de forma segura dentro de una transacción.
     * Si posee productos asociados:
     *  - Si $reassignToId es válido, reasigna atómicamente esos productos antes de borrar.
     *  - Si $unassign es true, desvincula explícitamente (SET NULL) antes de borrar.
     *  - En caso contrario, aborta lanzando conflicto.
     *
     * @param string   $type
     * @param int      $id
     * @param int|null $reassignToId
     * @param bool     $unassign
     * @return array{deleted_item: array<string, mixed>, affected_products_count: int, mode: string, target_item: array<string, mixed>|null}
     */
    public function deleteSafely(
        string $type,
        int $id,
        ?int $reassignToId = null,
        bool $unassign = false
    ): array;
}
