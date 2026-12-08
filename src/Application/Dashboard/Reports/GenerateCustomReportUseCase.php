<?php
declare(strict_types=1);

namespace App\Application\Dashboard\Reports;

use App\Application\Shared\Validators\ValidatorInterface;
use App\Domain\Dashboard\Repositories\DashboardMetricsRepositoryInterface;
use App\Domain\Billing\Repositories\InvoiceRepositoryInterface;
use App\Domain\Booking\Repositories\AppointmentRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;

final class GenerateCustomReportUseCase
{
    public function __construct(
        private readonly DashboardMetricsRepositoryInterface $metricsRepository,
        private readonly InvoiceRepositoryInterface $invoiceRepository,
        private readonly AppointmentRepositoryInterface $appointmentRepository,
        private readonly ValidatorInterface $validator
    ) {}

    public function execute(GenerateReportDTO $dto): ReportResult
    {
        // 1. Aplicar validaciones de negocio del DTO
        $validationErrors = $dto->validate();
        if (!empty($validationErrors)) {
            return ReportResult::failure(
                $dto->reportType,
                $dto->format,
                'Errores de validación: ' . implode(', ', $validationErrors)
            );
        }

        // 2. Verificar permisos RBAC según tipo de reporte
        if (!$this->hasReportPermission($dto)) {
            return ReportResult::failure(
                $dto->reportType,
                $dto->format,
                'No tiene permisos para generar este tipo de reporte'
            );
        }

        // 3. Consultar datos base según el tipo de reporte
        $reportData = match ($dto->reportType) {
            'income_summary' => $this->generateIncomeSummary($dto),
            'professional_performance' => $this->generateProfessionalPerformance($dto),
            'service_demand' => $this->generateServiceDemand($dto),
            'client_retention' => $this->generateClientRetention($dto),
            'appointments_detail' => $this->generateAppointmentsDetail($dto),
            default => throw new DomainException("Tipo de reporte no implementado: {$dto->reportType}")
        };

        if ($reportData instanceof ReportResult && $reportData->hasError()) {
            return $reportData;
        }

        // 4. Formatear según el formato solicitado
        return $this->formatReport($dto, $reportData);
    }

    private function hasReportPermission(GenerateReportDTO $dto): bool
    {
        // Reportes financieros y de rendimiento solo para SUPER_ADMIN y BRANCH_ADMIN
        $restrictedTypes = [
            'income_summary',
            'professional_performance',
            'client_retention'
        ];

        if (in_array($dto->reportType, $restrictedTypes, true)) {
            $allowedRoles = ['SUPER_ADMIN', 'BRANCH_ADMIN'];
            return !empty(array_intersect($dto->actorRoles, $allowedRoles));
        }

        // Demás tipos son accesibles para roles más amplios
        return true;
    }

    private function generateIncomeSummary(GenerateReportDTO $dto): mixed
    {
        // KPIs de ingresos en rango de fechas con filtros opcionales
        $metrics = $this->metricsRepository->getMetricsByRange(
            $dto->startDate,
            $dto->endDate,
            $dto->branchId,
            $dto->professionalId
        );

        // Incluir desglose por método de pago si es necesario
        $paymentsByMethod = $this->invoiceRepository->findPaymentsByMethodRange(
            $dto->startDate,
            $dto->endDate,
            $dto->branchId
        );

        return [
            'kpis' => [
                'ingresos_totales' => (float)($metrics['revenue'] ?? 0),
                'citas_atendidas' => (int)($metrics['total_appointments'] ?? 0),
                'clientes_unicos' => (int)($metrics['unique_clients'] ?? 0),
                'ticket_promedio' => (int)($metrics['total_appointments'] > 0 ? ($metrics['revenue'] ?? 0) / ($metrics['total_appointments'] ?? 1) : 0),
            ],
            'periodo' => [
                'desde' => $dto->startDate->format('Y-m-d'),
                'hasta' => $dto->endDate->format('Y-m-d'),
            ],
            'desglose_por_metodo' => $paymentsByMethod,
            'filtros_aplicados' => [
                'sucursal' => $dto->branchId,
                'profesional' => $dto->professionalId,
                'estado' => $dto->status,
            ]
        ];
    }

