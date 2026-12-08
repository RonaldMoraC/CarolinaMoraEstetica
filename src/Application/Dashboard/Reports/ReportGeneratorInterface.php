<?php
declare(strict_types=1);

namespace App\Application\Dashboard\Reports;

use App\Application\Dashboard\Reports\GenerateReportDTO;

final class ReportGeneratorInterface
{
    public function generate(GenerateReportDTO $dto): ReportResult
    {
        // Método que será implementado por los exportadores específicos
        throw new \BadMethodCallException('Use a concrete export class (PdfReportGenerator, ExcelReportGenerator)');
    }
}