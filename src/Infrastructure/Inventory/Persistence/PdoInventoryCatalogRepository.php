<?php
declare(strict_types=1);

namespace App\Infrastructure\Inventory\Persistence;

use App\Domain\Inventory\Repositories\InventoryCatalogRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Errors\Exceptions\ConflictException;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;
use PDO;
use PDOException;
use Throwable;

/**
 * PdoInventoryCatalogRepository
 *
 * Implementación PDO unificada para Categorías, Marcas y Proveedores de Inventario.
 * Cumple:
 *  - Skill 1: Tipado estricto y separación de capas.
 *  - Skill 2: Transacciones REPEATABLE READ + SELECT ... FOR UPDATE en borrado seguro.
 *  - Skill 10: Sentencias preparadas con bindValue, sin escape HTML al persistir.
 *  - Skill 12: Consultas agregadas LEFT JOIN + GROUP BY sin N+1.
 */
final class PdoInventoryCatalogRepository implements InventoryCatalogRepositoryInterface
{
    /**
     * Mapa declarativo de metadatos por tipo de catálogo.
     *
     * @var array<string, array{table: string, fk_column: string, label: string, fields: list<string>}>
     */
    private const TYPE_MAP = [
        self::TYPE_CATEGORIES => [
            'table'     => 'product_category',
            'fk_column' => 'category_id',
            'label'     => 'categoría',
            'fields'    => ['name', 'description'],
        ],
        self::TYPE_BRANDS => [
            'table'     => 'product_brand',
            'fk_column' => 'brand_id',
            'label'     => 'marca',
            'fields'    => ['name'],
        ],
        self::TYPE_SUPPLIERS => [
            'table'     => 'product_supplier',
            'fk_column' => 'supplier_id',
            'label'     => 'proveedor',
            'fields'    => ['name', 'tax_id', 'contact_name', 'phone', 'email', 'address', 'notes'],
        ],
    ];

    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * {@inheritDoc}
     */
    public function findAllWithProductCount(string $type): array
    {
        $meta = $this->resolveMeta($type);
        $table = $meta['table'];
        $fk = $meta['fk_column'];
        $selectCols = $this->buildSelectColumns('t', $meta['fields']);

        $sql = "SELECT
                    t.id,
                    {$selectCols},
                    t.created_at,
                    COUNT(p.id) AS products_count
                FROM {$table} t
                LEFT JOIN product p ON p.{$fk} = t.id
                GROUP BY t.id, {$selectCols}, t.created_at
                ORDER BY t.name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['id']             = (int) $row['id'];
            $row['products_count'] = (int) $row['products_count'];
        }
        unset($row);