    private function generateProfessionalPerformance(GenerateReportDTO $dto): mixed
    {
        // Rendimiento por profesional en el rango de fechas
        $performance = $this->metricsRepository->getProfessionalPerformanceByRange(
            $dto->startDate,
            $dto->endDate,
            $dto->branchId
        );

        // Filtrar por profesional específico si se indicó
        if ($dto->professionalId !== null && isset($performance[$dto->professionalId])) {
            $performance = [$dto->professionalId => $performance[$dto->professionalId]];
        }

        return $performance;
    }

    private function generateServiceDemand(GenerateReportDTO $dto): mixed
    {
        // Servicios más demandados en el rango
        $services = $this->metricsRepository->getTopServicesByRange(
            $dto->startDate,
            $dto->endDate,
            $dto->branchId,
            limit: 20
        );

        // Agregar filtro por categoría si el repositorio lo soporta
        return $services;
    }

    private function generateClientRetention(GenerateReportDTO $dto): mixed
    {
        // Análisis de retención de clientes
        $retention = $this->metricsRepository->getClientRetentionMetrics(
            $dto->startDate,
            $dto->endDate,
            $dto->branchId
        );

        return $retention;
    }

    private function generateAppointmentsDetail(GenerateReportDTO $dto): mixed
    {
        // Detalle completo de citas en el rango
        $appointments = $this->appointmentRepository->findByDateRangeAndFilters(
            $dto->startDate,
            $dto->endDate,
            branchId: $dto->branchId,
            professionalId: $dto->professionalId,
            status: $dto->status
        );

        return [
            'citas' => $appointments,
            'total' => count($appointments),
            'resumen' => [
                'por_estado' => $this->countAppointmentsByStatus($appointments),
                'por_profesional' => $this->countByProfessional($appointments),
            ]
        ];
    }

    private function countAppointmentsByStatus(array $appointments): array
    {
        $counts = [];
        foreach ($appointments as $apt) {
            $status = $apt->getStatusCode() ?? 'unknown';
            $counts[$status] = ($counts[$status] ?? 0) + 1;
        }
        return $counts;
    }

    private function countByProfessional(array $appointments): array
    {
        $counts = [];
        foreach ($appointments as $apt) {
            $profId = $apt->getProfessionalProfileId() ?? 0;
            $counts[$profId] = ($counts[$profId] ?? 0) + 1;
        }
        return $counts;
    }

    private function formatReport(GenerateReportDTO $dto, mixed $data): ReportResult
    {
        return match ($dto->format) {
            'json' => self::formatAsJson($data, $dto),
            'pdf' => self::formatAsPdf($data, $dto),
            'excel' => self::formatAsExcel($data, $dto),
            default => ReportResult::failure(
                $dto->reportType,
                $dto->format,
                "Formato no soportado: {$dto->format}"
            )
        };
    }

    private function formatAsJson(mixed $data, GenerateReportDTO $dto): ReportResult
    {
        $jsonData = match ($dto->reportType) {
            'income_summary' => [
                'tipo' => 'Resumen de Ingresos',
                'periodo' => [
                    'desde' => $dto->startDate->format('Y-m-d'),
                    'hasta' => $dto->endDate->format('Y-m-d'),
                ],
                'datos' => $data
            ],
            'professional_performance' => [
                'tipo' => 'Rendimiento Profesional',
                'periodo' => [
                    'desde' => $dto->startDate->format('Y-m-d'),
                    'hasta' => $dto->endDate->format('Y-m-d'),
                ],
                'datos' => $data
            ],
            'service_demand' => [
                'tipo' => 'Demanda de Servicios',
                'periodo' => [
                    'desde' => $dto->startDate->format('Y-m-d'),
                    'hasta' => $dto->endDate->format('Y-m-d'),
                ],
                'datos' => $data
            ],
            'client_retention' => [
                'tipo' => 'Retención de Clientes',
                'periodo' => [
                    'desde' => $dto->startDate->format('Y-m-d'),
                    'hasta' => $dto->endDate->format('Y-m-d'),
                ],
                'datos' => $data
            ],
            'appointments_detail' => [
                'tipo' => 'Detalle de Citas',
                'periodo' => [
                    'desde' => $dto->startDate->format('Y-m-d'),
                    'hasta' => $dto->endDate->format('Y-m-d'),
                ],
                'datos' => $data
            ],
            default => $data
        };

        // Detectar si no hay datos para mostrar
        $hasData = $this->checkHasData($data, $dto->reportType);

        return new ReportResult(
            reportType: $dto->reportType,
            format: 'json',
            contentType: 'application/json',
            contentDisposition: 'inline; filename="reporte-' . $dto->reportType . '-' . $dto->startDate->format('Ymd') . '.json"',
            fileName: "reporte-{$dto->reportType}-{$dto->startDate->format('Ymd')}.json",
            data: $jsonData,
            hasData: $hasData
        );
    }

