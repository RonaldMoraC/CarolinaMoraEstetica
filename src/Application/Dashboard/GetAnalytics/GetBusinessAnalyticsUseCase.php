<?php
declare(strict_types=1);

namespace App\Application\Dashboard\GetAnalytics;

use App\Domain\Dashboard\Repositories\DashboardMetricsRepositoryInterface;

final class GetBusinessAnalyticsUseCase
{
    public function __construct(
        private readonly DashboardMetricsRepositoryInterface $repository
    ) {}

    public function execute(string $period = 'month'): array
    {
        $tz = new \DateTimeZone('America/Bogota');
        $now = new \DateTimeImmutable('now', $tz);
        $currentMonth = $now->format('Y-m');
        $prevMonth = $now->modify('first day of last month')->format('Y-m');

        // 1. KPIs principales
        $rawMetrics = $this->repository->getMetrics($period);
        $ingresosMes = (float)($rawMetrics['revenue'] ?? 0);
        $citasMes = (int)($rawMetrics['total_appointments'] ?? 0);
        $clientesUnicos = (int)($rawMetrics['unique_clients'] ?? 0);

        // Ingresos mes anterior para tendencia
        $prevRevenue = $this->repository->getPreviousMonthRevenue($prevMonth);
        if ($prevRevenue <= 0) {
            $ingresosTrend = $ingresosMes > 0
                ? 'Sin ingresos el mes anterior'
                : 'Sin ingresos en el periodo';
        } elseif ($ingresosMes === $prevRevenue) {
            $ingresosTrend = 'Sin variación vs mes anterior';
        } else {
            $direction = $ingresosMes > $prevRevenue ? 'Aumento ' : 'Descenso ';
            $percentage = round((abs($ingresosMes - $prevRevenue) / $prevRevenue) * 100);
            $ingresosTrend = $direction . $percentage . '% vs mes anterior';
        }

        $paidInvoices = (int)($rawMetrics['paid_invoices'] ?? 0);
        $ticketPromedio = $paidInvoices > 0 ? $ingresosMes / $paidInvoices : 0.0;

        // Clientes recurrentes porcentaje
        $totalClientes = $this->repository->getActiveClientCount();
        $recurrentes = $this->repository->getRecurringClientCount();
        $recurrentesPct = $totalClientes > 0 ? round(($recurrentes / $totalClientes) * 100, 1) : 0.0;

        $kpis = [
            'ingresos_mensuales' => $ingresosMes,
            'ingresos_trend' => $ingresosTrend,
            'citas_mes' => $citasMes,
            'citas_trend' => "{$citasMes} citas registradas en el periodo",
            'clientes_recurrentes_pct' => $recurrentesPct,
            'clientes_trend' => "{$recurrentes} clientes recurrentes",
            'ticket_promedio' => $ticketPromedio,
            'ticket_trend' => 'Promedio por cita atendida'
        ];

        // 2. Volumen por categoría
        $categoriasRaw = $this->repository->getAppointmentsByCategory($period);
        $categoryCounts = array_column($categoriasRaw, 'count');
        $maxCitasCat = $categoryCounts === [] ? 1 : max($categoryCounts);
        $categorias = array_map(function($cat) use ($maxCitasCat) {
            $citas = (int)$cat['count'];
            return [
                'nombre' => $cat['category'] ?? 'General',
                'citas' => $citas,
                'porcentaje' => (int)round(($citas / $maxCitasCat) * 100),
                'color' => ''
            ];
        }, $categoriasRaw);

        // 3. Desglose por método de pago
        $pagosRaw = $this->repository->getPaymentsByMethod($period);
        $totalPagos = array_sum(array_column($pagosRaw, 'total'));
        $metodosPago = array_map(function($pago) use ($totalPagos) {
            $monto = (float)$pago['total'];
            return [
                'nombre' => ucfirst((string)$pago['method']),
                'monto' => $monto,
                'porcentaje' => $totalPagos > 0 ? (int)round(($monto / $totalPagos) * 100) : 0,
                'color' => ''
            ];
        }, $pagosRaw);

        // 4. Top 5 servicios
        $topServiciosRaw = $this->repository->getTopServices($period);
        $topServicios = array_map(function($srv) {
            return [
                'nombre' => $srv['name'],
                'citas' => (int)$srv['total_uses'],
                'ingreso' => (float)$srv['revenue']
            ];
        }, $topServiciosRaw);

        // 5. Rendimiento profesionales
        $profesionalesRaw = $this->repository->getProfessionalPerformance($period);
        $profesionales = array_map(function($prof) {
            return [
                'nombre' => trim($prof['first_name'] . ' ' . $prof['last_name']),
                'citas' => (int)$prof['completed_appointments'],
                'ingreso' => (float)$prof['generated_revenue'],
                'rating' => (float)($prof['rating'] ?? 0)
            ];
        }, $profesionalesRaw);

        return [
            'kpis' => $kpis,
            'categorias' => $categorias,
            'metodos_pago' => $metodosPago,
            'top_servicios' => $topServicios,
            'profesionales' => $profesionales
        ];
    }
}
