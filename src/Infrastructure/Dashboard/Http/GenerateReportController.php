<?php
declare(strict_types=1);

namespace App\Infrastructure\Dashboard\Http;

use App\Application\Dashboard\Reports\GenerateCustomReportUseCase;
use App\Application\Dashboard\Reports\GenerateReportDTO;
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
            $input = $this->requestData();
            if ($input === null) {
                return;
            }

            $reportType = trim((string)($input['reportType'] ?? ''));
            $startDateStr = trim((string)($input['startDate'] ?? ''));
            $endDateStr = trim((string)($input['endDate'] ?? ''));
            $authUser = $params['auth_user'] ?? [];
            $actorId = (int)($authUser['user_id'] ?? 0);
            $actorRoles = $authUser['roles'] ?? [];
            if (!\is_array($actorRoles)) {
                $actorRoles = [$authUser['role'] ?? $actorRoles];
            }
            $actorRoles = array_values(array_unique(array_filter(array_map(
                static fn($role): string => strtoupper(trim((string)$role)),
                $actorRoles
            ))));

            if (array_intersect($actorRoles, ['SUPER_ADMIN', 'MANAGER']) === []) {
                ResponseHelper::json(
                    statusCode: 403,
                    success: false,
                    message: 'No tienes permisos para generar reportes analíticos.'
                );
                return;
            }

            if ($reportType === '' || $startDateStr === '' || $endDateStr === '') {
                ResponseHelper::json(
                    statusCode: 400,
                    success: false,
                    message: 'Faltan campos obligatorios: reportType, startDate, endDate'
                );
                return;
            }
            if ($actorId < 1) {
                ResponseHelper::json(
                    statusCode: 401,
                    success: false,
                    message: 'La sesión no contiene una identidad autenticada válida.'
                );
                return;
            }

            $dto = GenerateReportDTO::fromArray($input, $actorId, $actorRoles);

            $validationErrors = $dto->validate();
            if (!empty($validationErrors)) {
                ResponseHelper::json(
                    statusCode: 400,
                    success: false,
                    message: 'Errores de validación: ' . implode(', ', $validationErrors)
                );
                return;
            }

            $result = $this->generateReportUseCase->execute($dto);

            if ($result->hasError()) {
                ResponseHelper::json(
                    statusCode: 403,
                    success: false,
                    message: $result->errorMessage ?? 'Error al generar el reporte'
                );
                return;
            }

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
                message: 'No fue posible generar el reporte. Inténtalo nuevamente.'
            );
        }
    }

    private function requestData(): ?array
    {
        if ($_POST !== []) {
            return $_POST;
        }

        $rawBody = file_get_contents('php://input');
        $data = json_decode($rawBody === false ? '' : $rawBody, true);
        if (!\is_array($data)) {
            ResponseHelper::json(
                statusCode: 400,
                success: false,
                message: 'El cuerpo de la solicitud debe ser un objeto JSON válido.'
            );
            return null;
        }

        return $data;
    }
}