    /**
     * Verifica si el reporte tiene datos significativos para mostrar.
     */
    private function checkHasData(mixed $data, string $reportType): bool
    {
        return match ($reportType) {
            'income_summary' => !empty($data['kpis']['ingresos_totales']) || ($data['kpis']['ingresos_totales'] ?? 0) > 0,
            'professional_performance' => !empty($data) && count($data) > 0,
            'service_demand' => !empty($data) && count($data) > 0,
            'client_retention' => !empty($data['total_clients']) && ($data['total_clients'] ?? 0) > 0,
            'appointments_detail' => !empty($data['citas']) && count($data['citas']) > 0,
            default => !empty($data)
        };
    }

    private function formatAsPdf(mixed $data, GenerateReportDTO $dto): ReportResult
    {
        // Usar Dompdf o TCPDF para generar PDF con diseño corporativo
        // Por ahora devolvemos estructura; la librería se integra en la Fase 3
        $htmlContent = $this->generatePdfHtml($data, $dto);

        $hasData = $this->checkHasData($data, $dto->reportType);

        return new ReportResult(
            reportType: $dto->reportType,
            format: 'pdf',
            contentType: 'application/pdf',
            contentDisposition: 'attachment; filename="reporte-' . $dto->reportType . '-' . $dto->startDate->format('Ymd') . '.pdf"',
            fileName: "reporte-{$dto->reportType}-{$dto->startDate->format('Ymd')}.pdf",
            data: [
                'html' => $htmlContent,
                'message' => $hasData ? 'PDF generado exitosamente' : 'No hay información para mostrar en el periodo seleccionado'
            ],
            hasData: $hasData
        );
    }

