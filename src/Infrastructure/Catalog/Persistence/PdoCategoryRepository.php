<?php
declare(strict_types=1);

namespace App\Infrastructure\Catalog\Persistence;

use App\Domain\Catalog\Repositories\CategoryRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Errors\Exceptions\ConflictException;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;
use PDO;
use PDOException;
use Throwable;

/**
 * PdoCategoryRepository
 *
 * Repositorio PDO para la tabla service_category.
 * Cumple:
 *  - Skill 1: Tipado estricto e implementación de interfaz de Dominio.
 *  - Skill 2: Transacciones REPEATABLE READ + SELECT ... FOR UPDATE en eliminación segura.
 *  - Skill 10: Sentencias preparadas con bindValue, sin escape manual antes de persistir.
 *  - Skill 12: Consulta única agregada (LEFT JOIN + GROUP BY) sin N+1.
 */
final class PdoCategoryRepository implements CategoryRepositoryInterface
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Retorna todas las categorías ordenadas por nombre (compatibilidad con GetCategoriesController).
     *
     * @return array<int, array<string, mixed>>
     */
    public function findAll(): array
    {
        $sql = "SELECT
                    sc.category_id,
                    sc.name,
                    sc.description,
                    sc.icon_url,
                    sc.created_at
                FROM service_category sc
                ORDER BY sc.name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * {@inheritDoc}
     */
    public function findAllWithServiceCount(): array
    {
        $sql = "SELECT
                    sc.category_id,
                    sc.name,
                    sc.description,
                    sc.icon_url,
                    sc.created_at,
                    COUNT(s.service_id) AS services_count
                FROM service_category sc
                LEFT JOIN service s ON s.category_id = sc.category_id
                GROUP BY sc.category_id, sc.name, sc.description, sc.icon_url, sc.created_at
                ORDER BY sc.name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['category_id']    = (int) $row['category_id'];
            $row['services_count'] = (int) $row['services_count'];
        }
        unset($row);

        return $rows;
    }

    /**
     * {@inheritDoc}
     */
    public function findById(int $categoryId): ?array
    {
        $sql = "SELECT
                    sc.category_id,
                    sc.name,
                    sc.description,
                    sc.icon_url,
                    sc.created_at,
                    COUNT(s.service_id) AS services_count
                FROM service_category sc
                LEFT JOIN service s ON s.category_id = sc.category_id
                WHERE sc.category_id = :id
                GROUP BY sc.category_id, sc.name, sc.description, sc.icon_url, sc.created_at
                LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $categoryId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        $row['category_id']    = (int) $row['category_id'];
        $row['services_count'] = (int) $row['services_count'];

        return $row;
    }

    /**
     * {@inheritDoc}
     */
    public function findByName(string $name): ?array
    {
        $sql = "SELECT
                    sc.category_id,
                    sc.name,
                    sc.description,
                    sc.icon_url,
                    sc.created_at
                FROM service_category sc
                WHERE LOWER(TRIM(sc.name)) = LOWER(TRIM(:name))
                LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        $row['category_id'] = (int) $row['category_id'];

        return $row;
    }

    /**
     * {@inheritDoc}
     */
    public function create(string $name, ?string $description = null, ?string $iconUrl = null): int
    {
        $sql = "INSERT INTO service_category (name, description, icon_url)
                VALUES (:name, :description, :icon_url)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);
        $stmt->bindValue(':description', $description, $description === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':icon_url', $iconUrl, $iconUrl === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * {@inheritDoc}
     */
    public function update(int $categoryId, string $name, ?string $description = null, ?string $iconUrl = null): bool
    {
        $sql = "UPDATE service_category
                SET name = :name,
                    description = :description,
                    icon_url = :icon_url
                WHERE category_id = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);
        $stmt->bindValue(':description', $description, $description === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':icon_url', $iconUrl, $iconUrl === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

        return $stmt->execute();
    }

    /**
     * {@inheritDoc}
     */
    public function deleteSafely(int $categoryId, ?int $reassignToCategoryId = null): array
    {
        try {
            if (!$this->pdo->inTransaction()) {
                $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
                $this->pdo->beginTransaction();
            }

            // 1. Bloqueo pesimista sobre la categoría a eliminar
            $lockCatStmt = $this->pdo->prepare(
                "SELECT category_id, name, description, icon_url
                 FROM service_category
                 WHERE category_id = :id
                 FOR UPDATE"
            );
            $lockCatStmt->bindValue(':id', $categoryId, PDO::PARAM_INT);
            $lockCatStmt->execute();
            $sourceCategory = $lockCatStmt->fetch(PDO::FETCH_ASSOC);

            if ($sourceCategory === false) {
                $this->pdo->rollBack();
                throw new NotFoundException("La categoría con ID {$categoryId} no existe.");
            }
            $sourceCategory['category_id'] = (int) $sourceCategory['category_id'];

            // 2. Bloqueo pesimista sobre servicios asociados
            $lockServicesStmt = $this->pdo->prepare(
                "SELECT service_id
                 FROM service
                 WHERE category_id = :id
                 FOR UPDATE"
            );
            $lockServicesStmt->bindValue(':id', $categoryId, PDO::PARAM_INT);
            $lockServicesStmt->execute();
            $associatedServiceIds = $lockServicesStmt->fetchAll(PDO::FETCH_COLUMN);
            $associatedCount = count($associatedServiceIds);

            $targetCategory = null;

            if ($associatedCount > 0) {
                if ($reassignToCategoryId === null || $reassignToCategoryId <= 0) {
                    $this->pdo->rollBack();
                    throw new ConflictException(
                        "La categoría '{$sourceCategory['name']}' tiene {$associatedCount} servicio(s) asociado(s). Selecciona una categoría destino para reasignarlos antes de eliminar."
                    );
                }

                if ($reassignToCategoryId === $categoryId) {
                    $this->pdo->rollBack();
                    throw new DomainException('La categoría destino para reasignar no puede ser la misma que se va a eliminar.');
                }

                // Bloqueo pesimista sobre la categoría destino
                $lockTargetStmt = $this->pdo->prepare(
                    "SELECT category_id, name
                     FROM service_category
                     WHERE category_id = :target_id
                     FOR UPDATE"
                );
                $lockTargetStmt->bindValue(':target_id', $reassignToCategoryId, PDO::PARAM_INT);
                $lockTargetStmt->execute();
                $targetRow = $lockTargetStmt->fetch(PDO::FETCH_ASSOC);

                if ($targetRow === false) {
                    $this->pdo->rollBack();
                    throw new NotFoundException("La categoría destino con ID {$reassignToCategoryId} no existe.");
                }
                $targetRow['category_id'] = (int) $targetRow['category_id'];
                $targetCategory = $targetRow;

                // Reasignar servicios atómicamente
                $reassignStmt = $this->pdo->prepare(
                    "UPDATE service
                     SET category_id = :target_id
                     WHERE category_id = :source_id"
                );
                $reassignStmt->bindValue(':target_id', $reassignToCategoryId, PDO::PARAM_INT);
                $reassignStmt->bindValue(':source_id', $categoryId, PDO::PARAM_INT);
                $reassignStmt->execute();
            }

            // 3. Eliminar la categoría
            $deleteStmt = $this->pdo->prepare(
                "DELETE FROM service_category WHERE category_id = :id"
            );
            $deleteStmt->bindValue(':id', $categoryId, PDO::PARAM_INT);
            $deleteStmt->execute();

            $this->pdo->commit();

            return [
                'deleted_category'          => $sourceCategory,
                'reassigned_services_count' => $associatedCount,
                'target_category'           => $targetCategory,
            ];
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $sqlState = (string) ($e->getCode() ?? '');
            if ($sqlState === '40001' || str_contains($e->getMessage(), '1205') || str_contains($e->getMessage(), '1213')) {
                throw new ConflictException('Conflicto de concurrencia al eliminar la categoría. Intenta nuevamente.', 409, $e);
            }
            throw $e;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
