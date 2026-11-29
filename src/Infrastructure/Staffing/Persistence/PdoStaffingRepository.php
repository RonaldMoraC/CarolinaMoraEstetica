<?php

declare(strict_types=1);

namespace App\Infrastructure\Staffing\Persistence;

use App\Domain\Staffing\Entities\WorkSchedule;
use App\Domain\Staffing\Entities\ScheduleException;
use App\Domain\Staffing\Repositories\StaffingRepositoryInterface;
use DateTimeImmutable;
use PDO;
use Throwable;

/**
 * PdoStaffingRepository
 *
 * Implementación PDO para la gestión de mallas horarias, excepciones de agenda,
 * perfiles profesionales y vinculación de servicios certificados.
 *
 * Skill 1: Tipado estricto.
 * Skill 2: Concurrencia transaccional defensiva con ROLLBACK.
 * Skill 10: Prepared Statements con bindValue obligatorio.
 * Skill 12: Consultas directas sin N+1.
 */
final class PdoStaffingRepository implements StaffingRepositoryInterface
{
    public function __construct(
        private readonly PDO $db
    ) {}

    public function saveSchedule(WorkSchedule $schedule): void
    {
        $sql = "INSERT INTO work_schedule
                (branch_id, professional_profile_id, day_of_week, start_time, end_time, lunch_start_time, lunch_end_time)
                VALUES (:branch_id, :prof_id, :day, :start, :end, :lunch_start, :lunch_end)
                ON DUPLICATE KEY UPDATE
                start_time = VALUES(start_time),
                end_time = VALUES(end_time),
                lunch_start_time = VALUES(lunch_start_time),
                lunch_end_time = VALUES(lunch_end_time)";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':branch_id', $schedule->getBranchId(), PDO::PARAM_INT);
        $stmt->bindValue(':prof_id', $schedule->getProfessionalId(), PDO::PARAM_INT);
        $stmt->bindValue(':day', $schedule->getDayOfWeek(), PDO::PARAM_INT);
        $stmt->bindValue(':start', $schedule->getStartTime());
        $stmt->bindValue(':end', $schedule->getEndTime());
        $stmt->bindValue(':lunch_start', $schedule->getLunchStartTime());
        $stmt->bindValue(':lunch_end', $schedule->getLunchEndTime());
        $stmt->execute();
    }

    public function saveWorkSchedule(WorkSchedule $schedule): void
    {
        $this->saveSchedule($schedule);
    }