    private function generatePdfHtml(mixed $data, GenerateReportDTO $dto): string
    {
        $reportType = $dto->reportType;
        $startDate = $dto->startDate->format('Y-m-d');
        $endDate = $dto->endDate->format('Y-m-d');

        $html = '<!DOCTYPE html>
<html lang="es" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte - Estética Carolina Mora</title>
    <style>
        @page {
            size: A4;
            margin: 20mm 25mm 20mm 25mm;
        }
        @media print {
            body {-webkit-print-color-adjust: exact; print-color-adjust: exact;}
        }
        body {
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
            font-size: 10pt;
            color: #333;
            background: white;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #6f42c1;
            padding-bottom: 15px;
            color: #6f42c1;
        }
        .header h1 {
            font-size: 20pt;
            font-weight: bold;
            margin: 5px 0;
        }
        .header p {
            font-size: 10pt;
            color: #666;
        }
        .section {
            margin-bottom: 25px;
        }
        .section h2 {
            color: #6f42c1;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 8px;
            font-size: 14pt;
            margin-top: 0;
        }
        .metadata {
            font-size: 9pt;
            color: #666;
            margin-bottom: 15px;
        }
        .metadata span {
            margin-right: 20px;
        }
        .kpi {
            display: inline-block;
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            padding: 8px 15px;
            margin-right: 10px;
            margin-bottom: 10px;
            border-radius: 4px;
            font-size: 9pt;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            border: 1px solid #dee2e6;
            padding: 8px 10px;
            font-size: 9pt;
            text-align: left;
        }
        th {
            background-color: #6f42c1;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 8pt;
            color: #999;
            border-top: 1px solid #e0e0e0;
            padding-top: 15px;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            background-color: #6f42c1;
            color: white;
            font-size: 8pt;
            border-radius: 3px;
            margin-left: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Estética Carolina Mora</h1>
        <p>Reporte Analítico Personalizado</p>
        <div class="metadata">
            <span>Periodo: ' . $startDate . ' - ' . $endDate . '</span>
            <span>Generado: ' . date('Y-m-d H:i') . '</span>
            <span>Formato: PDF</span>
        </div>
    </div>';

        // Agregar contenido según tipo de reporte
        $html .= match ($reportType) {
            'income_summary' => $this->incomeSummaryPdfSection($data, $startDate, $endDate),
            'professional_performance' => $this->professionalPerformancePdfSection($data, $startDate, $endDate),
            'service_demand' => $this->serviceDemandPdfSection($data, $startDate, $endDate),
            'client_retention' => $this->clientRetentionPdfSection($data, $startDate, $endDate),
            'appointments_detail' => $this->appointmentsDetailPdfSection($data, $startDate, $endDate),
            default => '<div class="section"><p>Tipo de reporte no disponible en vista PDF</p></div>'
        };

        $html .= '<div class="footer">
            <p>Confidencial - Estética Carolina Mora</p>
            <p>Este documento es generado automáticamente por el sistema</p>
        </div>';

        $html .= '</body></html>';

        return $html;
    }

    private function incomeSummaryPdfSection(array $data, string $startDate, string $endDate): string
    {
        $kpis = $data['kpis'] ?? [];
        $desglose = $data['desglose_por_metodo'] ?? [];

        $html = '<div class="section">
            <h2>Resumen de Ingresos</h2>
            <div style="display: flex; justify-content: space-between; flex-wrap: wrap;">
                <div class="kpi">Ingresos Totales: <strong>$' . number_format($kpis['ingresos_totales'] ?? 0, 2) . '</strong></div>
                <div class="kpi">Citas Atendidas: <strong>' . ($kpis['citas_atendidas'] ?? 0) . '</strong></div>
                <div class="kpi">Clientes Únicos: <strong>' . ($kpis['clientes_unicos'] ?? 0) . '</strong></div>
                <div class="kpi">Ticket Promedio: <strong>$' . number_format($kpis['ticket_promedio'] ?? 0, 2) . '</strong></div>
            </div>
        </div>';

        if (!empty($desglose)) {
            $html .= '<div class="section">
                <h2>Desglose por Método de Pago</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Método</th>
                            <th>Monto</th>
                            <th>%</th>
                        </tr>
                    </thead>
                    <tbody>';

            foreach ($desglose as $method) {
                $html .= '<tr>
                    <td>' . htmlspecialchars(ucfirst($method['method'] ?? '')) . '</td>
                    <td>$' . number_format($method['total'] ?? 0, 2) . '</td>
                    <td>' . (int)($method['percentage'] ?? 0) . '%</td>
                </tr>';
            }

            $html .= '</tbody>
                </table>
            </div>';
        }

        $html .= '<div class="section">
            <h2>Filtros Aplicados</h2>
            <p>Periodo: ' . $startDate . ' - ' . $endDate . '</p>
            <p>Sucursal: ' . ($data['filtros_aplicados']['sucursal'] ?? 'Todas') . '</p>
            <p>Profesional: ' . ($data['filtros_aplicados']['profesional'] ?? 'Todos') . '</p>
        </div>';

        return $html;
    }

    private function professionalPerformancePdfSection(array $data, string $startDate, string $endDate): string
    {
        $html = '<div class="section">
            <h2>Rendimiento por Profesional</h2>
            <table>
                <thead>
                    <tr>
                        <th>Profesional</th>
                        <th>Citas</th>
                        <th>Ingresos</th>
                        <th>Ticket Promedio</th>
                    </tr>
                </thead>
                <tbody>';

        foreach ($data as $prof) {
            $nombre = htmlspecialchars($prof['nombre'] ?? 'Sin nombre');
            $citas = (int)($prof['citas'] ?? 0);
            $ingresos = number_format($prof['ingreso'] ?? 0, 2);
            $ticket = $citas > 0 ? number_format(($prof['ingreso'] ?? 0) / $citas, 2) : '0.00';

            $html .= '<tr>
                <td>' . $nombre . '</td>
                <td>' . $citas . '</td>
                <td>$' . $ingresos . '</td>
                <td>$' . $ticket . '</td>
            </tr>';
        }

        $html .= '</tbody>
            </table>
        </div>';

        $html .= '<div class="section">
            <h2>Filtros Aplicados</h2>
            <p>Periodo: ' . $startDate . ' - ' . $endDate . '</p>
        </div>';

        return $html;
    }

    private function serviceDemandPdfSection(array $data, string $startDate, string $endDate): string
    {
        $html = '<div class="section">
            <h2>Demanda de Servicios</h2>
            <table>
                <thead>
                    <tr>
                        <th>Servicio</th>
                        <th>Veces Solicitado</th>
                        <th>Ingresos Generados</th>
                    </tr>
                </thead>
                <tbody>';

        foreach ($data as $service) {
            $nombre = htmlspecialchars($service['name'] ?? 'Sin nombre');
            $veces = (int)($service['total_uses'] ?? 0);
            $ingresos = number_format($service['revenue'] ?? 0, 2);

            $html .= '<tr>
                <td>' . $nombre . '</td>
                <td>' . $veces . '</td>
                <td>$' . $ingresos . '</td>
            </tr>';
        }

        $html .= '</tbody>
            </table>
        </div>';

        $html .= '<div class="section">
            <h2>Filtros Aplicados</h2>
            <p>Periodo: ' . $startDate . ' - ' . $endDate . '</p>
        </div>';

        return $html;
    }

    private function clientRetentionPdfSection(array $data, string $startDate, string $endDate): string
    {
        $html = '<div class="section">
            <h2>Retención de Clientes</h2>
            <p>Este reporte muestra el análisis de retención de clientes en el periodo seleccionado.</p>
            <dl>
                <dt>Clientes Totales</dt>
                <dd>' . ($data['total_clients'] ?? 0) . '</dd>
                <dt>Clientes Recurrentes</dt>
                <dd>' . ($data['recurring_clients'] ?? 0) . '</dd>
                <dt>Porcentaje de Retención</dt>
                <dd>' . number_format(($data['retention_rate'] ?? 0) * 100, 1) . '%</dd>
            </dl>
        </div>';

        $html .= '<div class="section">
            <h2>Filtros Aplicados</h2>
            <p>Periodo: ' . $startDate . ' - ' . $endDate . '</p>
        </div>';

        return $html;
    }

    private function appointmentsDetailPdfSection(array $data, string $startDate, string $endDate): string
    {
        $appointments = $data['citas'] ?? [];
        $total = $data['total'] ?? count($appointments);

        $html = '<div class="section">
            <h2>Detalle de Citas (' . $total . ' registros)</h2>
            <table>
                <thead>
                    <tr>
                        <th>Cita #</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Profesional</th>
                        <th>Servicio</th>
                        <th>Estado</th>
                        <th>Monto</th>
                    </tr>
                </thead>
                <tbody>';

        foreach ($appointments as $idx => $apt) {
            $citaNum = $idx + 1;
            $fecha = $apt->getCreatedAt() ? $apt->getCreatedAt()->format('Y-m-d') : 'N/A';
            $cliente = htmlspecialchars($apt->getClientProfile()['name'] ?? 'N/A' ?? 'N/A');
            $profesional = htmlspecialchars($apt->getProfessionalProfile()['name'] ?? 'N/A');
            $servicio = htmlspecialchars($apt->getService()['name'] ?? 'N/A');
            $estado = htmlspecialchars($apt->getStatusCode() ?? 'N/A');
            $monto = number_format($apt->getTotalAmount() ?? 0, 2);

            $html .= '<tr>
                <td>' . $citaNum . '</td>
                <td>' . $fecha . '</td>
                <td>' . $cliente . '</td>
                <td>' . $profesional . '</td>
                <td>' . $servicio . '</td>
                <td>' . $estado . '</td>
                <td>$' . $monto . '</td>
            </tr>';
        }

        $html .= '</tbody>
            </table>
        </div>';

        $html .= '<div class="section">
            <h2>Filtros Aplicados</h2>
            <p>Periodo: ' . $startDate . ' - ' . $endDate . '</p>
        </div>';

        return $html;
    }

    private function formatAsExcel(mixed $data, GenerateReportDTO $dto): ReportResult
    {
        // Usar PhpSpreadsheet o generar CSV/XLSX nativo
        // Por ahora generamos estructura CSV para exportación inmediata
        $csvContent = $this->generateExcelCsv($data, $dto);

        $hasData = $this->checkHasData($data, $dto->reportType);

        return new ReportResult(
            reportType: $dto->reportType,
            format: 'excel',
            contentType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            contentDisposition: 'attachment; filename="reporte-' . $dto->reportType . '-' . $dto->startDate->format('Ymd') . '.xlsx"',
            fileName: "reporte-{$dto->reportType}-{$dto->startDate->format('Ymd')}.xlsx",
            data: [
                'csv' => $csvContent,
                'message' => $hasData ? 'Archivo CSV generado para importación a Excel' : 'No hay información para mostrar en el periodo seleccionado'
            ],
            hasData: $hasData
        );
    }

    private function generateExcelCsv(mixed $data, GenerateReportDTO $dto): string
    {
        $reportType = $dto->reportType;
        $startDate = $dto->startDate->format('Y-m-d');
        $endDate = $dto->endDate->format('Y-m-d');

        $csv = "Reporte: {$reportType}\n";
        $csv .= "Periodo: {$startDate} - {$endDate}\n";
        $csv .= "Generado: " . date('Y-m-d H:i') . "\n";
        $csv .= "========================================\n\n";

        // Agregar encabezados y datos según tipo
        switch ($reportType) {
            case 'income_summary':
                $csv .= "KPI,Valor\n";
                $csv .= "Ingresos Totales," . number_format($data['kpis']['ingresos_totales'] ?? 0, 2) . "\n";
                $csv .= "Citas Atendidas," . ($data['kpis']['citas_atendidas'] ?? 0) . "\n";
                $csv .= "Clientes Únicos," . ($data['kpis']['clientes_unicos'] ?? 0) . "\n";
                $csv .= "Ticket Promedio," . number_format($data['kpis']['ticket_promedio'] ?? 0, 2) . "\n";
                break;

            case 'professional_performance':
                $csv .= "Profesional,Citas,Ingresos,Ticket Promedio\n";
                foreach ($data as $prof) {
                    $nombre = str_replace(',', ';', $prof['nombre'] ?? 'Sin nombre');
                    $citas = (int)($prof['citas'] ?? 0);
                    $ingresos = number_format($prof['ingreso'] ?? 0, 2);
                    $ticket = $citas > 0 ? number_format(($prof['ingreso'] ?? 0) / $citas, 2) : '0.00';
                    $csv .= "{$nombre},{$citas},{$ingresos},{$ticket}\n";
                }
                break;

            case 'service_demand':
                $csv .= "Servicio,Veces Solicitado,Ingresos\n";
                foreach ($data as $service) {
                    $nombre = str_replace(',', ';', $service['name'] ?? 'Sin nombre');
                    $veces = (int)($service['total_uses'] ?? 0);
                    $ingresos = number_format($service['revenue'] ?? 0, 2);
                    $csv .= "{$nombre},{$veces},{$ingresos}\n";
                }
                break;

            case 'client_retention':
                $csv .= "Metrica,Valor\n";
                $csv .= "Clientes Totales," . ($data['total_clients'] ?? 0) . "\n";
                $csv .= "Clientes Recurrentes," . ($data['recurring_clients'] ?? 0) . "\n";
                $csv .= "Porcentaje Retención," . number_format(($data['retention_rate'] ?? 0) * 100, 1) . "\n";
                break;

            case 'appointments_detail':
                $csv .= "Cita#,Fecha,Cliente,Profesional,Servicio,Estado,Monto\n";
                foreach ($data['citas'] as $idx => $apt) {
                    $citaNum = $idx + 1;
                    $fecha = $apt->getCreatedAt() ? $apt->getCreatedAt()->format('Y-m-d') : 'N/A';
                    $cliente = str_replace(',', ';', $apt->getClientProfile()['name'] ?? 'N/A');
                    $profesional = str_replace(',', ';', $apt->getProfessionalProfile()['name'] ?? 'N/A');
                    $servicio = str_replace(',', ';', $apt->getService()['name'] ?? 'N/A');
                    $estado = $apt->getStatusCode() ?? 'N/A';
                    $monto = number_format($apt->getTotalAmount() ?? 0, 2);
                    $csv .= "{$citaNum},{fecha},{cliente},{profesional},{servicio},{estado},{$monto}\n";
                }
                break;

            default:
                $csv .= "Tipo de reporte: {$reportType}\n";
                $csv .= "Periodo: {$startDate} - {$endDate}\n";
        }

        $csv .= "\n========================================\n";
        $csv .= "Estética Carolina Mora - Reporte Generado Automáticamente";

        return $csv;
    }
}