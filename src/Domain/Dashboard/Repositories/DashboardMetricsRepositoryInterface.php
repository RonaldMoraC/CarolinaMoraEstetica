<?php
declare(strict_types=1);

namespace App\Domain\Dashboard\Repositories;

use DateTimeImmutable;

/**
 * DashboardMetricsRepositoryInterface
 * Contrato para la obtención de métricas del negocio.
 */
interface DashboardMetricsRepositoryInterface
{
    public function getMonthRevenue(string $month): float;
    public function getPreviousMonthRevenue(string $prevMonth): float;
    public function getMonthAppointmentCount(string $month): int;
    public function getMonthCompletedAppointmentCount(string $month): int;
    public function getActiveClientCount(): int;
    public function getRecurringClientCount(): int;
    public function getAverageRating(): float;
    public function getTotalReviews(): int;
    public function getTodayAppointments(string $today): array;
    public function getMetrics(string $period = 'month'): array;
    public function getAppointmentsByCategory(string $period = 'month'): array;
    public function getTopServices(string $period = 'month'): array;
    public function getProfessionalPerformance(string $period = 'month'): array;
    public function getPaymentsByMethod(string $period = 'month'): array;

    // Métodos para reportes personalizados con rangos de fechas
    public function getMetricsByRange(DateTimeImmutable $startDate, DateTimeImmutable $endDate, ?int $branchId = null, ?int $professionalId = null): array;
    public function getProfessionalPerformanceByRange(DateTimeImmutable $startDate, DateTimeImmutable $endDate, ?int $branchId = null): array;
    public function getTopServicesByRange(DateTimeImmutable $startDate, DateTimeImmutable $endDate, ?int $branchId = null, int $limit = 20): array;
    public function getClientRetentionMetrics(DateTimeImmutable $startDate, DateTimeImmutable $endDate, ?int $branchId = null): array;
    public function findPaymentsByMethodRange(DateTimeImmutable $startDate, DateTimeImmutable $endDate, ?int $branchId = null): array;
}