    public function deleteWorkSchedules(int $professionalId, int $branchId): void
    {
        $stmt = $this->db->prepare(
            "DELETE FROM work_schedule WHERE professional_profile_id = :prof_id AND branch_id = :branch_id"
        );
        $stmt->bindValue(':prof_id', $professionalId, PDO::PARAM_INT);
        $stmt->bindValue(':branch_id', $branchId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function saveException(ScheduleException $exception): void
    {
        $sql = "INSERT INTO schedule_exception
                (professional_profile_id, start_datetime, end_datetime, reason)
                VALUES (:prof_id, :start, :end, :reason)";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':prof_id', $exception->getProfessionalId(), PDO::PARAM_INT);
        $stmt->bindValue(':start', $exception->getTimeRange()->getStart()->format('Y-m-d H:i:s'));
        $stmt->bindValue(':end', $exception->getTimeRange()->getEnd()->format('Y-m-d H:i:s'));
        $stmt->bindValue(':reason', $exception->getBlockingReason());
        $stmt->execute();
    }

    public function saveScheduleException(ScheduleException $exception): void
    {
        $this->saveException($exception);
    }

    public function findExceptionsByProfessional(int $professionalId): array
    {
        $sql = "SELECT schedule_exception_id, professional_profile_id, start_datetime, end_datetime, reason
                FROM schedule_exception
                WHERE professional_profile_id = :prof_id
                ORDER BY start_datetime ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':prof_id', $professionalId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function deleteExceptionById(int $exceptionId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM schedule_exception WHERE schedule_exception_id = :id");
        $stmt->bindValue(':id', $exceptionId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function findProfessionalProfileById(int $professionalId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT professional_profile_id, operational_status
             FROM professional_profile
             WHERE professional_profile_id = :profId"
        );
        $stmt->bindValue(':profId', $professionalId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : null;
    }

    public function findSchedulesByProfessional(int $professionalId, int $branchId): array
    {
        $sql = "SELECT * FROM work_schedule
                WHERE professional_profile_id = :prof_id AND branch_id = :branch_id";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':prof_id', $professionalId, PDO::PARAM_INT);
        $stmt->bindValue(':branch_id', $branchId, PDO::PARAM_INT);
        $stmt->execute();

        $results = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = new WorkSchedule(
                (int)$row['professional_profile_id'],
                (int)$row['branch_id'],
                (int)$row['day_of_week'],
                $row['start_time'],
                $row['end_time'],
                $row['lunch_start_time'],
                $row['lunch_end_time'],
                (int)$row['work_schedule_id']
            );
        }
        return $results;
    }

    public function findExceptions(int $professionalId, DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $sql = "SELECT exception_id AS schedule_exception_id,
                       professional_profile_id,
                       start_timestamp AS start_datetime,
                       end_timestamp AS end_datetime,
                       blocking_reason AS reason,
                       is_full_day_block
                FROM schedule_exception
                WHERE professional_profile_id = :prof_id
                AND start_timestamp < :end_date
                AND end_timestamp > :start_date";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':prof_id', $professionalId, PDO::PARAM_INT);
        $stmt->bindValue(':start_date', $start->format('Y-m-d H:i:s'));
        $stmt->bindValue(':end_date', $end->format('Y-m-d H:i:s'));
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function lockProfessionalWorkSchedule(int $professionalId, int $branchId, int $dayOfWeek): ?array
    {
        $sql = "SELECT * FROM work_schedule 
                WHERE professional_profile_id = :prof_id 
                  AND branch_id = :branch_id 
                  AND day_of_week = :day
                FOR UPDATE";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':prof_id', $professionalId, PDO::PARAM_INT);
        $stmt->bindValue(':branch_id', $branchId, PDO::PARAM_INT);
        $stmt->bindValue(':day', $dayOfWeek, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    public function getExceptionsInTimeRange(int $professionalId, string $startTimestamp, string $endTimestamp): array
    {
        $sql = "SELECT exception_id AS schedule_exception_id,
                       professional_profile_id,
                       start_timestamp AS start_datetime,
                       end_timestamp AS end_datetime,
                       blocking_reason AS reason,
                       is_full_day_block
                FROM schedule_exception
                WHERE professional_profile_id = :prof_id
                  AND start_timestamp < :end_ts
                  AND end_timestamp > :start_ts";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':prof_id', $professionalId, PDO::PARAM_INT);
        $stmt->bindValue(':start_ts', $startTimestamp, PDO::PARAM_STR);
        $stmt->bindValue(':end_ts', $endTimestamp, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * {@inheritDoc}
     */
    public function findAllProfessionals(): array
    {
        $sql = "
            SELECT 
                pp.professional_profile_id,
                u.first_name,
                u.last_name,
                u.email,
                pp.public_biography,
                pp.portfolio_photo_url,
                pp.operational_status
            FROM professional_profile pp
            INNER JOIN user u ON u.user_id = pp.professional_profile_id
            WHERE pp.operational_status = 'ACTIVE'
            ORDER BY u.first_name ASC, u.last_name ASC
        ";

        $stmt = $this->db->query($sql);
        if ($stmt === false) {
            return [];
        }

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(static fn(array $r) => [
            'professional_profile_id' => (int) $r['professional_profile_id'],
            'first_name'              => (string) $r['first_name'],
            'last_name'               => (string) $r['last_name'],
            'display_name'            => trim("{$r['first_name']} {$r['last_name']}"),
            'email'                   => (string) $r['email'],
            'public_biography'        => $r['public_biography'] !== null ? (string) $r['public_biography'] : null,
            'portfolio_photo_url'     => $r['portfolio_photo_url'] !== null ? (string) $r['portfolio_photo_url'] : null,
            'operational_status'      => (string) $r['operational_status'],
        ], $rows);
    }

    /**
     * {@inheritDoc}
     */
    public function findProfessionalsByService(int $serviceId): array
    {
        $sql = "
            SELECT 
                pp.professional_profile_id,
                u.first_name,
                u.last_name,
                u.email,
                pp.public_biography,
                pp.portfolio_photo_url,
                pp.operational_status
            FROM professional_service ps
            INNER JOIN professional_profile pp ON pp.professional_profile_id = ps.professional_profile_id
            INNER JOIN user u ON u.user_id = pp.professional_profile_id
            WHERE ps.service_id = :serviceId
              AND pp.operational_status = 'ACTIVE'
            ORDER BY u.first_name ASC, u.last_name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':serviceId', $serviceId, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(static fn(array $r) => [
            'professional_profile_id' => (int) $r['professional_profile_id'],
            'first_name'              => (string) $r['first_name'],
            'last_name'               => (string) $r['last_name'],
            'display_name'            => trim("{$r['first_name']} {$r['last_name']}"),
            'email'                   => (string) $r['email'],
            'public_biography'        => $r['public_biography'] !== null ? (string) $r['public_biography'] : null,
            'portfolio_photo_url'     => $r['portfolio_photo_url'] !== null ? (string) $r['portfolio_photo_url'] : null,
            'operational_status'      => (string) $r['operational_status'],
        ], $rows);
    }

    /**
     * {@inheritDoc}
     */
    public function getProfessionalServices(int $professionalId): array
    {
        $sql = "
            SELECT ps.service_id, s.name, s.base_price, s.duration_minutes
            FROM professional_service ps
            INNER JOIN service s ON s.service_id = ps.service_id
            WHERE ps.professional_profile_id = :profId
            ORDER BY s.name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':profId', $professionalId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * {@inheritDoc}
     */
    public function syncProfessionalServices(int $professionalId, array $serviceIds): bool
    {
        $this->db->beginTransaction();
        try {
            // Eliminar asignaciones anteriores
            $delSql = "DELETE FROM professional_service WHERE professional_profile_id = :profId";
            $delStmt = $this->db->prepare($delSql);
            $delStmt->bindValue(':profId', $professionalId, PDO::PARAM_INT);
            $delStmt->execute();

            // Insertar nuevas
            if (!empty($serviceIds)) {
                $insSql = "INSERT INTO professional_service (professional_profile_id, service_id, internal_certification_date) 
                           VALUES (:profId, :srvId, CURRENT_DATE())";
                $insStmt = $this->db->prepare($insSql);
                foreach ($serviceIds as $srvId) {
                    $insStmt->bindValue(':profId', $professionalId, PDO::PARAM_INT);
                    $insStmt->bindValue(':srvId', (int) $srvId, PDO::PARAM_INT);
                    $insStmt->execute();
                }
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function upsertProfessionalProfile(int $professionalId): void
    {
        $sql = "INSERT INTO professional_profile (professional_profile_id, operational_status)
                VALUES (:profId, 'ACTIVE')
                ON DUPLICATE KEY UPDATE operational_status = operational_status";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':profId', $professionalId, PDO::PARAM_INT);
        $stmt->execute();
    }
}