        return $rows;
    }

    /**
     * {@inheritDoc}
     */
    public function findById(string $type, int $id): ?array
    {
        $meta = $this->resolveMeta($type);
        $table = $meta['table'];
        $fk = $meta['fk_column'];
        $selectCols = $this->buildSelectColumns('t', $meta['fields']);

        $sql = "SELECT
                    t.id,
                    {$selectCols},
                    t.created_at,
                    COUNT(p.id) AS products_count
                FROM {$table} t
                LEFT JOIN product p ON p.{$fk} = t.id
                WHERE t.id = :id
                GROUP BY t.id, {$selectCols}, t.created_at
                LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        $row['id']             = (int) $row['id'];
        $row['products_count'] = (int) $row['products_count'];

        return $row;
    }

    /**
     * {@inheritDoc}
     */
    public function findByName(string $type, string $name): ?array
    {
        $meta = $this->resolveMeta($type);
        $table = $meta['table'];
        $selectCols = $this->buildSelectColumns('t', $meta['fields']);

        $sql = "SELECT t.id, {$selectCols}, t.created_at
                FROM {$table} t
                WHERE LOWER(TRIM(t.name)) = LOWER(TRIM(:name))
                LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        $row['id'] = (int) $row['id'];

        return $row;
    }

    /**
     * {@inheritDoc}
     */
    public function create(string $type, array $data): int
    {
        $meta = $this->resolveMeta($type);
        $table = $meta['table'];
        $fields = $meta['fields'];

        $columnsSql = implode(', ', $fields);
        $placeholdersSql = implode(', ', array_map(static fn(string $f): string => ':' . $f, $fields));

        $sql = "INSERT INTO {$table} ({$columnsSql}) VALUES ({$placeholdersSql})";
        $stmt = $this->pdo->prepare($sql);

        foreach ($fields as $field) {
            $val = $data[$field] ?? null;
            $stmt->bindValue(':' . $field, $val, $val === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        }

        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * {@inheritDoc}
     */
    public function update(string $type, int $id, array $data): bool
    {
        $meta = $this->resolveMeta($type);
        $table = $meta['table'];
        $fields = $meta['fields'];

        $assignments = implode(', ', array_map(static fn(string $f): string => "{$f} = :{$f}", $fields));
        $sql = "UPDATE {$table} SET {$assignments} WHERE id = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        foreach ($fields as $field) {
            $val = $data[$field] ?? null;
            $stmt->bindValue(':' . $field, $val, $val === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        }

        return $stmt->execute();
    }

    /**
     * {@inheritDoc}
     */
    public function deleteSafely(
        string $type,
        int $id,
        ?int $reassignToId = null,
        bool $unassign = false
    ): array {
        $meta = $this->resolveMeta($type);
        $table = $meta['table'];
        $fk = $meta['fk_column'];
        $label = $meta['label'];
        $selectCols = $this->buildSelectColumns('t', $meta['fields']);

        try {
            if (!$this->pdo->inTransaction()) {
                $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
                $this->pdo->beginTransaction();
            }

            // 1. Bloqueo pesimista sobre el registro origen
            $lockStmt = $this->pdo->prepare(
                "SELECT t.id, {$selectCols} FROM {$table} t WHERE t.id = :id FOR UPDATE"
            );
            $lockStmt->bindValue(':id', $id, PDO::PARAM_INT);
            $lockStmt->execute();
            $sourceItem = $lockStmt->fetch(PDO::FETCH_ASSOC);

            if ($sourceItem === false) {
                $this->pdo->rollBack();
                throw new NotFoundException("El registro de {$label} con ID {$id} no existe.");
            }
            $sourceItem['id'] = (int) $sourceItem['id'];

            // 2. Bloqueo pesimista sobre los productos asociados
            $lockProdStmt = $this->pdo->prepare(
                "SELECT id FROM product WHERE {$fk} = :id FOR UPDATE"
            );
            $lockProdStmt->bindValue(':id', $id, PDO::PARAM_INT);
            $lockProdStmt->execute();
            $associatedIds = $lockProdStmt->fetchAll(PDO::FETCH_COLUMN);
            $affectedCount = count($associatedIds);

            $mode = 'direct';
            $targetItem = null;

            if ($affectedCount > 0) {
                if ($reassignToId !== null && $reassignToId > 0) {
                    if ($reassignToId === $id) {
                        $this->pdo->rollBack();
                        throw new DomainException("El destino de reasignación no puede ser el mismo registro que se va a eliminar.");
                    }

                    $lockTargetStmt = $this->pdo->prepare(
                        "SELECT id, name FROM {$table} WHERE id = :target_id FOR UPDATE"
                    );
                    $lockTargetStmt->bindValue(':target_id', $reassignToId, PDO::PARAM_INT);
                    $lockTargetStmt->execute();
                    $targetRow = $lockTargetStmt->fetch(PDO::FETCH_ASSOC);

                    if ($targetRow === false) {
                        $this->pdo->rollBack();
                        throw new NotFoundException("El destino de reasignación con ID {$reassignToId} no existe.");
                    }
                    $targetRow['id'] = (int) $targetRow['id'];
                    $targetItem = $targetRow;
                    $mode = 'reassigned';

                    $updateProdStmt = $this->pdo->prepare(
                        "UPDATE product SET {$fk} = :target_id WHERE {$fk} = :source_id"
                    );
                    $updateProdStmt->bindValue(':target_id', $reassignToId, PDO::PARAM_INT);
                    $updateProdStmt->bindValue(':source_id', $id, PDO::PARAM_INT);
                    $updateProdStmt->execute();
                } elseif ($unassign) {
                    $mode = 'unassigned';
                    $unassignStmt = $this->pdo->prepare(
                        "UPDATE product SET {$fk} = NULL WHERE {$fk} = :source_id"
                    );
                    $unassignStmt->bindValue(':source_id', $id, PDO::PARAM_INT);
                    $unassignStmt->execute();
                } else {
                    $this->pdo->rollBack();
                    throw new ConflictException(
                        "No se puede eliminar '{$sourceItem['name']}' directamente porque tiene {$affectedCount} producto(s) asociado(s). Selecciona un destino para reasignarlos o confirma desvincularlos."
                    );
                }
            }

            // 3. Eliminar el registro maestro
            $deleteStmt = $this->pdo->prepare("DELETE FROM {$table} WHERE id = :id");
            $deleteStmt->bindValue(':id', $id, PDO::PARAM_INT);
            $deleteStmt->execute();

            $this->pdo->commit();

            return [
                'deleted_item'            => $sourceItem,
                'affected_products_count' => $affectedCount,
                'mode'                    => $mode,
                'target_item'             => $targetItem,
            ];
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $sqlState = (string) ($e->getCode() ?? '');
            if ($sqlState === '40001' || str_contains($e->getMessage(), '1205') || str_contains($e->getMessage(), '1213')) {
                throw new ConflictException('Conflicto de concurrencia al procesar la eliminación. Intenta nuevamente.', 409, $e);
            }
            throw $e;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array{table: string, fk_column: string, label: string, fields: list<string>}
     */
    private function resolveMeta(string $type): array
    {
        if (!isset(self::TYPE_MAP[$type])) {
            throw new DomainException("Tipo de catálogo de inventario no válido: '{$type}'.");
        }

        return self::TYPE_MAP[$type];
    }

    /**
     * @param list<string> $fields
     */
    private function buildSelectColumns(string $alias, array $fields): string
    {
        return implode(', ', array_map(static fn(string $f): string => "{$alias}.{$f}", $fields));
    }
}
