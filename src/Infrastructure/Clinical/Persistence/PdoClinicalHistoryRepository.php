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

        return ClinicalHistory::fromArray($this->mapDbRowToEntityArray($row));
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

        return ClinicalHistory::fromArray($this->mapDbRowToEntityArray($row));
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

        return ClinicalHistory::fromArray($this->mapDbRowToEntityArray($row));
    }

    public function save(ClinicalHistory $clinicalHistory): int
    {
        $data = $clinicalHistory->toArray();

        // Resolver client_profile_id y professional_profile_id desde la cita (FKs NOT NULL)
        $apptStmt = $this->pdo->prepare(
            'SELECT client_profile_id, professional_profile_id FROM appointment WHERE appointment_id = ? LIMIT 1'
        );
        $apptStmt->execute([$data['appointment_id']]);
        $apptRow = $apptStmt->fetch(PDO::FETCH_ASSOC);
        if ($apptRow === false) {
            throw new DomainException('La cita asociada no existe.', 'PdoClinicalHistoryRepository');
        }

        $diagnostico = $data['diagnostico'] ?? $data['hallazgos'] ?? null;
        if (!empty($data['hallazgos']) && !empty($data['diagnostico']) && $data['hallazgos'] !== $data['diagnostico']) {
            $diagnostico = $data['diagnostico'] . "\n" . $data['hallazgos'];
        }
        $tratamientoPlan = $data['plan_tratamiento'] ?? null;
        $evolucion = $data['evolucion'] ?? null;

        $stmt = $this->pdo->prepare(
            'INSERT INTO clinical_history (
                appointment_id, client_profile_id, professional_profile_id,
                anamnesis, diagnostico, tratamiento_plan, observaciones_evolucion,
                fotos_antes_despues, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $data['appointment_id'],
            (int) $apptRow['client_profile_id'],
            (int) $apptRow['professional_profile_id'],
            $data['anamnesis'],
            $diagnostico,
            $tratamientoPlan,
            $evolucion,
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

        $diagnostico = $data['diagnostico'] ?? $data['hallazgos'] ?? null;
        if (!empty($data['hallazgos']) && !empty($data['diagnostico']) && $data['hallazgos'] !== $data['diagnostico']) {
            $diagnostico = $data['diagnostico'] . "\n" . $data['hallazgos'];
        }

        $stmt = $this->pdo->prepare(
            'UPDATE clinical_history SET
                anamnesis = ?, diagnostico = ?, tratamiento_plan = ?,
                observaciones_evolucion = ?, fotos_antes_despues = ?, updated_at = ?
            WHERE clinical_history_id = ?'
        );

        return $stmt->execute([
            $data['anamnesis'],
            $diagnostico,
            $data['plan_tratamiento'],
            $data['evolucion'],
            $data['fotos_antes_despues'],
            $data['updated_at'],
            $data['clinical_history_id'],
        ]);
    }

    /**
     * Mapea columnas físicas de `clinical_history` al formato esperado por ClinicalHistory::fromArray().
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function mapDbRowToEntityArray(array $row): array
    {
        return [
            'clinical_history_id' => $row['clinical_history_id'],
            'appointment_id'      => $row['appointment_id'],
            'anamnesis'           => $row['anamnesis'] ?? null,
            'hallazgos'           => $row['diagnostico'] ?? null,
            'diagnostico'         => $row['diagnostico'] ?? null,
            'plan_tratamiento'    => $row['tratamiento_plan'] ?? null,
            'evolucion'           => $row['observaciones_evolucion'] ?? null,
            'fotos_antes_despues' => $row['fotos_antes_despues'] ?? '[]',
            'created_at'          => $row['created_at'],
            'updated_at'          => $row['updated_at'],
        ];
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