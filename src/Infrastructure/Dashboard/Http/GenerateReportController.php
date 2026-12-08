<?php
declare(strict_types=1);

namespace App\Infrastructure\Dashboard\Http;

use App\Application\Dashboard\Reports\GenerateCustomReportUseCase;
use App\Application\Dashboard\Reports\GenerateReportDTO;
use App\Application\Shared\Validators\ValidatorInterface;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use App\Infrastructure\Shared\Logging\AppLogger;

final class GenerateReportController
{
    public function __construct(
        private GenerateCustomReportUseCase $generateReportUseCase,
        private AppLogger $logger
    ) {}

    public function handle(array $params = []): void
    {
        try {
            // Parse input from request and build DTO using factory method
            $reportType = $_POST['reportType'] ?? 'income_summary';
            $startDateStr = $_POST['startDate'] ?? '';
            $endDateStr = $_POST['endDate'] ?? '';
            $format = $_POST['format'] ?? 'json';
            $actorId = (int)($_POST['actorId'] ?? 1);

            // Validate required fields
            if (empty($reportType) || empty($startDateStr) || empty($endDateStr)) {
                ResponseHelper::json(
                    statusCode: 400,
                    success: false,
                    message: 'Faltan campos obligatorios: reportType, startDate, endDate'
                );
                return;
            }

            // Parse dates using the DTO factory method (handles America/Bogota timezone)
            $actorRoles = $_COOKIE['user_role'] ?? '';
            if (!in_array($actorRoles, ['SUPER_ADMIN', 'BRANCH_ADMIN', 'MANAGER'], true)) {
                $actorRoles = [];
            }

            $dto = GenerateReportDTO::fromArray(
                data: [
                    'reportType' => $reportType,
                    'startDate' => $startDateStr,
                    'endDate' => $endDateStr,
                    'branchId' => $_POST['branchId'] ?? null,
                    'professionalId' => $_POST['professionalId'] ?? null,
                    'status' => $_POST['status'] ?? null,
                    'format' => $format,
                ],
                actorId: $actorId,
                actorRoles: is_array($actorRoles) ? $actorRoles : [$actorRoles]
            );

            // Validate DTO (includes RBAC checks, date range validation, etc.)
            $validationErrors = $dto->validate();
            if (!empty($validationErrors)) {
                ResponseHelper::json(
                    statusCode: 400,
                    success: false,
                    message: 'Errores de validación: ' . implode(', ', $validationErrors)
                );
                return;
            }

            // Generate report via use case
            $result = $this->generateReportUseCase->execute($dto);

            if ($result->hasError()) {
                ResponseHelper::json(
                    statusCode: 403,
                    success: false,
                    message: $result->errorMessage ?? 'Error al generar el reporte'
                );
                return;
            }

            // Return report data with appropriate headers
            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Reporte generado exitosamente',
                data: [
                    'reportType' => $result->reportType,
                    'format' => $result->format,
                    'contentType' => $result->contentType,
                    'contentDisposition' => $result->contentDisposition,
                    'fileName' => $result->fileName,
                    'hasData' => $result->hasData,
                    'data' => $result->data
                ]
            );
        } catch (\Throwable $e) {
            $this->logger->error('Error al generar reporte personalizado', [
                'exception' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            ResponseHelper::json(
                statusCode: 500,
                success: false,
                message: 'Error al generar reporte: ' . $e->getMessage()
            );
        }
    }
}