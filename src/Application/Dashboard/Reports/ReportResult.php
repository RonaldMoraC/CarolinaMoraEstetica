<?php
declare(strict_types=1);

namespace App\Application\Dashboard\Reports;

use App\Domain\Shared\ValueObjects\Money;
use DateTimeImmutable;

final class ReportResult
{
    public function __construct(
        public readonly string $reportType,
        public readonly string $format,
        public readonly string $contentType, // MIME type for HTTP response
        public readonly string $contentDisposition, // header disposition
        public readonly string $fileName, // nombre del archivo para descarga
        public readonly mixed $data, // datos del reporte (estructura dependiendo del formato)
        public readonly bool $hasData,
        public readonly ?string $errorMessage = null
    ) {}

    public static function success(
        string $reportType,
        string $format,
        string $fileName,
        mixed $data
    ): self {
        $contentTypes = [
            'json' => 'application/json',
            'pdf' => 'application/pdf',
            'excel' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];

        $dispositions = [
            'json' => 'inline; filename="' . $fileName . '"',
            'pdf' => 'attachment; filename="' . $fileName . '"',
            'excel' => 'attachment; filename="' . $fileName . '"'
        ];

        return new self(
            reportType: $reportType,
            format: $format,
            contentType: $contentTypes[$format] ?? 'application/json',
            contentDisposition: $dispositions[$format] ?? 'inline; filename="' . $fileName . '"',
            fileName: $fileName,
            data: $data,
            hasData: true
        );
    }

    public static function failure(
        string $reportType,
        string $format,
        string $errorMessage
    ): self {
        return new self(
            reportType: $reportType,
            format: $format,
            contentType: 'application/json',
            contentDisposition: 'inline; filename="error.json"',
            fileName: 'error.json',
            data: ['error' => $errorMessage],
            hasData: false,
            errorMessage: $errorMessage
        );
    }

    public function hasError(): bool
    {
        return $this->errorMessage !== null;
    }
}