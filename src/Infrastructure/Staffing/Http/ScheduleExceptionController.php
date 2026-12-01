<?php

declare(strict_types=1);

namespace App\Infrastructure\Staffing\Http;

use App\Application\Staffing\ManageExceptions\CreateScheduleExceptionUseCase;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Staffing\Repositories\StaffingRepositoryInterface;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use Throwable;

/**
 * ScheduleExceptionController
 *
 * Controlador HTTP para la gestión de anomalías y bloqueos de agenda (excepciones).
 * Soporta operaciones POST (creación), GET (listado por profesional) y DELETE (anulación).
 *
 * Skill 1: Tipado estricto.
 * Skill 4: Manejo estandarizado RFC 7807.
 * Skill 10: Sanitización perimetral y validación de tipos.
 */
final class ScheduleExceptionController
{
    public function __construct(
        private readonly CreateScheduleExceptionUseCase $createScheduleExceptionUseCase,
        private readonly StaffingRepositoryInterface    $staffingRepository
    ) {}

    public function handle(array $params = []): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'POST');

        try {
            match ($method) {
                'GET'    => $this->listExceptions($params),
                'POST'   => $this->createException($params),
                'DELETE' => $this->deleteException($params),
                default  => ResponseHelper::json(405, false, "Método {$method} no permitido.")
            };
        } catch (DomainException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/unprocessable-entity',
                title: 'Regla de negocio no satisfecha',
                detail: $e->getMessage(),
                instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/staffing/exceptions'
            );
        } catch (Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/internal-server-error',
                title: 'Error del Servidor',
                detail: 'Ocurrió un error inesperado al procesar la excepción de horario.',
                instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/staffing/exceptions',
                extraData: ['exception' => $e->getMessage()]
            );
        }
    }

    private function listExceptions(array $params): void
    {
        $professionalId = (int) ($params['professional_id'] ?? ($_GET['professional_id'] ?? 0));
        if ($professionalId <= 0) {
            ResponseHelper::json(400, false, 'El parámetro professional_id es obligatorio para listar excepciones.');
            return;
        }

        $exceptions = $this->staffingRepository->findExceptionsByProfessional($professionalId);

        ResponseHelper::json(
            statusCode: 200,
            success: true,
            message: 'Excepciones recuperadas exitosamente.',
            data: ['exceptions' => $exceptions],
            meta: ['total' => count($exceptions)]
        );
    }

    private function createException(array $params): void
    {
        $body = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($body)) {
            $body = [];
        }

        $professionalId = (int) ($body['professional_id'] ?? $params['professional_id'] ?? $_POST['professional_id'] ?? 0);
        $holidayDate    = (string) ($body['holiday_date'] ?? $body['date'] ?? '');
        $start          = (string) ($body['start'] ?? $params['start'] ?? $_POST['start'] ?? '');
        $end            = (string) ($body['end'] ?? $params['end'] ?? $_POST['end'] ?? '');
        $rawReason      = (string) ($body['reason'] ?? $body['description'] ?? $params['reason'] ?? $_POST['reason'] ?? 'PERSONAL_TIME');
        $fullDay        = (bool) ($body['full_day'] ?? $body['block_entire_network'] ?? $params['full_day'] ?? $_POST['full_day'] ?? false);

        if ($holidayDate !== '') {
            $start = "{$holidayDate} 00:00:00";
            $end   = "{$holidayDate} 23:59:59";
            $fullDay = true;
        } elseif ($start !== '' && !str_contains($start, ':')) {
            $start = "{$start} 00:00:00";
            $end   = ($end !== '' && !str_contains($end, ':')) ? "{$end} 23:59:59" : "{$start} 23:59:59";
            $fullDay = true;
        }

        if ($professionalId <= 0 || $start === '' || $end === '') {
            ResponseHelper::json(400, false, 'Datos incompletos para registrar la excepción de horario.');
            return;
        }

        $reason = $this->mapReason($rawReason);
        $actorId = (int) ($params['auth_user']['sub'] ?? $params['auth_user']['user_id'] ?? 0);

        $exception = $this->createScheduleExceptionUseCase->execute(
            professionalId: $professionalId,
            start:          $start,
            end:            $end,
            reason:         $reason,
            fullDay:        $fullDay,
            actorId:        $actorId > 0 ? $actorId : null
        );

        ResponseHelper::json(
            statusCode: 201,
            success: true,
            message: 'Excepción de horario registrada correctamente.',
            data: [
                'professional_id' => $exception->getProfessionalId(),
                'reason'          => $exception->getBlockingReason(),
                'start'           => $exception->getTimeRange()->getStart()->format('Y-m-d H:i:s'),
                'end'             => $exception->getTimeRange()->getEnd()->format('Y-m-d H:i:s'),
                'full_day'        => $exception->isFullDayBlock(),
            ]
        );
    }

    private function deleteException(array $params): void
    {
        $exceptionId = (int) ($params['id'] ?? $params['exception_id'] ?? 0);
        if ($exceptionId <= 0) {
            ResponseHelper::json(400, false, 'El identificador de la excepción debe ser un entero positivo.');
            return;
        }

        $deleted = $this->staffingRepository->deleteExceptionById($exceptionId);
        if (!$deleted) {
            ResponseHelper::json(404, false, 'La excepción indicada no existe o ya fue eliminada.');
            return;
        }

        ResponseHelper::json(
            statusCode: 200,
            success: true,
            message: 'Excepción de horario eliminada correctamente.',
            data: ['exception_id' => $exceptionId]
        );
    }

    private function mapReason(string $input): string
    {
        $inputUpper = strtoupper(trim($input));
        if (in_array($inputUpper, ['VACATION', 'SICK_LEAVE', 'PERSONAL_TIME', 'EMERGENCY'], true)) {
            return $inputUpper;
        }

        $lower = mb_strtolower($input);
        if (str_contains($lower, 'vacaci') || str_contains($lower, 'feriado') || str_contains($lower, 'festivo')) {
            return 'VACATION';
        }
        if (str_contains($lower, 'medic') || str_contains($lower, 'salud') || str_contains($lower, 'enferm') || str_contains($lower, 'incapacidad')) {
            return 'SICK_LEAVE';
        }
        if (str_contains($lower, 'urg') || str_contains($lower, 'emergenc')) {
            return 'EMERGENCY';
        }

        return 'PERSONAL_TIME';
    }
}
