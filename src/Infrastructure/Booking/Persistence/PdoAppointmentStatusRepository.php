<?php declare(strict_types=1);

namespace App\Infrastructure\Booking\Persistence;

use App\Domain\Booking\Repositories\AppointmentStatusRepositoryInterface;
use App\Domain\Booking\Entities\AppointmentStatus;
use PDO;
use PDOException;

/**
 * PdoAppointmentStatusRepository — Implementación del catálogo de estados
 *
 * Persiste y recupera estados de cita desde la tabla appointment_status.
 * Implementa validación de transiciones basada en metadatos del catálogo.
 */
final class PdoAppointmentStatusRepository implements AppointmentStatusRepositoryInterface
{
    private PDO $pdo;
    /** @var AppointmentStatus[] */
    private array $cache = [];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @inheritDoc
     */
    public function findAllActive(): array
    {
        if (!empty($this->cache)) {
            return $this->cache;
        }

        $sql = "SELECT status_id, status_code, label, description, color_hex, display_order,
                       blocks_schedule, is_final_state, is_active
                FROM appointment_status
                WHERE is_active = 1
                ORDER BY display_order ASC";

        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->cache = array_map([$this, 'hydrate'], $rows);
        return $this->cache;
    }

    /**
     * @inheritDoc
     */
    public function findById(int $statusId): ?AppointmentStatus
    {
        $all = $this->findAllActive();
        foreach ($all as $status) {
            if ($status->getStatusId() === $statusId) {
                return $status;
            }
        }
        return null;
    }

    /**
     * @inheritDoc
     */
    public function findByCode(string $statusCode): ?AppointmentStatus
    {
        $all = $this->findAllActive();
        foreach ($all as $status) {
            if ($status->getStatusCode() === $statusCode) {
                return $status;
            }
        }
        return null;
    }

    /**
     * @inheritDoc
     */
    public function getDefaultStatus(): AppointmentStatus
    {
        $status = $this->findByCode('PENDING');
        if ($status === null) {
            throw new \RuntimeException('Estado por defecto PENDING no encontrado en catálogo.');
        }
        return $status;
    }

    /**
     * @inheritDoc
     */
    public function isValidTransition(string $fromCode, string $toCode): bool
    {
        // Mismo estado = válido (no-op)
        if ($fromCode === $toCode) {
            return true;
        }

        $fromStatus = $this->findByCode($fromCode);
        $toStatus = $this->findByCode($toCode);

        if ($fromStatus === null || $toStatus === null) {
            return false;
        }

        // No se puede transicionar desde un estado final
        if ($fromStatus->getIsFinalState()) {
            return false;
        }

        // El estado destino debe estar activo
        if (!$toStatus->getIsActive()) {
            return false;
        }

        // Reglas de transición explícitas basadas en la máquina de estados del dominio:
        // PENDING → CONFIRMED, CANCELLED
        // CONFIRMED → IN_PROGRESS, CANCELLED, NOSHOW
        // IN_PROGRESS → COMPLETED
        // COMPLETED → (ninguno - estado final)
        // CANCELLED → (ninguno - estado final)
        // NOSHOW → (ninguno - estado final)
        // RESCHEDULED → PENDING, CONFIRMED, CANCELLED (vuelve al flujo)

        $validTransitions = [
            'PENDING'      => ['CONFIRMED', 'CHECKED_IN', 'IN_PROGRESS', 'CANCELLED', 'RESCHEDULED'],
            'CONFIRMED'    => ['CHECKED_IN', 'IN_PROGRESS', 'CANCELLED', 'NOSHOW', 'RESCHEDULED'],
            'CHECKED_IN'   => ['IN_PROGRESS', 'CANCELLED', 'NOSHOW'],
            'IN_PROGRESS'  => ['COMPLETED'],
            'COMPLETED'    => [],
            'CANCELLED'    => [],
            'NOSHOW'       => [],
            'RESCHEDULED'  => ['PENDING', 'CONFIRMED', 'CANCELLED'],
        ];

        $allowed = $validTransitions[$fromCode] ?? [];

        return in_array($toCode, $allowed, true);
    }

    /**
     * @inheritDoc
     */
    public function getValidFromStates(string $toCode): array
    {
        $all = $this->findAllActive();
        $valid = [];

        foreach ($all as $status) {
            if ($this->isValidTransition($status->getStatusCode(), $toCode)) {
                $valid[] = $status->getStatusCode();
            }
        }

        return $valid;
    }

    /**
     * @inheritDoc
     */
    public function getValidToStates(string $fromCode): array
    {
        $all = $this->findAllActive();
        $valid = [];

        foreach ($all as $status) {
            if ($this->isValidTransition($fromCode, $status->getStatusCode())) {
                $valid[] = $status->getStatusCode();
            }
        }

        return $valid;
    }

    /**
     * Hidrata una fila de BD a entidad AppointmentStatus.
     */
    private function hydrate(array $row): AppointmentStatus
    {
        return new AppointmentStatus(
            (int) $row['status_id'],
            (string) $row['status_code'],
            (string) $row['label'],
            $row['description'] !== null ? (string) $row['description'] : null,
            (string) $row['color_hex'],
            (int) $row['display_order'],
            (bool) $row['blocks_schedule'],
            (bool) $row['is_final_state'],
            (bool) $row['is_active']
        );
    }
}