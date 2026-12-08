<?php
declare(strict_types=1);

namespace App\Application\Dashboard\Reports;

use App\Application\Dashboard\Reports\GenerateReportDTO;
use App\Application\Dashboard\Reports\ReportResult;
use PhpOffice\Spreadsheet\Spreadsheet;
use PhpOffice\Spreadsheet\Writer\Xlsx;

final class ExcelReportGenerator implements ReportGeneratorInterface
{
    public function generate(GenerateReportDTO $dto): ReportResult
    {
        // Obtener datos crudos del use case
        $data = $this->getReportData($dto);

        if ($data instanceof ReportResult) {
            return $data;
        }

        // Generar archivo Excel/CSV
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Configurar encabezados y datos según tipo de reporte
        $this->setupExcelSheet($sheet, $data, $dto);

        // Ajustar ancho de columnas
        $lastColumn = $sheet->getHighestColumn();
        for ($col = 'A'; $col <= $lastColumn; $col++) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Generar contenido CSV para compatibilidad inmediata
        $csvContent = $this->generateExcelCsv($data, $dto);

        $writer = new Xlsx($spreadsheet);
        $tempFile = sys_get_temp_dir() . '/reporte_' . $dto->reportType . '_' . $dto->startDate->format('Ymd') . '.xlsx';
        $writer->save($tempFile);
        $xlsxContent = file_get_contents($tempFile);
        unlink($tempFile);

        return ReportResult::success(
            $dto->reportType,
            'excel',
            'reporte-' . $dto->reportType . '-' . $dto->startDate->format('Ymd') . '.xlsx',
            [
                'xlsx' => $xlsxContent,
                'csv' => $csvContent,
                'message' => 'Archivo Excel generado exitosamente'
            ]
        );
    }

    private function getReportData(GenerateReportDTO $dto): ReportResult|mixed
    {
        // En la práctica, el use case ya habría consultado los repositorios
        return null;
    }

    private function setupExcelSheet(mixed $sheet, mixed $data, GenerateReportDTO $dto): void
    {
        $reportType = $dto->reportType;
        $startDate = $dto->startDate->format('Y-m-d');
        $endDate = $dto->endDate->format('Y-m-d');

        // Título del reporte
        $sheet->setCellValue('A1', 'Estética Carolina Mora');
        $sheet->setCellValue('A2', 'Reporte Analítico Personalizado');
        $sheet->setCellValue('A3', 'Periodo: ' . $startDate . ' - ' . $endDate);
        $sheet->mergeCells('A3:C3');

        // Encabezados según tipo de reporte
        $headers = match ($reportType) {
            'income_summary' => ['KPI', 'Valor'],
            'professional_performance' => ['Profesional', 'Citas', 'Ingresos', 'Ticket Promedio'],
            'service_demand' => ['Servicio', 'Veces Solicitado', 'Ingresos Generados'],
            'client_retention' => ['Metrica', 'Valor'],
            'appointments_detail' => ['Cita #', 'Fecha', 'Cliente', 'Profesional', 'Servicio', 'Estado', 'Monto'],
            default => ['Campo', 'Valor']
        };

        $row = 5;
        foreach ($headers as $colIdx => $header) {
            $sheet->setCellValue(chr(64 + $colIdx) . $row, $header);
        }

        // Datos según tipo de reporte
        $row = 6;
        $data = match ($reportType) {
            'income_summary' => $data['kpis'] ?? [],
            'professional_performance' => $data ?? [],
            'service_demand' => $data ?? [],
            'client_retention' => $data ?? [],
            'appointments_detail' => $data['citas'] ?? [],
            default => []
        };

        foreach ($data as $colIdx => $item) {
            foreach ($item as $field => $value) {
                $cellLetter = chr(64 + $colIdx) . $row;
                $sheet->setCellValue($cellLetter, $value);
            }
            $row++;
        }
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

        // Agregar datos según tipo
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