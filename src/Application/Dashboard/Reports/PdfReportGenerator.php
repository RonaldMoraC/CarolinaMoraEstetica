<?php
declare(strict_types=1);

namespace App\Application\Dashboard\Reports;

use App\Application\Dashboard\Reports\GenerateReportDTO;
use App\Application\Dashboard\Reports\ReportResult;
use Dompdf\Dompdf;

final class PdfReportGenerator implements ReportGeneratorInterface
{
    public function generate(GenerateReportDTO $dto): ReportResult
    {
        // Obtener datos crudos del use case
        $data = $this->getReportData($dto);

        if ($data instanceof ReportResult) {
            return $data;
        }

        // Generar HTML y convertir a PDF
        $dompdf = new Dompdf();
        $html = $this->generatePdfHtml($data, $dto);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $pdfContent = $dompdf->output();

        return ReportResult::success(
            $dto->reportType,
            'pdf',
            'reporte-' . $dto->reportType . '-' . $dto->startDate->format('Ymd') . '.pdf',
            [
                'pdf' => $pdfContent,
                'message' => 'PDF generado exitosamente con diseño corporativo'
            ]
        );
    }

    private function getReportData(GenerateReportDTO $dto): ReportResult|mixed
    {
        // Este método normalmente sería llamado por el use case;
        // aquí simulamos la obtención de datos
        // En la práctica, el use case ya habría consultado los repositorios
        return null;
    }

    private function generatePdfHtml(mixed $data, GenerateReportDTO $dto): string
    {
        $reportType = $dto->reportType;
        $startDate = $dto->startDate->format('Y-m-d');
        $endDate = $dto->endDate->format('Y-m-d');

        ob_start();
?>
<!DOCTYPE html>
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
            <span>Periodo: <?php echo $startDate; ?> - <?php echo $endDate; ?></span>
            <span>Generado: <?php echo date('Y-m-d H:i'); ?></span>
            <span>Formato: PDF</span>
        </div>
    </div>

    <?php
    // Agregar contenido según tipo de reporte
    $html = match ($reportType) {
        'income_summary' => $this->incomeSummaryPdfSection($data ?? [], $startDate, $endDate),
        'professional_performance' => $this->professionalPerformancePdfSection($data ?? [], $startDate, $endDate),
        'service_demand' => $this->serviceDemandPdfSection($data ?? [], $startDate, $endDate),
        'client_retention' => $this->clientRetentionPdfSection($data ?? [], $startDate, $endDate),
        'appointments_detail' => $this->appointmentsDetailPdfSection($data ?? [], $startDate, $endDate),
        default => '<div class="section"><p>Tipo de reporte no disponible en vista PDF</p></div>'
    };
    echo $html;
    ?>

    <div class="footer">
        <p>Confidencial - Estética Carolina Mora</p>
        <p>Este documento es generado automáticamente por el sistema</p>
    </div>

</body>
</html>
<?php
        $html = ob_get_clean();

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
            $cliente = htmlspecialchars($apt->getClientProfile()['name'] ?? 'N/A');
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
}