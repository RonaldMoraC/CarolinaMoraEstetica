<?php
declare(strict_types=1);

namespace App\Infrastructure\Clinical\Persistence;

use App\Domain\Clinical\Entities\ClinicalHistory;
use App\Domain\Clinical\Repositories\ClinicalHistoryRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;
use PDO;

/**
 * Implementación PDO de ClinicalHistoryRepositoryInterface.
 *
 * Maneja persistencia de historias clínicas con JSON para fotos_antes_despues.
 * Usa transacciones y SELECT FOR UPDATE NOWAIT para concurrencia (Skill 2).
 */
class PdoClinicalHistoryRepository implements ClinicalHistoryRepositoryInterface
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function findById(int $clinicalHistoryId): ?ClinicalHistory
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM clinical_history WHERE clinical_history_id = ?'
        );
        $stmt->execute([$clinicalHistoryId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return ClinicalHistory::fromArray($row);
    }

    public function findByAppointmentId(int $appointmentId): ?ClinicalHistory
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM clinical_history WHERE appointment_id = ?'
        );
        $stmt->execute([$appointmentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return ClinicalHistory::fromArray($row);
    }

    /**
     * Busca una historia clínica con bloqueo FOR UPDATE NOWAIT.
     *
     * @throws DomainException Si la fila está bloqueada por otra transacción
     */
    public function findByAppointmentIdForUpdate(int $appointmentId): ?ClinicalHistory
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM clinical_history WHERE appointment_id = ? FOR UPDATE NOWAIT'
        );
        $stmt->execute([$appointmentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return ClinicalHistory::fromArray($row);
    }

    public function save(ClinicalHistory $clinicalHistory): int
    {
        $data = $clinicalHistory->toArray();

        $stmt = $this->pdo->prepare(
            'INSERT INTO clinical_history (
                appointment_id, anamnesis, hallazgos, diagnostico, plan_tratamiento, evolucion,
                fotos_antes_despues, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $data['appointment_id'],
            $data['anamnesis'],
            $data['hallazgos'],
            $data['diagnostico'],
            $data['plan_tratamiento'],
            $data['evolucion'],
            $data['fotos_antes_despues'],
            $data['created_at'],
            $data['updated_at'],
        ]);

        $id = (int) $this->pdo->lastInsertId();
        $clinicalHistory->setClinicalHistoryId($id);

        return $id;
    }

    public function update(ClinicalHistory $clinicalHistory): bool
    {
        $data = $clinicalHistory->toArray();

        $stmt = $this->pdo->prepare(
            'UPDATE clinical_history SET
                anamnesis = ?, hallazgos = ?, diagnostico = ?, plan_tratamiento = ?,
                evolucion = ?, fotos_antes_despues = ?, updated_at = ?
            WHERE clinical_history_id = ?'
        );

        $result = $stmt->execute([
            $data['anamnesis'],
            $data['hallazgos'],
            $data['diagnostico'],
            $data['plan_tratamiento'],
            $data['evolucion'],
            $data['fotos_antes_despues'],
            $data['updated_at'],
            $data['clinical_history_id'],
        ]);

        return $result;
    }

    public function delete(int $clinicalHistoryId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM clinical_history WHERE clinical_history_id = ?'
        );
        $stmt->execute([$clinicalHistoryId]);

        return $stmt->rowCount() > 0;
    }
}