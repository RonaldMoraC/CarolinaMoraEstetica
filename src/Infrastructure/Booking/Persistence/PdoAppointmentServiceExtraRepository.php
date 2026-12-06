<?php
declare(strict_types=1);

namespace App\Infrastructure\Booking\Persistence;

use App\Domain\Booking\Entities\AppointmentServiceExtra;
use App\Domain\Booking\Repositories\AppointmentServiceExtraRepositoryInterface;
use App\Domain\Shared\ValueObjects\Money;
use PDO;

/**
 * Implementación PDO de AppointmentServiceExtraRepositoryInterface.
 *
 * Maneja persistencia de servicios extra durante citas IN_PROGRESS
 * con máquina de estados: PENDING → IN_PROGRESS → COMPLETED / CANCELLED.
 */
class PdoAppointmentServiceExtraRepository implements AppointmentServiceExtraRepositoryInterface
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function findById(int $appointmentServiceExtraId): ?AppointmentServiceExtra
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM appointment_service_extra WHERE appointment_service_extra_id = ?'
        );
        $stmt->execute([$appointmentServiceExtraId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return AppointmentServiceExtra::fromArray($row);
    }

    public function findByAppointmentId(int $appointmentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM appointment_service_extra WHERE appointment_id = ? ORDER BY created_at ASC'
        );
        $stmt->execute([$appointmentId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $services = [];
        foreach ($rows as $row) {
            $services[] = AppointmentServiceExtra::fromArray($row);
        }

        return $services;
    }

    public function findByAppointmentAndStatus(int $appointmentId, string $status): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM appointment_service_extra WHERE appointment_id = ? AND status = ? ORDER BY created_at ASC'
        );
        $stmt->execute([$appointmentId, strtoupper($status)]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $services = [];
        foreach ($rows as $row) {
            $services[] = AppointmentServiceExtra::fromArray($row);
        }

        return $services;
    }

    public function findByProfessionalId(int $professionalProfileId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM appointment_service_extra WHERE professional_profile_id = ? ORDER BY created_at DESC'
        );
        $stmt->execute([$professionalProfileId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $services = [];
        foreach ($rows as $row) {
            $services[] = AppointmentServiceExtra::fromArray($row);
        }

        return $services;
    }

    public function findByServiceId(int $serviceId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM appointment_service_extra WHERE service_id = ? ORDER BY created_at DESC'
        );
        $stmt->execute([$serviceId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $services = [];
        foreach ($rows as $row) {
            $services[] = AppointmentServiceExtra::fromArray($row);
        }

        return $services;
    }

    public function save(AppointmentServiceExtra $serviceExtra): int
    {
        $data = $serviceExtra->toArray();

        $stmt = $this->pdo->prepare(
            'INSERT INTO appointment_service_extra (
                appointment_id, service_id, professional_profile_id, status,
                unit_price, discount_amount, tax_rate, tax_amount, line_total,
                notes, started_at, completed_at, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $data['appointment_id'],
            $data['service_id'],
            $data['professional_profile_id'],
            $data['status'],
            $data['unit_price'],
            $data['discount_amount'],
            $data['tax_rate'],
            $data['tax_amount'],
            $data['line_total'],
            $data['notes'],
            $data['started_at'],
            $data['completed_at'],
            $data['created_at'],
            $data['updated_at'],
        ]);

        $id = (int) $this->pdo->lastInsertId();
        $serviceExtra->setAppointmentServiceExtraId($id);

        return $id;
    }

    public function saveBatch(array $services): array
    {
        $ids = [];

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO appointment_service_extra (
                    appointment_id, service_id, professional_profile_id, status,
                    unit_price, discount_amount, tax_rate, tax_amount, line_total,
                    notes, started_at, completed_at, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );

            foreach ($services as $service) {
                $data = $service->toArray();

                $stmt->execute([
                    $data['appointment_id'],
                    $data['service_id'],
                    $data['professional_profile_id'],
                    $data['status'],
                    $data['unit_price'],
                    $data['discount_amount'],
                    $data['tax_rate'],
                    $data['tax_amount'],
                    $data['line_total'],
                    $data['notes'],
                    $data['started_at'],
                    $data['completed_at'],
                    $data['created_at'],
                    $data['updated_at'],
                ]);

                $ids[] = (int) $this->pdo->lastInsertId();
            }

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $ids;
    }

    public function update(AppointmentServiceExtra $serviceExtra): bool
    {
        $data = $serviceExtra->toArray();

        $stmt = $this->pdo->prepare(
            'UPDATE appointment_service_extra SET
                status = ?, unit_price = ?, discount_amount = ?, tax_rate = ?,
                tax_amount = ?, line_total = ?, notes = ?, started_at = ?,
                completed_at = ?, updated_at = ?
            WHERE appointment_service_extra_id = ?'
        );

        $result = $stmt->execute([
            $data['status'],
            $data['unit_price'],
            $data['discount_amount'],
            $data['tax_rate'],
            $data['tax_amount'],
            $data['line_total'],
            $data['notes'],
            $data['started_at'],
            $data['completed_at'],
            $data['updated_at'],
            $data['appointment_service_extra_id'],
        ]);

        return $result;
    }

    public function deleteByAppointmentId(int $appointmentId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM appointment_service_extra WHERE appointment_id = ?'
        );
        $stmt->execute([$appointmentId]);

        return $stmt->rowCount() > 0;
    }
}