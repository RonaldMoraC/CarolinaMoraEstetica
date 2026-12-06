<?php
declare(strict_types=1);

namespace App\Infrastructure\Catalog\Persistence;

use App\Domain\Catalog\Repositories\ServiceRepositoryInterface;
use App\Domain\Media\Repositories\MediaRepositoryInterface;
use App\Domain\Media\ValueObjects\MediaOwnerType;
use PDO;

/**
 * PdoServiceRepository
 *
 * Implementación de infraestructura contra MySQL para el catálogo de servicios.
 * Soporta paginación server-side, búsqueda LIKE y filtro por categoría.
 *
 * Cumple:
 *  - Skill 1  â  strict_types, inyección PDO por constructor
 *  - Skill 10 â  Sentencias preparadas con bindValue, ZERO concatenación SQL
 *  - Skill 12 â  Índice idx_service_lookup (is_active, category_id) para
 *                renderización paginada de alta velocidad
 */
final class PdoServiceRepository implements ServiceRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly ?MediaRepositoryInterface $mediaRepository = null
    ) {}

    // â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬
    //  CONSULTA PAGINADA CON FILTROS
    // â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬

    public function getPaginated(
        int $page = 1,
        int $perPage = 15,
        string $search = '',
        ?int $categoryId = null,
        ?bool $isActive = null,
        ?int $professionalId = null
    ): array
    {
        // Skill 12 â¬ Construcción dinámica de WHERE con bindValue
        // para mantener sentencias preparadas sin concatenación SQL.
        $whereParts = [];
        $bindParams = [];

        if ($search !== '') {
            $whereParts[] = 's.name LIKE :search';
            $bindParams[':search'] = '%' . $search . '%';
        }

        if ($categoryId !== null) {
            $whereParts[] = 's.category_id = :category_id';
            $bindParams[':category_id'] = $categoryId;
        }

        if ($isActive !== null) {
            $whereParts[] = 's.is_active = :is_active';
            $bindParams[':is_active'] = $isActive ? 1 : 0;
        }

        if ($professionalId !== null && $professionalId > 0) {
            $whereParts[] = 's.service_id IN (SELECT ps.service_id FROM professional_service ps WHERE ps.professional_profile_id = :prof_filter_id)';
            $bindParams[':prof_filter_id'] = $professionalId;
        }

        $whereClause = $whereParts !== []
            ? 'WHERE ' . implode(' AND ', $whereParts)
            : '';

        // â¬â¬ COUNT total â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬
        $countSql = "SELECT COUNT(*) AS total
                     FROM service s
                     {$whereClause}";

        $countStmt = $this->pdo->prepare($countSql);
        foreach ($bindParams as $key => $value) {
            $countStmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $countStmt->execute();

        $totalRecords = (int) ($countStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
        $totalPages   = $perPage > 0 ? (int) max(1, ceil($totalRecords / $perPage)) : 1;
        $offset       = ($page - 1) * $perPage;

        // â¬â¬ DATA paginada â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬
        // Skill 12 â¬ JOIN con service_category para enriquecer la
        // respuesta sin N+1 (una sola consulta masiva indexada).
        $dataSql = "SELECT
                        s.service_id,
                        s.category_id,
                        sc.name AS category_name,
                        s.name,
                        s.description,
                        s.duration_minutes,
                        s.base_price,
                        s.cleanup_margin_minutes,
                        s.is_active,
                        s.created_at,
                        s.updated_at
                    FROM service s
                    LEFT JOIN service_category sc ON sc.category_id = s.category_id
                    {$whereClause}
                    ORDER BY s.is_active DESC, s.name ASC
                    LIMIT :limit OFFSET :offset";

        $dataStmt = $this->pdo->prepare($dataSql);
        foreach ($bindParams as $key => $value) {
            $dataStmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $dataStmt->execute();

        $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

        // Skill 12 — Eager Loading de profesionales asociados (sin N+1)
        if (!empty($rows)) {
            $serviceIds = array_map(static fn(array $r) => (int) $r['service_id'], $rows);
            $placeholders = implode(',', array_map(fn($i) => ":sid$i", range(0, count($serviceIds) - 1)));

            $profSql = "
                SELECT
                    ps.service_id,
                    pp.professional_profile_id,
                    u.first_name,
                    u.last_name,
                    pp.portfolio_photo_url
                FROM professional_service ps
                INNER JOIN professional_profile pp ON pp.professional_profile_id = ps.professional_profile_id
                INNER JOIN user u ON u.user_id = pp.professional_profile_id
                WHERE ps.service_id IN ({$placeholders})
                  AND pp.operational_status = 'ACTIVE'
                ORDER BY u.first_name ASC
            ";

            $profStmt = $this->pdo->prepare($profSql);
            foreach ($serviceIds as $index => $sid) {
                $profStmt->bindValue(":sid$index", $sid, PDO::PARAM_INT);
            }
            $profStmt->execute();

            $profsByService = [];
            while ($pRow = $profStmt->fetch(PDO::FETCH_ASSOC)) {
                $sid = (int) $pRow['service_id'];
                $profsByService[$sid][] = [
                    'professional_profile_id' => (int) $pRow['professional_profile_id'],
                    'first_name'              => (string) $pRow['first_name'],
                    'last_name'               => (string) $pRow['last_name'],
                    'full_name'               => trim("{$pRow['first_name']} {$pRow['last_name']}"),
                    'portfolio_photo_url'     => $pRow['portfolio_photo_url'] !== null ? (string) $pRow['portfolio_photo_url'] : null,
                ];
            }

            $mediaCovers = $this->mediaRepository?->findCoversByOwnerIds(MediaOwnerType::SERVICE, $serviceIds) ?? [];

            foreach ($rows as &$row) {
                $sid = (int) $row['service_id'];
                $mediaInfo = $mediaCovers[$sid] ?? ['cover' => null, 'count' => 0, 'has_video' => false];
                $row['professionals'] = $profsByService[$sid] ?? [];
                $row['cover_media']   = $mediaInfo['cover'];
                $row['media_count']   = $mediaInfo['count'];
                $row['has_video']     = $mediaInfo['has_video'];
            }
            unset($row);
        }

        return [
            'data' => $rows,
            'meta' => [
                'total_records' => $totalRecords,
                'current_page'  => $page,
                'total_pages'   => $totalPages,
            ],
        ];
    }

    /**
     * Obtiene todos los servicios activos del catálogo.
     * Ãatil para asignaciones masivas y filtros.
     */
    public function findAllActive(): array
    {
        $sql = "SELECT service_id, name, base_price, duration_minutes
                FROM service
                WHERE is_active = 1
                ORDER BY name ASC";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene todos los servicios (activos e inactivos) con categoría.
     * Usado por el panel administrativo para listados completos.
     */
    public function findAll(): array
    {
        $sql = "SELECT
                    s.service_id,
                    s.category_id,
                    sc.name AS category_name,
                    s.name,
                    s.description,
                    s.duration_minutes,
                    s.base_price,
                    s.cleanup_margin_minutes,
                    s.is_active,
                    s.created_at,
                    s.updated_at
                FROM service s
                LEFT JOIN service_category sc ON sc.category_id = s.category_id
                ORDER BY s.is_active DESC, s.name ASC";

        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬
    //  CONSULTA POR ID
    // â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬

    public function findById(int $serviceId): ?array
    {
        $sql = "SELECT
                    s.service_id,
                    s.category_id,
                    sc.name AS category_name,
                    s.name,
                    s.description,
                    s.duration_minutes,
                    s.base_price,
                    s.cleanup_margin_minutes,
                    s.is_active,
                    s.created_at,
                    s.updated_at
                FROM service s
                LEFT JOIN service_category sc ON sc.category_id = s.category_id
                WHERE s.service_id = :id";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $serviceId, PDO::PARAM_INT);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        $row['media'] = $this->mediaRepository?->findByOwner(MediaOwnerType::SERVICE, $serviceId) ?? [];
        $row['recommended_products'] = $this->mediaRepository?->getRecommendedProducts($serviceId) ?? [];

        return $row;
    }

    /**
     * Obtiene todas las categorías del catálogo.
     */
    public function getCategories(): array
    {
        $sql = "SELECT category_id, name FROM service_category ORDER BY name ASC";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬
    //  CREACIÃN
    // â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬
    
    public function create(array $data): int
    {
        $sql = "INSERT INTO service (category_id, name, description, duration_minutes, base_price, cleanup_margin_minutes, is_active)
                VALUES (:category_id, :name, :description, :duration, :price, :cleanup, :is_active)";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':category_id', $data['category_id'], PDO::PARAM_INT);
        $stmt->bindValue(':name', $data['name'], PDO::PARAM_STR);
        $stmt->bindValue(':description', $data['description'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':duration', $data['duration_minutes'], PDO::PARAM_INT);
        $stmt->bindValue(':price', $data['base_price'], PDO::PARAM_STR);
        $stmt->bindValue(':cleanup', $data['cleanup_margin_minutes'] ?? 0, PDO::PARAM_INT);
        $stmt->bindValue(':is_active', $data['is_active'] ?? 1, PDO::PARAM_INT);
        $stmt->execute();
        
        return (int) $this->pdo->lastInsertId();
    }
    
    // â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬
    //  ACTUALIZACIÃN
    // â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬
    
    /**
     * Actualiza un servicio de forma atómica.
     * Aplica Skill 2: Transacciones y Skill 10: Sentencias preparadas.
     */
    public function update(int $serviceId, array $data): bool
    {
        $fields = [];
        $params = [':id' => $serviceId];
        
        // Construcción dinámica de UPDATE SET con bindValue
        // Se añade is_active para permitir actualizaciones integrales
        $allowedFields = [
            'category_id'          => 'category_id = :category_id',
            'name'                 => 'name = :name',
            'is_active'            => 'is_active = :is_active',
            'description'          => 'description = :description',
            'duration_minutes'     => 'duration_minutes = :duration_minutes',
            'base_price'           => 'base_price = :base_price',
            'cleanup_margin_minutes' => 'cleanup_margin_minutes = :cleanup_margin_minutes',
        ];
        
        foreach ($allowedFields as $key => $sqlFragment) {
            if (array_key_exists($key, $data)) {
                $fields[] = $sqlFragment;
                $params[':' . $key] = $data[$key];
            }
        }
        
        if ($fields === []) {
            return false;
        }
        
        $sql = "UPDATE service SET " . implode(', ', $fields) . " WHERE service_id = :id";
        
        try {
            // Nivel de aislamiento para consistencia total (Skill 2)
            $this->pdo->exec("SET TRANSACTION ISOLATION LEVEL REPEATABLE READ");
            $this->pdo->beginTransaction();
            
            // Verificación de existencia con bloqueo pesimista (FOR UPDATE)
            // Esto asegura que el registro no sea eliminado o modificado por otro proceso durante la transacción
            $checkStmt = $this->pdo->prepare("SELECT service_id FROM service WHERE service_id = :id FOR UPDATE");
            $checkStmt->bindValue(':id', $serviceId, PDO::PARAM_INT);
            $checkStmt->execute();
            
            if (!$checkStmt->fetch()) {
                $this->pdo->rollBack();
                return false;
            }
            
            $stmt = $this->pdo->prepare($sql);
            foreach ($params as $key => $value) {
                $paramType = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
                $stmt->bindValue($key, $value, $paramType);
            }
            
            $stmt->execute();
            $this->pdo->commit();
            
            // Retornamos true siempre que la ejecución sea exitosa, incluso si rowCount es 0 
            // (indicando que no hubo cambios en los valores pero el registro sí existe).
            return true;
            
        } catch (\PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            
            // Skill 2: Captura específica de bloqueos (Deadlock o Lock Wait Timeout)
            if ($e->getCode() === '40001' || $e->getCode() === 'HY000') {
                // En producción esto se loguearía de forma asíncrona
                throw new \RuntimeException("El recurso está bloqueado temporalmente por otra operación administrativa.", 409);
            }
            throw $e;
        }
    }
    
    // â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬
    //  TOGGLE ACTIVO / INACTIVO
    // â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬
    
    /**
     * Cambia el estado de activación delegando en el método update
     * para mantener la lógica de bloqueo y transaccionalidad unificada.
     */
    public function toggleActive(int $serviceId, bool $isActive): bool
    {
        return $this->update($serviceId, [
            'is_active' => $isActive ? 1 : 0
        ]);
    }
}
