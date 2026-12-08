<?php declare(strict_types=1);

namespace App\Infrastructure\Booking\Persistence;

use App\Domain\Booking\Repositories\AppointmentRepositoryInterface;
use App\Domain\Booking\Entities\Appointment;
use App\Domain\Booking\Repositories\AppointmentStatusRepositoryInterface;
use App\Infrastructure\Shared\Errors\Exceptions\ConflictException;
use App\Domain\Shared\Exceptions\DomainException;
use DateTimeImmutable;
use PDO;
use PDOException;

/**
 * PdoAppointmentRepository — Implementación de Infraestructura
 *
 * Persiste y recupera citas contra MySQL usando PDO con sentencias preparadas.
 * Usa el catálogo appointment_status para transiciones de estado validadas dinámicamente.
 */
final class PdoAppointmentRepository implements AppointmentRepositoryInterface
{
    private PDO $pdo;
    private AppointmentStatusRepositoryInterface $statusRepo;

    public function __construct(PDO $pdo, AppointmentStatusRepositoryInterface $statusRepo)
    {
        $this->pdo = $pdo;
        $this->statusRepo = $statusRepo;
    }

    /**
     * @inheritDoc
     */
    public function findById(int $appointmentId): ?Appointment
    {
        $sql = "SELECT a.*, ast.status_code, ast.label AS status_label, ast.color_hex, ast.blocks_schedule, ast.is_final_state
                FROM appointment a
                JOIN appointment_status ast ON ast.status_id = a.status_id
                WHERE a.appointment_id = :id LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $appointmentId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        $appointment = $this->hydrate($row);

        // Cargar servicios asociados desde appointment_service
        $services = $this->findServicesByAppointmentId($appointmentId);
        if (!empty($services)) {
            $servicesData = [];
            foreach ($services as $svc) {
                $servicesData[] = [
                    'service_id' => $svc['service_id'],
                    'service_order' => $svc['service_order'],
                    'base_price' => (float) $svc['base_price'],
                    'duration_minutes' => (int) $svc['duration_minutes'],
                    'cleanup_margin_minutes' => (int) $svc['cleanup_margin_minutes'],
                ];
            }
            $appointment->setServices($servicesData);
        }

        return $appointment;
    }

    /**
     * @inheritDoc
     */
    public function findByIdForUpdate(int $appointmentId): ?Appointment
    {
        $sql = "SELECT a.*, ast.status_code, ast.label AS status_label, ast.color_hex, ast.blocks_schedule, ast.is_final_state
                FROM appointment a
                JOIN appointment_status ast ON ast.status_id = a.status_id
                WHERE a.appointment_id = :id
                LIMIT 1
                FOR UPDATE";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $appointmentId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        $appointment = $this->hydrate($row);
        $services = $this->findServicesByAppointmentId($appointmentId);
        if (!empty($services)) {
            $servicesData = [];
            foreach ($services as $svc) {
                $servicesData[] = [
                    'service_id' => (int) $svc['service_id'],
                    'service_order' => (int) $svc['service_order'],
                    'base_price' => (float) $svc['base_price'],
                    'duration_minutes' => (int) $svc['duration_minutes'],
                    'cleanup_margin_minutes' => (int) $svc['cleanup_margin_minutes'],
                ];
            }
            $appointment->setServices($servicesData);
        }

        return $appointment;
    }

    /**
     * @inheritDoc
     */
    public function findByClientId(int $clientProfileId): array
    {
        $sql = "SELECT a.*, ast.status_code, ast.label AS status_label, ast.color_hex, ast.blocks_schedule, ast.is_final_state,
                       s.name AS service_name, s.base_price AS service_price,
                       s.duration_minutes, sc.name AS category_name,
                       pp.public_biography,
                       TRIM(CONCAT_WS(' ', u_prof.first_name, u_prof.last_name)) AS professional_name,
                       b.branch_name,
                       sr.rating_id, sr.score AS rating_score, sr.comments AS rating_comments,
                       (SELECT ah.change_reason FROM appointment_history ah
                        WHERE ah.appointment_id = a.appointment_id AND ah.new_status_id = 7
                        ORDER BY ah.history_id DESC LIMIT 1) AS history_cancel_reason
                FROM appointment a
                JOIN appointment_status ast ON ast.status_id = a.status_id
                LEFT JOIN service s ON s.service_id = a.service_id
                LEFT JOIN service_category sc ON sc.category_id = s.category_id
                LEFT JOIN professional_profile pp ON pp.professional_profile_id = a.professional_profile_id
                LEFT JOIN user u_prof ON (u_prof.user_id = pp.professional_profile_id OR u_prof.user_id = a.professional_profile_id)
                LEFT JOIN branch b ON b.branch_id = a.branch_id
                LEFT JOIN service_rating sr ON sr.appointment_id = a.appointment_id
                WHERE a.client_profile_id = :clientId
                ORDER BY a.scheduled_timestamp DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':clientId', $clientProfileId, PDO::PARAM_INT);
        $stmt->execute();

