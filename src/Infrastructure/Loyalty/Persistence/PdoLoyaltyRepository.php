<?php

declare(strict_types=1);

namespace App\Infrastructure\Loyalty\Persistence;

use App\Domain\Loyalty\LoyaltyTier;
use App\Domain\Loyalty\Repositories\LoyaltyRepositoryInterface;
use PDO;
use Throwable;

/**
 * PdoLoyaltyRepository
 *
 * Implementación PDO para consultar las métricas del programa de fidelidad
 * y gestionar los niveles (tiers) directamente desde MySQL usando índices cubiertos.
 *
 * Skill 1: Tipado estricto.
 * Skill 10: Prepared Statements con bindValue obligatorio.
 * Skill 12: Agregaciones SQL directas sin N+1.
 */
final class PdoLoyaltyRepository implements LoyaltyRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    /**
     * {@inheritDoc}
     */
    public function getClientLoyaltyMetrics(int $clientProfileId): array
    {
        $sql = "
            SELECT
                COUNT(a.appointment_id)         AS completed_visits,
                COALESCE(SUM(a.final_price), 0) AS total_spent,
                CONCAT(u.first_name, ' ', u.last_name) AS client_name
            FROM user u
            LEFT JOIN appointment a ON a.client_profile_id = u.user_id
            LEFT JOIN appointment_status st ON a.status_id = st.status_id
                                   AND st.status_code = 'COMPLETED'
            WHERE u.user_id = :clientId
            GROUP BY u.user_id, u.first_name, u.last_name
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':clientId', $clientProfileId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return [
                'completed_visits' => 0,
                'total_spent'      => 0.0,
                'client_name'      => 'Cliente Carolina Mora',
            ];
        }

        return [
            'completed_visits' => (int) $row['completed_visits'],
            'total_spent'      => (float) $row['total_spent'],
            'client_name'      => trim((string) $row['client_name']) ?: 'Cliente Carolina Mora',
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function getCompletedVisitsHistory(int $clientProfileId, int $limit = 5): array
    {
        $sql = "
            SELECT
                a.appointment_id,
                s.name AS service_name,
                a.scheduled_timestamp,
                a.final_price
            FROM appointment a
            INNER JOIN appointment_status st ON a.status_id = st.status_id
            INNER JOIN service s ON s.service_id = a.service_id
            WHERE a.client_profile_id = :clientId
              AND st.status_code = 'COMPLETED'
            ORDER BY a.scheduled_timestamp DESC
            LIMIT :lim
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':clientId', $clientProfileId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $history = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $price = (float) $row['final_price'];
            $history[] = [
                'appointment_id'      => (int) $row['appointment_id'],
                'service_name'        => (string) $row['service_name'],
                'scheduled_timestamp' => (string) $row['scheduled_timestamp'],
                'final_price'         => $price,
                'points_earned'       => (int) floor($price / 1000.0),
            ];
        }

        return $history;
    }

    /**
     * {@inheritDoc}
     */
    public function getAllActiveTiers(): array
    {
        try {
            $sql = "SELECT * FROM loyalty_tier WHERE is_active = 1 ORDER BY min_visits ASC";
            $stmt = $this->pdo->query($sql);
            if ($stmt === false) {
                return LoyaltyTier::defaultTiers();
            }

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (empty($rows)) {
                return LoyaltyTier::defaultTiers();
            }

            return array_map(static fn(array $row) => LoyaltyTier::fromDbRow($row), $rows);
        } catch (Throwable) {
            return LoyaltyTier::defaultTiers();
        }
    }

    /**
     * {@inheritDoc}
     */
    public function getAllTiers(): array
    {
        try {
            $sql = "SELECT * FROM loyalty_tier ORDER BY min_visits ASC";
            $stmt = $this->pdo->query($sql);
            if ($stmt === false) {
                return LoyaltyTier::defaultTiers();
            }

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (empty($rows)) {
                return LoyaltyTier::defaultTiers();
            }

            return array_map(static fn(array $row) => LoyaltyTier::fromDbRow($row), $rows);
        } catch (Throwable) {
            return LoyaltyTier::defaultTiers();
        }
    }

    /**
     * {@inheritDoc}
     */
    public function findTierById(int $tierId): ?LoyaltyTier
    {
        try {
            $sql = "SELECT * FROM loyalty_tier WHERE tier_id = :id LIMIT 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':id', $tierId, PDO::PARAM_INT);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row === false) {
                return null;
            }

            return LoyaltyTier::fromDbRow($row);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function findTierByCode(string $code): ?LoyaltyTier
    {
        try {
            $sql = "SELECT * FROM loyalty_tier WHERE code = :code LIMIT 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':code', strtoupper(trim($code)), PDO::PARAM_STR);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row === false) {
                return null;
            }

            return LoyaltyTier::fromDbRow($row);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function createTier(array $data): int
    {
        $sql = "
            INSERT INTO loyalty_tier
                (code, name, icon, min_visits, discount_percentage, badge_class, gradient, benefits, is_active)
            VALUES
                (:code, :name, :icon, :min_visits, :discount_percentage, :badge_class, :gradient, :benefits, :is_active)
        ";

        $benefits = $data['benefits'] ?? [];
        if (is_array($benefits) || is_object($benefits)) {
            $benefitsJson = json_encode($benefits, JSON_UNESCAPED_UNICODE);
        } else {
            $benefitsJson = (string)$benefits;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':code', (string)($data['code'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':name', (string)($data['name'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':icon', (string)($data['icon'] ?? '🥉'), PDO::PARAM_STR);
        $stmt->bindValue(':min_visits', (int)($data['min_visits'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':discount_percentage', (int)($data['discount_percentage'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':badge_class', (string)($data['badge_class'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':gradient', (string)($data['gradient'] ?? ''), PDO::PARAM_STR);
        $stmt->bindValue(':benefits', $benefitsJson !== false ? $benefitsJson : '[]', PDO::PARAM_STR);
        $stmt->bindValue(':is_active', (int)(bool)($data['is_active'] ?? true), PDO::PARAM_INT);

        $stmt->execute();

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * {@inheritDoc}
     */
    public function updateTier(int $tierId, array $data): bool
    {
        $allowedFields = [
            'name',
            'icon',
            'min_visits',
            'discount_percentage',
            'badge_class',
            'gradient',
            'benefits',
            'is_active',
        ];

        $setClauses = [];
        $params = [':tierId' => $tierId];

        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $placeholder = ':' . $field;
                $setClauses[] = "{$field} = {$placeholder}";

                $val = $data[$field];
                if ($field === 'benefits' && (is_array($val) || is_object($val))) {
                    $val = json_encode($val, JSON_UNESCAPED_UNICODE);
                } elseif ($field === 'min_visits' || $field === 'discount_percentage') {
                    $val = (int)$val;
                } elseif ($field === 'is_active') {
                    $val = (int)(bool)$val;
                }

                $params[$placeholder] = $val;
            }
        }

        if (empty($setClauses)) {
            return false;
        }

        $sql = "UPDATE loyalty_tier SET " . implode(', ', $setClauses) . " WHERE tier_id = :tierId";
        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $param => $value) {
            if (is_int($value)) {
                $stmt->bindValue($param, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($param, (string)$value, PDO::PARAM_STR);
            }
        }

        return $stmt->execute();
    }
}
