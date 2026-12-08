<?php
declare(strict_types=1);

namespace App\Infrastructure\Dashboard\Persistence;

use App\Domain\Dashboard\Repositories\DashboardMetricsRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * PdoDashboardMetricsRepository
 *
 * Provee métricas agregadas optimizadas para el Dashboard Administrativo.
 * Aplica Skill 12: JOINs estratégicos para evitar N+1 y Skill 10: Prepared Statements.
 */
final class PdoDashboardMetricsRepository implements DashboardMetricsRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    private function formatDateTime(DateTimeImmutable $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    // â¬â¬ KPIs requeridos por GetDashboardMetricsUseCase â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬

    /**
     * Ingresos del mes actual (final_price de citas completadas).
     * @param string $month Formato Y-m (ej: 2026-06)
     */
    public function getMonthRevenue(string $month): float
    {
        $sql = "SELECT COALESCE(SUM(i.grand_total), 0.00)
                FROM invoice i
                WHERE DATE_FORMAT(i.issued_at, '%Y-%m') = :month
                  AND i.billing_status = 'PAID'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':month', $month, PDO::PARAM_STR);
        $stmt->execute();
        return (float) $stmt->fetchColumn();
    }

    /**
     * Ingresos del mes anterior para cálculo de tendencia.
     * @param string $prevMonth Formato Y-m (ej: 2026-05)
     */
    public function getPreviousMonthRevenue(string $prevMonth): float
    {
        $sql = "SELECT COALESCE(SUM(i.grand_total), 0.00)
                FROM invoice i
                WHERE DATE_FORMAT(i.issued_at, '%Y-%m') = :prev_month
                  AND i.billing_status = 'PAID'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':prev_month', $prevMonth, PDO::PARAM_STR);
        $stmt->execute();
        return (float) $stmt->fetchColumn();
    }

    /**
     * Total de citas del mes (todos los estados).
     * @param string $month Formato Y-m
     */
    public function getMonthAppointmentCount(string $month): int
    {
        $sql = "SELECT COUNT(a.appointment_id)
                FROM appointment a
                WHERE DATE_FORMAT(a.scheduled_timestamp, '%Y-%m') = :month";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':month', $month, PDO::PARAM_STR);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /**
     * Citas completadas del mes (para calcular ocupación).
     * @param string $month Formato Y-m
     */
    public function getMonthCompletedAppointmentCount(string $month): int
    {
        $sql = "SELECT COUNT(a.appointment_id)
                FROM appointment a
                JOIN appointment_status st ON a.status_id = st.status_id
                WHERE DATE_FORMAT(a.scheduled_timestamp, '%Y-%m') = :month
                  AND st.status_code IN ('COMPLETED', 'IN_PROGRESS', 'CONFIRMED')";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':month', $month, PDO::PARAM_STR);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /**
     * Clientes activos: cantidad de perfiles de cliente con cuenta ACTIVE.
     */
    public function getActiveClientCount(): int
    {
        try {
            $sql = "SELECT COUNT(DISTINCT u.user_id)
                    FROM user u
                    INNER JOIN user_role ur ON u.user_id = ur.user_id
                    INNER JOIN role r ON ur.role_id = r.role_id
                    WHERE u.account_status = 'ACTIVE' AND r.role_code = 'CLIENT'";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return (int) $stmt->fetchColumn();
        } catch (\PDOException $e) {
            // Fallback si las tablas de roles aún no están pobladas
            $stmt = $this->pdo->query("SELECT COUNT(*) FROM user WHERE account_status = 'ACTIVE'");
            return (int) $stmt->fetchColumn();
        }
    }

    /**
     * Clientes recurrentes: clientes con 2+ citas completadas o confirmadas.
     */
    public function getRecurringClientCount(): int
    {
        $sql = "SELECT COUNT(DISTINCT a.client_profile_id)
                FROM appointment a
                JOIN appointment_status st ON a.status_id = st.status_id
                WHERE st.status_code IN ('COMPLETED', 'CONFIRMED')
                GROUP BY a.client_profile_id
                HAVING COUNT(a.appointment_id) >= 2";
        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return count($rows);
    }

    /**
     * Calificación promedio de todas las reseñas (service_rating).
     */
    public function getAverageRating(): float
    {
        $sql = "SELECT COALESCE(AVG(sr.score), 0.00) FROM service_rating sr";
        $stmt = $this->pdo->query($sql);
        return (float) $stmt->fetchColumn();
    }

    /**
     * Total de reseñas registradas.
     */
    public function getTotalReviews(): int
    {
        $sql = "SELECT COUNT(sr.rating_id) FROM service_rating sr";
        $stmt = $this->pdo->query($sql);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Citas de hoy con datos hidratados para la tabla del dashboard.
     * @param string $today Formato Y-m-d (ej: 2026-06-18)
     */
    public function getTodayAppointments(string $today): array
    {
        $sql = "SELECT
                    a.appointment_id,
                    a.scheduled_timestamp,
                    st.status_code as appointment_status,
                    CONCAT(u_cli.first_name, ' ', u_cli.last_name) as client_name,
                    s.name as service_name,
                    CONCAT(u_prof.first_name, ' ', u_prof.last_name) as professional_name,
                    DATE_FORMAT(a.scheduled_timestamp, '%H:%i') as time
                FROM appointment a
                LEFT JOIN appointment_status st ON a.status_id = st.status_id
                LEFT JOIN user u_cli ON a.client_profile_id = u_cli.user_id
                LEFT JOIN professional_profile pp ON a.professional_profile_id = pp.professional_profile_id
                LEFT JOIN user u_prof ON pp.professional_profile_id = u_prof.user_id
                LEFT JOIN service s ON a.service_id = s.service_id
                WHERE DATE(a.scheduled_timestamp) = :today
                ORDER BY a.scheduled_timestamp ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':today', $today, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // â¬â¬ Métodos para analíticas avanzadas â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬â¬

    /**
     * Obtiene KPIs principales: Ingresos, Citas totales, Clientes únicos y No-shows.
     * Skill 10: bindValue para el rango de fechas.
     */
    public function getMetrics(string $period = 'month'): array
    {
        $startDate = $this->calculateStartDate($period);
        $endDate = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');

        $sql = "SELECT
                    (SELECT COALESCE(SUM(i.grand_total), 0)
                     FROM invoice i
                     WHERE i.billing_status = 'PAID'
                       AND i.issued_at BETWEEN :revenueStart AND :revenueEnd) as revenue,
                    (SELECT COUNT(i.invoice_id)
                     FROM invoice i
                     WHERE i.billing_status = 'PAID'
                       AND i.issued_at BETWEEN :invoiceStart AND :invoiceEnd) as paid_invoices,
                    COUNT(a.appointment_id) as total_appointments,
                    COUNT(DISTINCT a.client_profile_id) as unique_clients,
                    SUM(CASE WHEN st.status_code = 'NOSHOW' THEN 1 ELSE 0 END) as noshow_count,
                    SUM(CASE WHEN st.status_code = 'CANCELLED' THEN 1 ELSE 0 END) as cancelled_count
                FROM appointment a
                JOIN appointment_status st ON a.status_id = st.status_id
                WHERE a.scheduled_timestamp BETWEEN :appointmentStart AND :appointmentEnd";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':revenueStart', $startDate, PDO::PARAM_STR);
        $stmt->bindValue(':revenueEnd', $endDate, PDO::PARAM_STR);
        $stmt->bindValue(':invoiceStart', $startDate, PDO::PARAM_STR);
        $stmt->bindValue(':invoiceEnd', $endDate, PDO::PARAM_STR);
        $stmt->bindValue(':appointmentStart', $startDate, PDO::PARAM_STR);
        $stmt->bindValue(':appointmentEnd', $endDate, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Consulta detallada de citas para hoy con hidratación eficiente (Skill 12).
     */
    public function getAppointmentsToday(): array
    {
        return $this->getTodayAppointments(
            (new \DateTimeImmutable('now', new \DateTimeZone('America/Bogota')))->format('Y-m-d')
        );
    }

    /**
     * Agregación de citas por categoría para gráficos de torta/donas.
     */
    public function getAppointmentsByCategory(string $period = 'month'): array
    {
        $startDate = $this->calculateStartDate($period);
        $endDate = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');
        $sql = "SELECT sc.name as category, COUNT(a.appointment_id) as count
                FROM appointment a
                JOIN service s ON a.service_id = s.service_id
                JOIN service_category sc ON s.category_id = sc.category_id
                WHERE a.scheduled_timestamp BETWEEN :startDate AND :endDate
                GROUP BY sc.category_id
                ORDER BY count DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':startDate' => $startDate, ':endDate' => $endDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Listado de servicios más solicitados (Top 5).
     */
    public function getTopServices(string $period = 'month'): array
    {
        $startDate = $this->calculateStartDate($period);
        $endDate = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');
        $sql = "SELECT s.name, COUNT(a.appointment_id) as total_uses, SUM(a.final_price) as revenue
                FROM appointment a
                JOIN appointment_status st ON a.status_id = st.status_id
                JOIN service s ON a.service_id = s.service_id
                WHERE st.status_code = 'COMPLETED'
                  AND a.scheduled_timestamp BETWEEN :startDate AND :endDate
                GROUP BY s.service_id
                ORDER BY total_uses DESC
                LIMIT 5";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':startDate' => $startDate, ':endDate' => $endDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Métricas de rendimiento por profesional.
     */
    public function getProfessionalPerformance(string $period = 'month'): array
    {
        $startDate = $this->calculateStartDate($period);
        $endDate = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');
        $sql = "SELECT
                    u.first_name,
                    u.last_name,
                    COALESCE(performance.completed_appointments, 0) as completed_appointments,
                    COALESCE(performance.generated_revenue, 0) as generated_revenue,
                    COALESCE(ratings.rating, 0) as rating
                FROM professional_profile pp
                JOIN user u ON pp.professional_profile_id = u.user_id
                LEFT JOIN (
                    SELECT a.professional_profile_id,
                           COUNT(a.appointment_id) as completed_appointments,
                           COALESCE(SUM(a.final_price), 0) as generated_revenue
                    FROM appointment a
                    JOIN appointment_status st ON a.status_id = st.status_id
                    WHERE st.status_code = 'COMPLETED'
                      AND a.scheduled_timestamp BETWEEN :performanceStart AND :performanceEnd
                    GROUP BY a.professional_profile_id
                ) performance ON performance.professional_profile_id = pp.professional_profile_id
                LEFT JOIN (
                    SELECT a.professional_profile_id, AVG(sr.score) as rating
                    FROM appointment a
                    JOIN appointment_status st ON a.status_id = st.status_id
                    JOIN service_rating sr ON sr.appointment_id = a.appointment_id AND sr.is_visible = 1
                    WHERE st.status_code = 'COMPLETED'
                      AND a.scheduled_timestamp BETWEEN :ratingStart AND :ratingEnd
                    GROUP BY a.professional_profile_id
                ) ratings ON ratings.professional_profile_id = pp.professional_profile_id
                GROUP BY pp.professional_profile_id
                ORDER BY generated_revenue DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':performanceStart' => $startDate,
            ':performanceEnd' => $endDate,
            ':ratingStart' => $startDate,
            ':ratingEnd' => $endDate,
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Desglose de ingresos por método de pago.
     */
    public function getPaymentsByMethod(string $period = 'month'): array
    {
        $startDate = $this->calculateStartDate($period);
        $endDate = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');
        $sql = "SELECT pm.method_code as method, SUM(ip.amount_paid) as total
                FROM invoice_payment ip
                JOIN payment_method pm ON ip.method_id = pm.method_id
                WHERE ip.payment_timestamp BETWEEN :startDate AND :endDate
                GROUP BY pm.method_id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':startDate' => $startDate, ':endDate' => $endDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Helper para calcular fecha de inicio inmutable (Skill 7).
     */
    private function calculateStartDate(string $period): string
    {
        $tz = new \DateTimeZone('America/Bogota');
        $now = new \DateTimeImmutable('now', $tz);

        $date = match ($period) {
            'today' => $now->modify('00:00:00'),
            'week'  => $now->modify('-7 days'),
            'year'  => $now->modify('first day of january this year'),
            default => $now->modify('first day of this month'), // 'month'
        };

        return $date->format('Y-m-d H:i:s');
    }

    // Métodos para reportes personalizados con rangos de fechas

    /**
     * Obtiene KPIs principales en un rango de fechas personalizado.
     */
    public function getMetricsByRange(DateTimeImmutable $startDate, DateTimeImmutable $endDate, ?int $branchId = null, ?int $professionalId = null): array
    {
        $revenueFilters = "i.billing_status = 'PAID'
                           AND i.issued_at BETWEEN :revenueStart AND :revenueEnd";
        $params = [
            ':startDate' => $this->formatDateTime($startDate),
            ':endDate' => $this->formatDateTime($endDate),
            ':revenueStart' => $this->formatDateTime($startDate),
            ':revenueEnd' => $this->formatDateTime($endDate),
        ];
        if ($branchId !== null) {
            $revenueFilters .= ' AND revenue_appointment.branch_id = :revenueBranchId';
            $params[':revenueBranchId'] = $branchId;
        }
        if ($professionalId !== null) {
            $revenueFilters .= ' AND revenue_appointment.professional_profile_id = :revenueProfessionalId';
            $params[':revenueProfessionalId'] = $professionalId;
        }

        $sql = "SELECT
                    (SELECT COALESCE(SUM(i.grand_total), 0)
                     FROM invoice i
                     INNER JOIN appointment revenue_appointment
                        ON revenue_appointment.appointment_id = i.appointment_id
                     WHERE {$revenueFilters}) as revenue,
                    COUNT(a.appointment_id) as total_appointments,
                    COUNT(DISTINCT a.client_profile_id) as unique_clients,
                    COUNT(DISTINCT CASE WHEN st.status_code = 'COMPLETED' THEN a.appointment_id END) as completed_appointments,
                    SUM(CASE WHEN st.status_code = 'NOSHOW' THEN 1 ELSE 0 END) as noshow_count,
                    SUM(CASE WHEN st.status_code = 'CANCELLED' THEN 1 ELSE 0 END) as cancelled_count
                FROM appointment a
                JOIN appointment_status st ON a.status_id = st.status_id
                WHERE a.scheduled_timestamp BETWEEN :startDate AND :endDate";

        if ($branchId !== null) {
            $sql .= " AND a.branch_id = :branchId";
            $params[':branchId'] = $branchId;
        }

        if ($professionalId !== null) {
            $sql .= " AND a.professional_profile_id = :professionalId";
            $params[':professionalId'] = $professionalId;
        }

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Obtiene rendimiento por profesional en un rango de fechas.
     */
    public function getProfessionalPerformanceByRange(DateTimeImmutable $startDate, DateTimeImmutable $endDate, ?int $branchId = null): array
    {
        $sql = "SELECT
                    pp.professional_profile_id,
                    u.first_name,
                    u.last_name,
                    CONCAT(u.first_name, ' ', u.last_name) as nombre,
                    COALESCE(performance.citas, 0) as citas,
                    COALESCE(performance.ingreso, 0) as ingreso,
                    COALESCE(ratings.rating, 0) as rating
                FROM professional_profile pp
                JOIN user u ON pp.professional_profile_id = u.user_id
                LEFT JOIN (
                    SELECT a.professional_profile_id,
                           COUNT(a.appointment_id) as citas,
                           COALESCE(SUM(a.final_price), 0) as ingreso
                    FROM appointment a
                    JOIN appointment_status st ON a.status_id = st.status_id
                    WHERE st.status_code = 'COMPLETED'
                      AND a.scheduled_timestamp BETWEEN :performanceStart AND :performanceEnd";

        $params = [
            ':performanceStart' => $this->formatDateTime($startDate),
            ':performanceEnd' => $this->formatDateTime($endDate),
            ':ratingStart' => $this->formatDateTime($startDate),
            ':ratingEnd' => $this->formatDateTime($endDate),
        ];

        if ($branchId !== null) {
            $sql .= " AND a.branch_id = :performanceBranchId";
            $params[':performanceBranchId'] = $branchId;
        }

        $sql .= " GROUP BY a.professional_profile_id
                ) performance ON performance.professional_profile_id = pp.professional_profile_id
                LEFT JOIN (
                    SELECT a.professional_profile_id, AVG(sr.score) as rating
                    FROM appointment a
                    JOIN appointment_status st ON a.status_id = st.status_id
                    JOIN service_rating sr ON sr.appointment_id = a.appointment_id AND sr.is_visible = 1
                    WHERE st.status_code = 'COMPLETED'
                      AND a.scheduled_timestamp BETWEEN :ratingStart AND :ratingEnd";

        if ($branchId !== null) {
            $sql .= ' AND a.branch_id = :ratingBranchId';
            $params[':ratingBranchId'] = $branchId;
        }

        $sql .= " GROUP BY a.professional_profile_id
                ) ratings ON ratings.professional_profile_id = pp.professional_profile_id
                ORDER BY ingreso DESC";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene los servicios más demandados en un rango de fechas.
     */
    public function getTopServicesByRange(DateTimeImmutable $startDate, DateTimeImmutable $endDate, ?int $branchId = null, int $limit = 20): array
    {
        $sql = "SELECT
                    s.name,
                    COUNT(a.appointment_id) as total_uses,
                    COALESCE(SUM(a.final_price), 0) as revenue
                FROM appointment a
                JOIN appointment_status st ON a.status_id = st.status_id
                JOIN service s ON a.service_id = s.service_id
                WHERE a.scheduled_timestamp BETWEEN :startDate AND :endDate
                  AND st.status_code = 'COMPLETED'";

        $params = [
            ':startDate' => $this->formatDateTime($startDate),
            ':endDate' => $this->formatDateTime($endDate),
            ':limit' => $limit,
        ];

        if ($branchId !== null) {
            $sql .= " AND a.branch_id = :branchId";
            $params[':branchId'] = $branchId;
        }

        $sql .= " GROUP BY s.service_id, s.name
                  ORDER BY total_uses DESC
                  LIMIT :limit";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene métricas de retención de clientes en un rango de fechas.
     */
    public function getClientRetentionMetrics(DateTimeImmutable $startDate, DateTimeImmutable $endDate, ?int $branchId = null): array
    {
        $startStr = $this->formatDateTime($startDate);
        $endStr = $this->formatDateTime($endDate);

        // Clientes totales en el periodo
        $totalClientsSql = "SELECT COUNT(DISTINCT a.client_profile_id) as total
                            FROM appointment a
                            WHERE a.scheduled_timestamp BETWEEN :startDate AND :endDate";

        $params = [':startDate' => $startStr, ':endDate' => $endStr];
        if ($branchId !== null) {
            $totalClientsSql .= " AND a.branch_id = :branchId";
            $params[':branchId'] = $branchId;
        }

        $stmt = $this->pdo->prepare($totalClientsSql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        $totalClients = (int) ($stmt->fetchColumn() ?? 0);

        // Clientes recurrentes (2+ citas en el periodo)
        $recurringSql = "SELECT COUNT(*) as count
                         FROM (
                             SELECT a.client_profile_id, COUNT(a.appointment_id) as cnt
                             FROM appointment a
                             WHERE a.scheduled_timestamp BETWEEN :startDate AND :endDate";
        $recurringParams = [':startDate' => $startStr, ':endDate' => $endStr];
        if ($branchId !== null) {
            $recurringSql .= " AND a.branch_id = :branchId";
            $recurringParams[':branchId'] = $branchId;
        }
        $recurringSql .= " GROUP BY a.client_profile_id
                           HAVING COUNT(a.appointment_id) >= 2
                         ) as sub";

        $stmt = $this->pdo->prepare($recurringSql);
        foreach ($recurringParams as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        $recurringClients = (int) ($stmt->fetchColumn() ?? 0);

        // Clientes cuya primera cita ocurrió dentro del periodo.
        $newClientsSql = "SELECT COUNT(DISTINCT a.client_profile_id) as count
                          FROM appointment a
                          WHERE a.scheduled_timestamp BETWEEN :startDate AND :endDate
                            AND NOT EXISTS (
                                SELECT 1
                                FROM appointment prior_appointment
                                WHERE prior_appointment.client_profile_id = a.client_profile_id
                                  AND prior_appointment.scheduled_timestamp < :firstAppointmentDate";
        $newParams = [
            ':startDate' => $startStr,
            ':endDate' => $endStr,
            ':firstAppointmentDate' => $startStr,
        ];
        if ($branchId !== null) {
            $newClientsSql .= " AND a.branch_id = :branchId";
            $newParams[':branchId'] = $branchId;
            $newClientsSql .= " AND prior_appointment.branch_id = :previousBranchId";
            $newParams[':previousBranchId'] = $branchId;
        }
        $newClientsSql .= ")";

        $stmt = $this->pdo->prepare($newClientsSql);
        foreach ($newParams as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        $newClients = (int) ($stmt->fetchColumn() ?? 0);

        $retentionRate = $totalClients > 0 ? ($recurringClients / $totalClients) : 0;

        return [
            'total_clients' => $totalClients,
            'recurring_clients' => $recurringClients,
            'new_clients' => $newClients,
            'retention_rate' => $retentionRate,
        ];
    }

    /**
     * Obtiene pagos por método en un rango de fechas.
     */
    public function findPaymentsByMethodRange(DateTimeImmutable $startDate, DateTimeImmutable $endDate, ?int $branchId = null): array
    {
        $sql = "SELECT
                    pm.method_code as method,
                    SUM(ip.amount_paid) as total,
                    COUNT(ip.payment_id) as count
                FROM invoice_payment ip
                JOIN invoice i ON ip.invoice_id = i.invoice_id
                JOIN appointment a ON i.appointment_id = a.appointment_id
                JOIN payment_method pm ON ip.method_id = pm.method_id
                WHERE ip.payment_timestamp BETWEEN :startDate AND :endDate";

        $params = [
            ':startDate' => $this->formatDateTime($startDate),
            ':endDate' => $this->formatDateTime($endDate),
        ];

        if ($branchId !== null) {
            $sql .= " AND a.branch_id = :branchId";
            $params[':branchId'] = $branchId;
        }

        $sql .= " GROUP BY pm.method_id, pm.method_code
                  ORDER BY total DESC";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();

        $methods = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $grandTotal = array_sum(array_column($methods, 'total'));

        return array_map(function ($m) use ($grandTotal) {
            $m['percentage'] = $grandTotal > 0 ? round(($m['total'] / $grandTotal) * 100) : 0;
            return $m;
        }, $methods);
    }
}