        $appointments = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $appointments[] = $this->hydrateToArray($row);
        }

        return $appointments;
    }

    /**
     * @inheritDoc
     */
    public function hasConflictingAppointment(int $professionalId, string $startTimestamp, string $endTimestamp): bool
    {
        // Obtener status_ids que bloquean agenda (blocks_schedule = 1)
        $blockingStatusIds = $this->getBlockingStatusIds();
        $placeholders = implode(',', array_map(fn($i) => ":statusId$i", range(0, count($blockingStatusIds) - 1)));

        $sql = "SELECT COUNT(*)
                FROM appointment
                WHERE professional_profile_id = :professionalId
                  AND status_id NOT IN ($placeholders)
                  AND (
                        scheduled_timestamp < :endTimestamp
                        AND estimated_end_timestamp > :startTimestamp
                  )";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':professionalId', $professionalId, PDO::PARAM_INT);
        $stmt->bindValue(':startTimestamp', $startTimestamp, PDO::PARAM_STR);
        $stmt->bindValue(':endTimestamp', $endTimestamp, PDO::PARAM_STR);

        // Bind status_ids using named parameters
        foreach ($blockingStatusIds as $index => $statusId) {
            $stmt->bindValue(":statusId$index", $statusId, PDO::PARAM_INT);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * @inheritDoc
     */
    public function save(Appointment $appointment): int
    {
        $primaryServiceId = $appointment->getServiceId();

        $sql = "INSERT INTO appointment (
                    client_profile_id, professional_profile_id, service_id, branch_id,
                    promotion_id, scheduled_timestamp, estimated_end_timestamp,
                    status_id, total_price, final_price, notes
                ) VALUES (
                    :clientId, :professionalId, :serviceId, :branchId,
                    :promotionId, :scheduledTs, :estimatedEndTs,
                    :statusId, :totalPrice, :finalPrice, :notes
                )";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':clientId', $appointment->getClientProfileId(), PDO::PARAM_INT);
        $stmt->bindValue(':professionalId', $appointment->getProfessionalProfileId(), PDO::PARAM_INT);
        $stmt->bindValue(':serviceId', $primaryServiceId, PDO::PARAM_INT);
        $stmt->bindValue(':branchId', $appointment->getBranchId(), PDO::PARAM_INT);
        $stmt->bindValue(':promotionId', $appointment->getPromotionId(), $appointment->getPromotionId() === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':scheduledTs', $appointment->getScheduledTimestamp()->format('Y-m-d H:i:s'), PDO::PARAM_STR);
        $stmt->bindValue(':estimatedEndTs', $appointment->getEstimatedEndTimestamp()->format('Y-m-d H:i:s'), PDO::PARAM_STR);
        $stmt->bindValue(':statusId', $appointment->getStatusId(), PDO::PARAM_INT);
        $stmt->bindValue(':totalPrice', $appointment->getTotalPrice(), PDO::PARAM_STR);
        $stmt->bindValue(':finalPrice', $appointment->getFinalPrice(), PDO::PARAM_STR);
        $stmt->bindValue(':notes', $appointment->getNotes(), $appointment->getNotes() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

        $stmt->execute();
        $id = (int) $this->pdo->lastInsertId();
        $appointment->setAppointmentId($id);

        // Guardar servicios en tabla de unión appointment_service
        $services = $appointment->getServices();
        if (!empty($services)) {
            $this->saveAppointmentServices($id, $services);
        }

        return $id;
    }

    private function hydrate(array $row): Appointment
    {
        $scheduled = new \DateTimeImmutable($row['scheduled_timestamp'], new \DateTimeZone('America/Bogota'));
        $estimated = new \DateTimeImmutable($row['estimated_end_timestamp'], new \DateTimeZone('America/Bogota'));

        $appointment = new Appointment(
            (int)$row['client_profile_id'],
            (int)$row['professional_profile_id'],
            (int)$row['branch_id'],
            $scheduled,
            $estimated,
            (float)$row['total_price'],
            (float)$row['final_price'],
            isset($row['promotion_id']) ? (int)$row['promotion_id'] : null,
            $row['notes'],
            (int)$row['status_id'],
            (string)$row['status_code'],
            [] // servicios se cargan después
        );
        $appointment->setAppointmentId((int)$row['appointment_id']);
        return $appointment;
    }

    /**
     * @inheritDoc
     */
    public function updateStatus(int $appointmentId, string $newStatusCode, int $actorId, string $reason): bool
    {
        try {
            $this->pdo->exec("SET TRANSACTION ISOLATION LEVEL REPEATABLE READ");
            $this->pdo->beginTransaction();

            // Obtener estado actual con bloqueo pesimista (Skill 2)
            $checkSql = "SELECT a.status_id, ast.status_code
                         FROM appointment a
                         JOIN appointment_status ast ON ast.status_id = a.status_id
                         WHERE a.appointment_id = :id FOR UPDATE";
            $checkStmt = $this->pdo->prepare($checkSql);
            $checkStmt->bindValue(':id', $appointmentId, PDO::PARAM_INT);
            $checkStmt->execute();
            $row = $checkStmt->fetch(PDO::FETCH_ASSOC);

            if ($row === false) {
                $this->pdo->rollBack();
                return false;
            }

            $currentStatusId = (int)$row['status_id'];
            $currentStatusCode = (string)$row['status_code'];

            // Validar transición usando el catálogo
            if ($currentStatusCode !== $newStatusCode) {
                if (!$this->statusRepo->isValidTransition($currentStatusCode, $newStatusCode)) {
                    $this->pdo->rollBack();
                    throw new DomainException("Transición de estado inválida: no se puede cambiar de '{$currentStatusCode}' a '{$newStatusCode}'.");
                }
            }

            // Obtener status_id del nuevo estado
            $newStatus = $this->statusRepo->findByCode($newStatusCode);
            if ($newStatus === null) {
                $this->pdo->rollBack();
                throw new DomainException("Estado destino '{$newStatusCode}' no encontrado en catálogo.");
            }
            $newStatusId = $newStatus->getStatusId();

            $nowStr = (new DateTimeImmutable('now', new \DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');

            // Actualizar estado en appointment
            $updateSql = "UPDATE appointment SET status_id = :statusId, updated_at = :updatedAt WHERE appointment_id = :id";
            $updateStmt = $this->pdo->prepare($updateSql);
            $updateStmt->bindValue(':statusId', $newStatusId, PDO::PARAM_INT);
            $updateStmt->bindValue(':updatedAt', $nowStr, PDO::PARAM_STR);
            $updateStmt->bindValue(':id', $appointmentId, PDO::PARAM_INT);
            $updateStmt->execute();

            // Registrar en appointment_history (audit trail)
            $historySql = "INSERT INTO appointment_history (
                                appointment_id, changed_by_user_id, previous_status_id, new_status_id, change_reason
                            ) VALUES (
                                :appointmentId, :userId, :prevStatusId, :newStatusId, :reason
                            )";
            $historyStmt = $this->pdo->prepare($historySql);
            $historyStmt->bindValue(':appointmentId', $appointmentId, PDO::PARAM_INT);
            $historyStmt->bindValue(':userId', $actorId, PDO::PARAM_INT);
            $historyStmt->bindValue(':prevStatusId', $currentStatusId, PDO::PARAM_INT);
            $historyStmt->bindValue(':newStatusId', $newStatusId, PDO::PARAM_INT);
            $historyStmt->bindValue(':reason', $reason, PDO::PARAM_STR);
            $historyStmt->execute();

            $this->pdo->commit();
            return true;

        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e->getCode() === '40001' || $e->getCode() === 'HY000') {
                throw new ConflictException("El recurso está bloqueado temporalmente por otra operación administrativa.", 409);
            }
            throw $e;
        }
    }

    /**
     * @inheritDoc
     */
    public function checkIn(int $appointmentId, int $actorId): bool
    {
        return $this->updateStatus($appointmentId, 'CHECKED_IN', $actorId, 'Check-in realizado por recepción.');
    }

    /**
     * @inheritDoc
     */
    public function startAttention(int $appointmentId, int $actorId): bool
    {
        return $this->updateStatus($appointmentId, 'IN_PROGRESS', $actorId, 'Atención iniciada en cabina.');
    }

    /**
     * @inheritDoc
     */
    public function complete(int $appointmentId, int $actorId): bool
    {
        return $this->updateStatus($appointmentId, 'COMPLETED', $actorId, 'Servicio finalizado por profesional.');
    }

    /**
     * @inheritDoc
     */
    public function markNoShow(int $appointmentId, int $actorId, string $reason): bool
    {
        return $this->updateStatus($appointmentId, 'NOSHOW', $actorId, $reason);
    }

    /**
     * @inheritDoc
     */
    public function cancel(int $appointmentId, int $actorId, string $reason): bool
    {
        return $this->updateStatus($appointmentId, 'CANCELLED', $actorId, $reason);
    }

    /**
     * @inheritDoc
     */
    public function reschedule(int $appointmentId, string $newStartTimestamp, string $newEndTimestamp, int $actorId, string $reason = ''): bool
    {
        try {
            $this->pdo->exec("SET TRANSACTION ISOLATION LEVEL REPEATABLE READ");
            $this->pdo->beginTransaction();

            $checkSql = "SELECT professional_profile_id, scheduled_timestamp, estimated_end_timestamp, status_id, ast.status_code
                         FROM appointment a
                         JOIN appointment_status ast ON ast.status_id = a.status_id
                         WHERE appointment_id = :id FOR UPDATE";
            $checkStmt = $this->pdo->prepare($checkSql);
            $checkStmt->bindValue(':id', $appointmentId, PDO::PARAM_INT);
            $checkStmt->execute();
            $row = $checkStmt->fetch(PDO::FETCH_ASSOC);

            if ($row === false) {
                $this->pdo->rollBack();
                return false;
            }

            $currentStatusCode = (string)$row['status_code'];
            if (!in_array($currentStatusCode, ['PENDING', 'CONFIRMED'], true)) {
                $this->pdo->rollBack();
                throw new DomainException("La cita #{$appointmentId} no puede ser reprogramada en su estado actual: '{$currentStatusCode}'.");
            }

            $profId = (int)$row['professional_profile_id'];
            $oldStart = (string)$row['scheduled_timestamp'];

            // Verificar colisión con otras citas activas del mismo profesional
            $blockingStatusIds = $this->getBlockingStatusIds();
            $placeholders = implode(',', array_map(fn($i) => ":statusId$i", range(0, count($blockingStatusIds) - 1)));

            $conflictSql = "SELECT COUNT(*) FROM appointment
                            WHERE professional_profile_id = :prof_id
                              AND appointment_id != :id
                              AND scheduled_timestamp < :newEnd
                              AND estimated_end_timestamp > :newStart
                              AND status_id NOT IN ($placeholders)";
            $conflictStmt = $this->pdo->prepare($conflictSql);
            $conflictStmt->bindValue(':prof_id', $profId, PDO::PARAM_INT);
            $conflictStmt->bindValue(':id', $appointmentId, PDO::PARAM_INT);
            $conflictStmt->bindValue(':newEnd', $newEndTimestamp, PDO::PARAM_STR);
            $conflictStmt->bindValue(':newStart', $newStartTimestamp, PDO::PARAM_STR);

            foreach ($blockingStatusIds as $index => $statusId) {
                $conflictStmt->bindValue(":statusId$index", $statusId, PDO::PARAM_INT);
            }
            $conflictStmt->execute();

            if ((int)$conflictStmt->fetchColumn() > 0) {
                $this->pdo->rollBack();
                throw new ConflictException("El especialista seleccionado ya cuenta con un servicio agendado o en progreso en el rango horario solicitado.", 409);
            }

            // Actualizar fecha y hora
            $updateSql = "UPDATE appointment
                          SET scheduled_timestamp = :newStart,
                              estimated_end_timestamp = :newEnd,
                              updated_at = NOW()
                          WHERE appointment_id = :id";
            $updateStmt = $this->pdo->prepare($updateSql);
            $updateStmt->bindValue(':newStart', $newStartTimestamp, PDO::PARAM_STR);
            $updateStmt->bindValue(':newEnd', $newEndTimestamp, PDO::PARAM_STR);
            $updateStmt->bindValue(':id', $appointmentId, PDO::PARAM_INT);
            $updateStmt->execute();

            // Registrar en appointment_history
            $historyReason = $reason !== '' ? $reason : "Reprogramación de cita de {$oldStart} a {$newStartTimestamp}";
            $historySql = "INSERT INTO appointment_history (
                                appointment_id, changed_by_user_id, previous_status_id, new_status_id, change_reason
                            ) VALUES (
                                :appointmentId, :userId, :prevStatusId, :newStatusId, :reason
                            )";
            $historyStmt = $this->pdo->prepare($historySql);
            $historyStmt->bindValue(':appointmentId', $appointmentId, PDO::PARAM_INT);
            $historyStmt->bindValue(':userId', $actorId, PDO::PARAM_INT);
            $historyStmt->bindValue(':prevStatusId', (int)$row['status_id'], PDO::PARAM_INT);
            $historyStmt->bindValue(':newStatusId', (int)$row['status_id'], PDO::PARAM_INT); // mismo estado, solo cambia fecha
            $historyStmt->bindValue(':reason', $historyReason, PDO::PARAM_STR);
            $historyStmt->execute();

            $this->pdo->commit();
            return true;

        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($e->getCode() === '40001' || $e->getCode() === 'HY000') {
                throw new ConflictException("El recurso está bloqueado temporalmente por otra operación administrativa.", 409);
            }
            throw $e;
        }
    }

    /**
     * @inheritDoc
     */
    public function hasOverlappingAppointment(int $professionalId, string $startTimestamp, string $endTimestamp, ?int $excludeAppointmentId = null): bool
    {
        $blockingStatusIds = $this->getBlockingStatusIds();
        $placeholders = implode(',', array_map(fn($i) => ":statusId$i", range(0, count($blockingStatusIds) - 1)));

        $sql = "SELECT COUNT(*) FROM appointment
                WHERE professional_profile_id = :prof_id
                  AND scheduled_timestamp < :endTs
                  AND estimated_end_timestamp > :startTs
                  AND status_id NOT IN ($placeholders)";

        if ($excludeAppointmentId !== null) {
            $sql .= " AND appointment_id != :exclude_id";
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':prof_id', $professionalId, PDO::PARAM_INT);
        $stmt->bindValue(':startTs', $startTimestamp, PDO::PARAM_STR);
        $stmt->bindValue(':endTs', $endTimestamp, PDO::PARAM_STR);

        foreach ($blockingStatusIds as $index => $statusId) {
            $stmt->bindValue(":statusId$index", $statusId, PDO::PARAM_INT);
        }

        if ($excludeAppointmentId !== null) {
            $stmt->bindValue(':exclude_id', $excludeAppointmentId, PDO::PARAM_INT);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * @inheritDoc
     */
    public function getAppointmentsForDateRange(string $startDate, string $endDate, ?int $professionalId = null): array
    {
        $sql = "SELECT
                    a.appointment_id,
                    a.client_profile_id,
                    a.professional_profile_id,
                    a.service_id,
                    a.branch_id,
                    a.scheduled_timestamp,
                    a.estimated_end_timestamp,
                    a.status_id,
                    ast.status_code,
                    ast.label AS status_label,
                    ast.color_hex,
                    ast.blocks_schedule,
                    ast.is_final_state,
                    a.total_price,
                    a.final_price,
                    a.notes,
                    s.name AS service_name,
                    s.duration_minutes,
                    sc.name AS service_category,
                    u_cli.first_name AS client_first_name,
                    u_cli.last_name AS client_last_name,
                    u_cli.auth_phone AS client_phone,
                    u_prof.first_name AS professional_first_name,
                    u_prof.last_name AS professional_last_name,
                    b.branch_name
                FROM appointment a
                JOIN appointment_status ast ON ast.status_id = a.status_id
                LEFT JOIN service s ON s.service_id = a.service_id
                LEFT JOIN service_category sc ON sc.category_id = s.category_id
                JOIN user u_cli ON u_cli.user_id = a.client_profile_id
                JOIN professional_profile pprof ON pprof.professional_profile_id = a.professional_profile_id
                JOIN user u_prof ON u_prof.user_id = pprof.professional_profile_id
                JOIN branch b ON b.branch_id = a.branch_id
                WHERE a.scheduled_timestamp BETWEEN :startDate AND :endDate";

        if ($professionalId !== null) {
            $sql .= " AND a.professional_profile_id = :professionalId";
        }

        $sql .= " ORDER BY a.scheduled_timestamp ASC";

        $startDateStr = str_contains($startDate, ' ') ? $startDate : $startDate . ' 00:00:00';
        $endDateStr = str_contains($endDate, ' ') ? $endDate : $endDate . ' 23:59:59';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':startDate', $startDateStr, PDO::PARAM_STR);
        $stmt->bindValue(':endDate', $endDateStr, PDO::PARAM_STR);
        if ($professionalId !== null) {
            $stmt->bindValue(':professionalId', $professionalId, PDO::PARAM_INT);
        }
        $stmt->execute();

        $appointments = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $appointments[] = [
                'appointment_id'          => (int) $row['appointment_id'],
                'client_profile_id'       => (int) $row['client_profile_id'],
                'professional_profile_id' => (int) $row['professional_profile_id'],
                'service_id'              => (int) $row['service_id'],
                'branch_id'               => (int) $row['branch_id'],
                'scheduled_timestamp'     => $row['scheduled_timestamp'],
                'estimated_end_timestamp' => $row['estimated_end_timestamp'],
                'status_id'               => (int) $row['status_id'],
                'status_code'             => $row['status_code'],
                'status_label'            => $row['status_label'],
                'color_hex'               => $row['color_hex'],
                'blocks_schedule'         => (bool) $row['blocks_schedule'],
                'is_final_state'          => (bool) $row['is_final_state'],
                'total_price'             => (float) $row['total_price'],
                'final_price'             => (float) $row['final_price'],
                'notes'                   => $row['notes'],
                'duration_minutes'        => (int) ($row['duration_minutes'] ?? 60),
                'service_name'            => $row['service_name'],
                'service_category'        => $row['service_category'],
                'client_name'             => trim(($row['client_first_name'] ?? '') . ' ' . ($row['client_last_name'] ?? '')),
                'client_phone'            => $row['client_phone'] ?? '',
                'professional_name'       => trim(($row['professional_first_name'] ?? '') . ' ' . ($row['professional_last_name'] ?? '')),
                'branch_name'             => $row['branch_name'],
            ];
        }
        return $appointments;
    }

    /**
     * @inheritDoc
     */
    public function getAppointmentsToday(): array
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
        $todayStart = $now->format('Y-m-d') . ' 00:00:00';
        $todayEnd = $now->format('Y-m-d') . ' 23:59:59';
        return $this->getAppointmentsForDateRange($todayStart, $todayEnd);
    }

    /**
     * @inheritDoc
     */
    public function findServicesByAppointmentId(int $appointmentId): array
    {
        $sql = "SELECT
                    apps.service_id,
                    apps.service_order,
                    apps.base_price_at_booking AS base_price,
                    apps.duration_minutes_at_booking AS duration_minutes,
                    apps.cleanup_margin_at_booking AS cleanup_margin_minutes,
                    s.name
                FROM appointment_service apps
                JOIN service s ON s.service_id = apps.service_id
                WHERE apps.appointment_id = :appointmentId
                ORDER BY apps.service_order ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':appointmentId', $appointmentId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @inheritDoc
     */
    public function saveAppointmentServices(int $appointmentId, array $services): void
    {
        $deleteSql = "DELETE FROM appointment_service WHERE appointment_id = :appointmentId";
        $deleteStmt = $this->pdo->prepare($deleteSql);
        $deleteStmt->bindValue(':appointmentId', $appointmentId, PDO::PARAM_INT);
        $deleteStmt->execute();

        if (empty($services)) {
            return;
        }

        $insertSql = "INSERT INTO appointment_service (
                        appointment_id, service_id, service_order,
                        base_price_at_booking, duration_minutes_at_booking, cleanup_margin_at_booking
                      ) VALUES (
                        :appointmentId, :serviceId, :serviceOrder,
                        :basePrice, :durationMinutes, :cleanupMargin
                      )";

        $insertStmt = $this->pdo->prepare($insertSql);

        foreach ($services as $service) {
            $insertStmt->bindValue(':appointmentId', $appointmentId, PDO::PARAM_INT);
            $insertStmt->bindValue(':serviceId', $service['service_id'], PDO::PARAM_INT);
            $insertStmt->bindValue(':serviceOrder', $service['service_order'], PDO::PARAM_INT);
            $insertStmt->bindValue(':basePrice', $service['base_price'], PDO::PARAM_STR);
            $insertStmt->bindValue(':durationMinutes', $service['duration_minutes'], PDO::PARAM_INT);
            $insertStmt->bindValue(':cleanupMargin', $service['cleanup_margin_minutes'], PDO::PARAM_INT);
            $insertStmt->execute();
        }
    }

    /**
     * Obtiene los status_id de estados que bloquean la agenda (blocks_schedule = 1).
     * Se cachea para evitar consultas repetidas.
     *
     * @return int[]
     */
    private function getBlockingStatusIds(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $allStatuses = $this->statusRepo->findAllActive();
        $cache = [];
        foreach ($allStatuses as $status) {
            if ($status->getBlocksSchedule()) {
                $cache[] = $status->getStatusId();
            }
        }
        return $cache;
    }

    /**
     * @inheritDoc
     */
    public function findByDateRangeAndFilters(
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        ?int $branchId = null,
        ?int $professionalId = null,
        ?string $status = null
    ): array {
        $sql = "SELECT
                    a.appointment_id,
                    a.client_profile_id,
                    a.professional_profile_id,
                    a.service_id,
                    a.branch_id,
                    a.scheduled_timestamp,
                    a.estimated_end_timestamp,
                    a.status_id,
                    ast.status_code,
                    ast.label AS status_label,
                    ast.color_hex,
                    ast.blocks_schedule,
                    ast.is_final_state,
                    a.total_price,
                    a.final_price,
                    a.notes,
                    s.name AS service_name,
                    s.duration_minutes,
                    sc.name AS service_category,
                    u_cli.first_name AS client_first_name,
                    u_cli.last_name AS client_last_name,
                    u_cli.auth_phone AS client_phone,
                    u_prof.first_name AS professional_first_name,
                    u_prof.last_name AS professional_last_name,
                    b.branch_name
                FROM appointment a
                JOIN appointment_status ast ON ast.status_id = a.status_id
                LEFT JOIN service s ON s.service_id = a.service_id
                LEFT JOIN service_category sc ON sc.category_id = s.category_id
                JOIN user u_cli ON u_cli.user_id = a.client_profile_id
                JOIN professional_profile pprof ON pprof.professional_profile_id = a.professional_profile_id
                JOIN user u_prof ON u_prof.user_id = pprof.professional_profile_id
                JOIN branch b ON b.branch_id = a.branch_id
                WHERE a.scheduled_timestamp BETWEEN :startDate AND :endDate";

        $params = [
            ':startDate' => $startDate->format('Y-m-d H:i:s'),
            ':endDate' => $endDate->format('Y-m-d H:i:s'),
        ];

        if ($branchId !== null) {
            $sql .= " AND a.branch_id = :branchId";
            $params[':branchId'] = $branchId;
        }

        if ($professionalId !== null) {
            $sql .= " AND a.professional_profile_id = :professionalId";
            $params[':professionalId'] = $professionalId;
        }

        if ($status !== null) {
            $sql .= " AND ast.status_code = :status";
            $params[':status'] = $status;
        }

        $sql .= " ORDER BY a.scheduled_timestamp ASC";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();

        $appointments = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $appointment = $this->hydrate($row);
            $appointments[] = $appointment;
        }
        return $appointments;
    }

    public function findReportDetailsByDateRangeAndFilters(
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        ?int $branchId = null,
        ?int $professionalId = null,
        ?string $status = null
    ): array {
        $sql = "SELECT
                    a.appointment_id,
                    a.scheduled_timestamp AS scheduled_at,
                    a.professional_profile_id,
                    TRIM(CONCAT_WS(' ', u_cli.first_name, u_cli.last_name)) AS client_name,
                    TRIM(CONCAT_WS(' ', u_prof.first_name, u_prof.last_name)) AS professional_name,
                    COALESCE(
                        (SELECT GROUP_CONCAT(s2.name ORDER BY aps.service_order SEPARATOR ' · ')
                         FROM appointment_service aps
                         INNER JOIN service s2 ON s2.service_id = aps.service_id
                         WHERE aps.appointment_id = a.appointment_id),
                        s.name,
                        'Consulta'
                    ) AS service_name,
                    ast.status_code AS status,
                    a.final_price AS amount
                FROM appointment a
                INNER JOIN appointment_status ast ON ast.status_id = a.status_id
                LEFT JOIN service s ON s.service_id = a.service_id
                INNER JOIN user u_cli ON u_cli.user_id = a.client_profile_id
                INNER JOIN professional_profile pp ON pp.professional_profile_id = a.professional_profile_id
                INNER JOIN user u_prof ON u_prof.user_id = pp.professional_profile_id
                WHERE a.scheduled_timestamp BETWEEN :startDate AND :endDate";

        $params = [
            ':startDate' => $startDate->format('Y-m-d H:i:s'),
            ':endDate' => $endDate->format('Y-m-d H:i:s'),
        ];

        if ($branchId !== null) {
            $sql .= ' AND a.branch_id = :branchId';
            $params[':branchId'] = $branchId;
        }
        if ($professionalId !== null) {
            $sql .= ' AND a.professional_profile_id = :professionalId';
            $params[':professionalId'] = $professionalId;
        }
        if ($status !== null) {
            $sql .= ' AND ast.status_code = :status';
            $params[':status'] = $status;
        }

        $sql .= ' ORDER BY a.scheduled_timestamp ASC, a.appointment_id ASC';
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();

        return array_map(static function (array $row): array {
            $row['appointment_id'] = (int) $row['appointment_id'];
            $row['professional_profile_id'] = (int) $row['professional_profile_id'];
            $row['amount'] = (float) $row['amount'];
            return $row;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    private function hydrateToArray(array $row): array
    {
        $scheduledTimestamp = (string) $row['scheduled_timestamp'];
        $scheduled = new \DateTimeImmutable($scheduledTimestamp, new \DateTimeZone('America/Bogota'));

        // Usar status_code y color_hex del catálogo
        $statusCode = $row['status_code'] ?? $row['appointment_status'] ?? 'PENDING';
        $colorHex = $row['color_hex'] ?? '#64748B';

        return [
            'id'                 => (int) $row['appointment_id'],
            'service_name'       => $row['service_name'] ?? 'Servicio',
            'category'           => $row['category_name'] ?? '',
            'date'               => $scheduled->format('Y-m-d'),
            'time'               => $scheduled->format('H:i'),
            'fecha_formateada'   => $scheduled->format('d \d\e F \d\e Y'),
            'status'             => strtolower($statusCode),
            'estado'             => $statusCode,
            'status_label'       => $row['status_label'] ?? $statusCode,
            'color_hex'          => $colorHex,
            'price'              => (float) ($row['final_price'] ?? $row['total_price'] ?? 0),
            'precio'             => (float) ($row['total_price'] ?? 0),
            'branch_name'        => $row['branch_name'] ?? '',
            'notes'              => $row['notes'],
            'professional_name'  => trim((string)($row['professional_name'] ?? '')) ?: 'Especialista Asignado',
            'professional_profile_id' => (int)($row['professional_profile_id'] ?? 0),
            'duration_minutes'   => (int)($row['duration_minutes'] ?? 30),
            'professional_bio'   => $row['public_biography'] ?? '',
            'rating_id'          => isset($row['rating_id']) && $row['rating_id'] !== null ? (int)$row['rating_id'] : null,
            'rating_score'       => isset($row['rating_score']) && $row['rating_score'] !== null ? (int)$row['rating_score'] : null,
            'rating_comments'    => $row['rating_comments'] ?? null,
            'cancellation_reason' => isset($row['cancellation_reason']) && trim((string)$row['cancellation_reason']) !== ''
                ? trim((string)$row['cancellation_reason'])
                : (isset($row['history_cancel_reason']) && trim((string)$row['history_cancel_reason']) !== '' ? trim((string)$row['history_cancel_reason']) : null),
            'created_at'         => isset($row['created_at']) ? (string)$row['created_at'] : null,
        ];
    }
}