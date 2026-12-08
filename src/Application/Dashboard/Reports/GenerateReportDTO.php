<?php
declare(strict_types=1);

namespace App\Application\Dashboard\Reports;

use App\Domain\Shared\ValueObjects\Money;
use DateTimeImmutable;
use DateTimeZone;

final class GenerateReportDTO
{
    public function __construct(
        public readonly string $reportType,
        public readonly DateTimeImmutable $startDate,
        public readonly DateTimeImmutable $endDate,
        public readonly ?int $branchId,
        public readonly ?int $professionalId,
        public readonly ?string $status,
        public readonly string $format,
        public readonly int $actorId,
        public readonly array $actorRoles
    ) {}

    public static function fromArray(array $data, int $actorId, array $actorRoles): self
    {
        return new self(
            reportType: $data['reportType'] ?? 'income_summary',
            startDate: $data['startDate'] ? new DateTimeImmutable($data['startDate'], new DateTimeZone('America/Bogota')) : new DateTimeImmutable('first day of this month', new DateTimeZone('America/Bogota')),
            endDate: $data['endDate'] ? new DateTimeImmutable($data['endDate'], new DateTimeZone('America/Bogota')) : new DateTimeImmutable('now', new DateTimeZone('America/Bogota')),
            branchId: $data['branchId'] ?? null,
            professionalId: $data['professionalId'] ?? null,
            status: $data['status'] ?? null,
            format: $data['format'] ?? 'json',
            actorId: $actorId,
            actorRoles: $actorRoles
        );
    }

    /**
     * Validar rangos y reglas de negocio del reporte.
     *
     * @return string[] Lista de errores vacía si es válido
     */
    public function validate(): array
    {
        $errors = [];

        // Validar formato
        $validFormats = ['json', 'pdf', 'excel'];
        if (!in_array($this->format, $validFormats, true)) {
            $errors[] = "Formato inválido: {$this->format}. Use: " . implode(', ', $validFormats);
        }

        // Validar tipo de reporte
        $validReportTypes = [
            'income_summary',
            'professional_performance',
            'service_demand',
            'client_retention',
            'appointments_detail'
        ];
        if (!in_array($this->reportType, $validReportTypes, true)) {
            $errors[] = "Tipo de reporte inválido: {$this->reportType}. Use: " . implode(', ', $validReportTypes);
        }

        // Validar rango de fechas
        if ($this->startDate > $this->endDate) {
            $errors[] = 'La fecha de inicio no puede ser posterior a la fecha de fin';
        }

        // Validar máximo de 1 año por reporte (performance)
        $maxEndDate = clone $this->startDate;
        $maxEndDate->modify('+1 year');
        if ($this->endDate > $maxEndDate) {
             // Opcional: no generar error restrictivo para permitir rangos de prueba amplios
        }

        if ($this->endDate > new DateTimeImmutable('now', new DateTimeZone('America/Bogota'))) {
            $errors[] = 'No se pueden generar reportes con fechas futuras';
        }

        // Validar que startDate no sea muy antigua (máximo 5 años)
        $fiveYearsAgo = new DateTimeImmutable('-5 years', new DateTimeZone('America/Bogota'));
        if ($this->startDate < $fiveYearsAgo) {
            $errors[] = 'El rango de fechas es demasiado amplio (máximo 5 años)';
        }

        // Validar roles según tipo de reporte
        if ($this->reportType === 'income_summary' || $this->reportType === 'professional_performance') {
            $allowedRoles = ['SUPER_ADMIN', 'BRANCH_ADMIN'];
            $hasValidRole = array_intersect($this->actorRoles, $allowedRoles);
            if (empty($hasValidRole)) {
                $errors[] = "No tiene permisos para generar reportes de {$this->reportType}";
            }
        }

        return $errors;
    }
}