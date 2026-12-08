<?php
declare(strict_types=1);

namespace App\Infrastructure\Booking\Http;

use App\Domain\Booking\Repositories\AppointmentRepositoryInterface;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * GetAppointmentsController
 *
 * Controlador HTTP para el endpoint GET /api/v1/booking/appointments.
 * Soporta:
 *   - ?date_start=YYYY-MM-DD&date_end=YYYY-MM-DD[&professional_id=X] (Calendario Maestro)
 *   - ?date=today|YYYY-MM-DD (Dashboard Administrativo)
 *
 * Cumple:
 *  - Skill 1  — strict_types, inyección por constructor
 *  - Skill 7  — DateTimeImmutable con zona America/Bogota
 *  - Skill 10 — Parámetros saneados con casteo explícito
 */
final class GetAppointmentsController
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointmentRepository,
        private readonly ?PDO $pdo = null
    ) {}

    /**
     * Maneja la petición GET /api/v1/booking/appointments.
     *
     * @param array<string, string> $params Parámetros de ruta inyectados por el Router.
     */
    public function handle(array $params = []): void
    {
        try {
            $tz = new DateTimeZone('America/Bogota');
            $dateStartParam = trim((string) ($_GET['date_start'] ?? ''));
            $dateEndParam   = trim((string) ($_GET['date_end'] ?? ''));
            $profIdParam    = isset($_GET['professional_id']) && $_GET['professional_id'] !== '' && $_GET['professional_id'] !== 'todos'
                ? (int) $_GET['professional_id']
                : null;

            if ($dateStartParam !== '' && $dateEndParam !== '') {
                $startParsed = DateTimeImmutable::createFromFormat('Y-m-d', $dateStartParam, $tz);
                $endParsed   = DateTimeImmutable::createFromFormat('Y-m-d', $dateEndParam, $tz);

                if ($startParsed === false || $endParsed === false) {
                    ResponseHelper::json(
                        statusCode: 400,
                        success: false,
                        message: 'Los parámetros "date_start" y "date_end" deben tener formato YYYY-MM-DD.',
                        data: []
                    );
                    return;
                }

                $appointments = $this->appointmentRepository->getAppointmentsForDateRange(
                    $startParsed->format('Y-m-d') . ' 00:00:00',
                    $endParsed->format('Y-m-d') . ' 23:59:59',
                    $profIdParam !== null && $profIdParam > 0 ? $profIdParam : null
                );

                // Enriquecer citas con servicios (N:M)
                $appointments = $this->enrichWithServices($appointments);

                ResponseHelper::json(
                    statusCode: 200,
                    success: true,
                    message: 'Citas obtenidas exitosamente.',
                    data: $appointments
                );
                return;
            }

            // Modo compatibilidad: ?date=today | YYYY-MM-DD
            $dateParam = trim((string) ($_GET['date'] ?? ''));

            if ($dateParam === 'today' || $dateParam === '') {
                $date = (new DateTimeImmutable('now', $tz))->format('Y-m-d');
            } else {
                $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $dateParam, $tz);
                if ($parsed === false) {
                    ResponseHelper::json(
                        statusCode: 400,
                        success: false,
                        message: 'El parámetro "date" debe ser "today" o una fecha en formato YYYY-MM-DD.',
                        data: []
                    );
                    return;
                }
                $date = $parsed->format('Y-m-d');
            }

            $appointments = $this->appointmentRepository->getAppointmentsForDateRange(
                $date . ' 00:00:00',
                $date . ' 23:59:59',
                $profIdParam !== null && $profIdParam > 0 ? $profIdParam : null
            );

            // Enriquecer citas con servicios (N:M)
            $appointments = $this->enrichWithServices($appointments);

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Citas obtenidas exitosamente.',
                data: $appointments
            );
        } catch (\Throwable $e) {
            ResponseHelper::json(
                statusCode: 500,
                success: false,
                message: 'Error interno al consultar las citas.',
                data: []
            );
        }
    }

    /**
     * Enriquece el array de citas con servicios, extras, productos, historia clínica y facturación (Skill 12: Eager Loading O(1)).
     *
     * @param array<int, array> $appointments
     * @return array<int, array>
     */
    private function enrichWithServices(array $appointments): array
    {
        if (empty($appointments)) {
            return $appointments;
        }

        if ($this->pdo === null) {
            foreach ($appointments as &$appointment) {
                $appointmentId = $appointment['appointment_id'] ?? 0;
                if ($appointmentId > 0) {
                    $services = $this->appointmentRepository->findServicesByAppointmentId($appointmentId);
                    if (!empty($services)) {
                        $appointment['services'] = array_map(static fn ($s): array => [
                            'service_id' => (int) $s['service_id'],
                            'name' => $s['name'] ?? '',
                            'duration_minutes' => (int) $s['duration_minutes'],
                            'base_price' => (float) $s['base_price'],
                            'agreed_price' => (float) ($s['agreed_price'] ?? $s['base_price']),
                        ], $services);
                    }
                }
            }
            return $appointments;
        }

        $ids = array_values(array_unique(array_filter(array_map(
            static fn ($a): int => (int) ($a['appointment_id'] ?? 0),
            $appointments
        ))));
        if (empty($ids)) {
            return $appointments;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        // 1. Servicios activos por cita
        $srvMap = [];
        $srvStmt = $this->pdo->prepare("
            SELECT
                asv.appointment_id,
                asv.appointment_service_id,
                asv.service_id,
                s.name,
                COALESCE(asv.duration_minutes_at_booking, s.duration_minutes) AS duration_minutes,
                asv.base_price_at_booking AS base_price,
                COALESCE(asv.agreed_price, asv.base_price_at_booking) AS agreed_price,
                asv.price_adjustment_reason
            FROM appointment_service asv
            INNER JOIN service s ON asv.service_id = s.service_id
            WHERE asv.appointment_id IN ({$placeholders})
              AND asv.status = 'ACTIVE'
            ORDER BY asv.appointment_service_id ASC
        ");
        $srvStmt->execute($ids);
        foreach ($srvStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $aid = (int) $r['appointment_id'];
            $srvMap[$aid][] = [
                'appointment_service_id' => (int) $r['appointment_service_id'],
                'service_id' => (int) $r['service_id'],
                'name' => (string) $r['name'],
                'duration_minutes' => (int) $r['duration_minutes'],
                'base_price' => (float) $r['base_price'],
                'agreed_price' => (float) $r['agreed_price'],
                'price_adjustment_reason' => $r['price_adjustment_reason'],
            ];
        }

        // 2. Servicios extra (no cancelados)
        $extraMap = [];
        $exStmt = $this->pdo->prepare("
            SELECT appointment_id, COUNT(*) AS cnt, COALESCE(SUM(line_total), 0) AS total_amt
            FROM appointment_service_extra
            WHERE appointment_id IN ({$placeholders}) AND status <> 'CANCELLED'
            GROUP BY appointment_id
        ");
        $exStmt->execute($ids);
        foreach ($exStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $extraMap[(int) $r['appointment_id']] = [
                'count' => (int) $r['cnt'],
                'total' => (float) $r['total_amt'],
            ];
        }

        // 3. Productos adicionales
        $prodMap = [];
        $prStmt = $this->pdo->prepare("
            SELECT appointment_id, COUNT(*) AS cnt, COALESCE(SUM(line_total), 0) AS total_amt
            FROM appointment_product
            WHERE appointment_id IN ({$placeholders})
            GROUP BY appointment_id
        ");
        $prStmt->execute($ids);
        foreach ($prStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $prodMap[(int) $r['appointment_id']] = [
                'count' => (int) $r['cnt'],
                'total' => (float) $r['total_amt'],
            ];
        }

        // 4. Historia clínica
        $chMap = [];
        $chStmt = $this->pdo->prepare("
            SELECT appointment_id, clinical_history_id
            FROM clinical_history
            WHERE appointment_id IN ({$placeholders})
        ");
        $chStmt->execute($ids);
        foreach ($chStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $chMap[(int) $r['appointment_id']] = (int) $r['clinical_history_id'];
        }

        // 5. Factura asociada
        $invMap = [];
        $invStmt = $this->pdo->prepare("
            SELECT appointment_id, invoice_id, invoice_number, billing_status, grand_total
            FROM invoice
            WHERE appointment_id IN ({$placeholders}) AND billing_status <> 'VOIDED'
            ORDER BY invoice_id DESC
        ");
        $invStmt->execute($ids);
        foreach ($invStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $aid = (int) $r['appointment_id'];
            if (!isset($invMap[$aid])) {
                $invMap[$aid] = [
                    'invoice_id' => (int) $r['invoice_id'],
                    'invoice_number' => $r['invoice_number'],
                    'billing_status' => $r['billing_status'],
                    'grand_total' => (float) $r['grand_total'],
                ];
            }
        }

        foreach ($appointments as &$appointment) {
            $aid = (int) ($appointment['appointment_id'] ?? 0);
            if ($aid <= 0) {
                continue;
            }
            if (!empty($srvMap[$aid])) {
                $appointment['services'] = $srvMap[$aid];
                $srvSum = array_sum(array_column($srvMap[$aid], 'agreed_price'));
            } else {
                $srvSum = (float) ($appointment['final_price'] ?? 0);
            }
            $exInfo = $extraMap[$aid] ?? ['count' => 0, 'total' => 0.0];
            $prInfo = $prodMap[$aid] ?? ['count' => 0, 'total' => 0.0];
            $invInfo = $invMap[$aid] ?? null;

            $appointment['extra_services_count'] = $exInfo['count'];
            $appointment['products_count'] = $prInfo['count'];
            $appointment['computed_total'] = round($srvSum + $exInfo['total'] + $prInfo['total'], 2);
            $appointment['clinical_history_id'] = $chMap[$aid] ?? null;
            $appointment['invoice_id'] = $invInfo['invoice_id'] ?? null;
            $appointment['invoice_number'] = $invInfo['invoice_number'] ?? null;
            $appointment['billing_status'] = $invInfo['billing_status'] ?? null;
        }
        unset($appointment);

        return $appointments;
    }
}
