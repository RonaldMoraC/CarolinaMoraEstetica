<?php
declare(strict_types=1);

namespace App\Infrastructure\Media\Persistence;

use App\Domain\Media\Entities\MediaAsset;
use App\Domain\Media\Repositories\MediaRepositoryInterface;
use App\Domain\Media\ValueObjects\MediaOwnerType;
use App\Domain\Media\ValueObjects\UsageMoment;
use PDO;
use Throwable;

/**
 * PdoMediaRepository — Persistencia PDO para galerías multimedia y productos recomendados.
 *
 * Cumple Skill 1 (PHP 8.4 + Interface), Skill 10 (bindValue) y Skill 12 (Eager Loading WHERE IN).
 */
final class PdoMediaRepository implements MediaRepositoryInterface
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * Resuelve la tabla puente y la columna FK según el dueño.
     *
     * @return array{table: string, fk: string}
     */
    private function ownerMeta(MediaOwnerType $ownerType): array
    {
        return match ($ownerType) {
            MediaOwnerType::SERVICE => ['table' => 'service_media', 'fk' => 'service_id'],
            MediaOwnerType::PRODUCT => ['table' => 'product_media', 'fk' => 'product_id'],
        };
    }

    #[\Override]
    public function countByOwner(MediaOwnerType $ownerType, int $ownerId): int
    {
        $meta = $this->ownerMeta($ownerType);
        $sql  = "SELECT COUNT(*) FROM {$meta['table']} WHERE {$meta['fk']} = :owner_id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':owner_id', $ownerId, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    #[\Override]
    public function findByOwner(MediaOwnerType $ownerType, int $ownerId): array
    {
        $meta = $this->ownerMeta($ownerType);
        $sql  = "
            SELECT
                ma.media_id,
                ma.media_type,
                ma.source_type,
                ma.url_or_path,
                ma.thumbnail_path,
                ma.mime_type,
                ma.file_size_bytes,
                ma.duration_seconds,
                ma.caption,
                ma.created_at,
                pm.display_order,
                pm.is_cover
            FROM {$meta['table']} pm
            INNER JOIN media_asset ma ON ma.media_id = pm.media_id
            WHERE pm.{$meta['fk']} = :owner_id
            ORDER BY pm.is_cover DESC, pm.display_order ASC, ma.media_id ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':owner_id', $ownerId, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn(array $r): array => [
            'media_id'         => (int) $r['media_id'],
            'media_type'       => (string) $r['media_type'],
            'source_type'      => (string) $r['source_type'],
            'url_or_path'      => (string) $r['url_or_path'],
            'thumbnail_path'   => $r['thumbnail_path'] !== null ? (string) $r['thumbnail_path'] : null,
            'mime_type'        => $r['mime_type'] !== null ? (string) $r['mime_type'] : null,
            'file_size_bytes'  => $r['file_size_bytes'] !== null ? (int) $r['file_size_bytes'] : null,
            'duration_seconds' => $r['duration_seconds'] !== null ? (int) $r['duration_seconds'] : null,
            'caption'          => $r['caption'] !== null ? (string) $r['caption'] : null,
            'display_order'    => (int) $r['display_order'],
            'is_cover'         => (int) $r['is_cover'] === 1,
        ], $rows);
    }

    #[\Override]
    public function findCoversByOwnerIds(MediaOwnerType $ownerType, array $ownerIds): array
    {
        if ($ownerIds === []) {
            return [];
        }

        $uniqueIds    = array_values(array_unique(array_map('intval', $ownerIds)));
        $placeholders = implode(',', array_map(fn($i) => ":oid$i", range(0, count($uniqueIds) - 1)));
        $meta         = $this->ownerMeta($ownerType);

        $sql = "
            SELECT
                pm.{$meta['fk']} AS owner_id,
                pm.is_cover,
                pm.display_order,
                ma.media_id,
                ma.media_type,
                ma.source_type,
                ma.url_or_path,
                ma.thumbnail_path
            FROM {$meta['table']} pm
            INNER JOIN media_asset ma ON ma.media_id = pm.media_id
            WHERE pm.{$meta['fk']} IN ({$placeholders})
            ORDER BY pm.{$meta['fk']} ASC, pm.is_cover DESC, pm.display_order ASC, ma.media_id ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($uniqueIds as $index => $id) {
            $stmt->bindValue(":oid$index", $id, PDO::PARAM_INT);
        }
        $stmt->execute();

        $grouped = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $oid = (int) $row['owner_id'];
            if (!isset($grouped[$oid])) {
                $grouped[$oid] = [
                    'cover' => [
                        'media_id'       => (int) $row['media_id'],
                        'media_type'     => (string) $row['media_type'],
                        'source_type'    => (string) $row['source_type'],
                        'url_or_path'    => (string) $row['url_or_path'],
                        'thumbnail_path' => $row['thumbnail_path'] !== null ? (string) $row['thumbnail_path'] : null,
                    ],
                    'count'     => 0,
                    'has_video' => false,
                ];
            }
            $grouped[$oid]['count']++;
            if ($row['media_type'] === 'VIDEO') {
                $grouped[$oid]['has_video'] = true;
            }
        }

        return $grouped;
    }

    #[\Override]
    public function findById(int $mediaId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM media_asset WHERE media_id = :id LIMIT 1');
        $stmt->bindValue(':id', $mediaId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    #[\Override]
    public function attachToOwner(
        MediaOwnerType $ownerType,
        int $ownerId,
        MediaAsset $asset,
        bool $isCover = false
    ): int {
        $meta = $this->ownerMeta($ownerType);

        $this->pdo->beginTransaction();
        try {
            $sqlAsset = "
                INSERT INTO media_asset (
                    media_type, source_type, url_or_path, thumbnail_path,
                    mime_type, file_size_bytes, duration_seconds, caption
                ) VALUES (
                    :media_type, :source_type, :url_or_path, :thumbnail_path,
                    :mime_type, :file_size_bytes, :duration_seconds, :caption
                )
            ";
            $stmt = $this->pdo->prepare($sqlAsset);
            $stmt->bindValue(':media_type', $asset->mediaType->value, PDO::PARAM_STR);
            $stmt->bindValue(':source_type', $asset->sourceType->value, PDO::PARAM_STR);
            $stmt->bindValue(':url_or_path', $asset->urlOrPath, PDO::PARAM_STR);
            $stmt->bindValue(':thumbnail_path', $asset->thumbnailPath, $asset->thumbnailPath === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':mime_type', $asset->mimeType, $asset->mimeType === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':file_size_bytes', $asset->fileSizeBytes, $asset->fileSizeBytes === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':duration_seconds', $asset->durationSeconds, $asset->durationSeconds === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':caption', $asset->caption, $asset->caption === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->execute();

            $mediaId = (int) $this->pdo->lastInsertId();

            $stmtOrder = $this->pdo->prepare("SELECT COALESCE(MAX(display_order), -1) + 1 FROM {$meta['table']} WHERE {$meta['fk']} = :owner_id");
            $stmtOrder->bindValue(':owner_id', $ownerId, PDO::PARAM_INT);
            $stmtOrder->execute();
            $nextOrder = (int) $stmtOrder->fetchColumn();

            // Si es el primer elemento del dueño, marcarlo automáticamente como portada
            $effectiveCover = $isCover || ($nextOrder === 0);
            if ($effectiveCover) {
                $stmtReset = $this->pdo->prepare("UPDATE {$meta['table']} SET is_cover = 0 WHERE {$meta['fk']} = :owner_id");
                $stmtReset->bindValue(':owner_id', $ownerId, PDO::PARAM_INT);
                $stmtReset->execute();
            }

            $sqlBridge = "
                INSERT INTO {$meta['table']} ({$meta['fk']}, media_id, display_order, is_cover)
                VALUES (:owner_id, :media_id, :display_order, :is_cover)
            ";
            $stmtBridge = $this->pdo->prepare($sqlBridge);
            $stmtBridge->bindValue(':owner_id', $ownerId, PDO::PARAM_INT);
            $stmtBridge->bindValue(':media_id', $mediaId, PDO::PARAM_INT);
            $stmtBridge->bindValue(':display_order', $nextOrder, PDO::PARAM_INT);
            $stmtBridge->bindValue(':is_cover', $effectiveCover ? 1 : 0, PDO::PARAM_INT);
            $stmtBridge->execute();

            $this->pdo->commit();
            return $mediaId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    #[\Override]
    public function setCover(MediaOwnerType $ownerType, int $ownerId, int $mediaId): bool
    {
        $meta = $this->ownerMeta($ownerType);

        $this->pdo->beginTransaction();
        try {
            $stmtReset = $this->pdo->prepare("UPDATE {$meta['table']} SET is_cover = 0 WHERE {$meta['fk']} = :owner_id");
            $stmtReset->bindValue(':owner_id', $ownerId, PDO::PARAM_INT);
            $stmtReset->execute();

            $stmtSet = $this->pdo->prepare("UPDATE {$meta['table']} SET is_cover = 1 WHERE {$meta['fk']} = :owner_id AND media_id = :media_id");
            $stmtSet->bindValue(':owner_id', $ownerId, PDO::PARAM_INT);
            $stmtSet->bindValue(':media_id', $mediaId, PDO::PARAM_INT);
            $stmtSet->execute();

            $updated = $stmtSet->rowCount() > 0;
            $this->pdo->commit();

            return $updated;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    #[\Override]
    public function reorder(MediaOwnerType $ownerType, int $ownerId, array $orderedMediaIds): void
    {
        if ($orderedMediaIds === []) {
            return;
        }

        $meta = $this->ownerMeta($ownerType);

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("UPDATE {$meta['table']} SET display_order = :ord WHERE {$meta['fk']} = :owner_id AND media_id = :media_id");
            foreach (array_values($orderedMediaIds) as $index => $mediaId) {
                $stmt->bindValue(':ord', $index, PDO::PARAM_INT);
                $stmt->bindValue(':owner_id', $ownerId, PDO::PARAM_INT);
                $stmt->bindValue(':media_id', (int) $mediaId, PDO::PARAM_INT);
                $stmt->execute();
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    #[\Override]
    public function deleteMedia(int $mediaId): ?array
    {
        $asset = $this->findById($mediaId);
        if ($asset === null) {
            return null;
        }

        // ON DELETE CASCADE limpia service_media y product_media automáticamente
        $stmt = $this->pdo->prepare('DELETE FROM media_asset WHERE media_id = :id');
        $stmt->bindValue(':id', $mediaId, PDO::PARAM_INT);
        $stmt->execute();

        return $asset;
    }

    #[\Override]
    public function getRecommendedProducts(int $serviceId): array
    {
        $map = $this->getRecommendedProductsByServiceIds([$serviceId]);
        return $map[$serviceId] ?? [];
    }

    #[\Override]
    public function getRecommendedProductsByServiceIds(array $serviceIds): array
    {
        if ($serviceIds === []) {
            return [];
        }

        $uniqueIds    = array_values(array_unique(array_map('intval', $serviceIds)));
        $placeholders = implode(',', array_map(fn($i) => ":sid$i", range(0, count($uniqueIds) - 1)));

        $sql = "
            SELECT
                srp.service_id,
                srp.usage_moment,
                srp.times_purchased,
                srp.display_order,
                p.id AS product_id,
                p.name,
                p.description,
                p.unit_price,
                p.current_stock,
                pc.name AS categoria_nombre,
                pb.name AS marca_nombre
            FROM service_recommended_product srp
            INNER JOIN product p ON p.id = srp.product_id AND p.is_active = 1
            LEFT JOIN product_category pc ON pc.id = p.category_id
            LEFT JOIN product_brand pb ON pb.id = p.brand_id
            WHERE srp.service_id IN ({$placeholders})
            ORDER BY srp.service_id ASC, srp.times_purchased DESC, srp.display_order ASC, p.name ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($uniqueIds as $index => $sid) {
            $stmt->bindValue(":sid$index", $sid, PDO::PARAM_INT);
        }
        $stmt->execute();

        $rows       = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $productIds = array_values(array_unique(array_map(static fn(array $r): int => (int) $r['product_id'], $rows)));
        $covers     = $this->findCoversByOwnerIds(MediaOwnerType::PRODUCT, $productIds);

        $result = [];
        foreach ($rows as $row) {
            $sid = (int) $row['service_id'];
            $pid = (int) $row['product_id'];
            $mediaInfo = $covers[$pid] ?? ['cover' => null, 'count' => 0, 'has_video' => false];

            $result[$sid][] = [
                'product_id'       => $pid,
                'name'             => (string) $row['name'],
                'description'      => $row['description'] !== null ? (string) $row['description'] : null,
                'unit_price'       => (float) $row['unit_price'],
                'current_stock'    => (int) $row['current_stock'],
                'categoria_nombre' => $row['categoria_nombre'] !== null ? (string) $row['categoria_nombre'] : null,
                'marca_nombre'     => $row['marca_nombre'] !== null ? (string) $row['marca_nombre'] : null,
                'usage_moment'     => (string) $row['usage_moment'],
                'times_purchased'  => (int) $row['times_purchased'],
                'cover_media'      => $mediaInfo['cover'],
                'media_count'      => $mediaInfo['count'],
                'has_video'        => $mediaInfo['has_video'],
            ];
        }

        return $result;
    }

    #[\Override]
    public function upsertRecommendedProduct(
        int $serviceId,
        int $productId,
        UsageMoment $moment,
        int $displayOrder = 0
    ): void {
        $sql = "
            INSERT INTO service_recommended_product (service_id, product_id, usage_moment, display_order)
            VALUES (:service_id, :product_id, :usage_moment, :display_order)
            ON DUPLICATE KEY UPDATE
                usage_moment  = VALUES(usage_moment),
                display_order = VALUES(display_order)
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':service_id', $serviceId, PDO::PARAM_INT);
        $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $stmt->bindValue(':usage_moment', $moment->value, PDO::PARAM_STR);
        $stmt->bindValue(':display_order', $displayOrder, PDO::PARAM_INT);
        $stmt->execute();
    }

    #[\Override]
    public function removeRecommendedProduct(int $serviceId, int $productId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM service_recommended_product WHERE service_id = :service_id AND product_id = :product_id');
        $stmt->bindValue(':service_id', $serviceId, PDO::PARAM_INT);
        $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    #[\Override]
    public function incrementProductPurchase(int $serviceId, int $productId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE service_recommended_product SET times_purchased = times_purchased + 1 WHERE service_id = :service_id AND product_id = :product_id'
        );
        $stmt->bindValue(':service_id', $serviceId, PDO::PARAM_INT);
        $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();
    }
}
