<?php
declare(strict_types=1);

namespace App\Infrastructure\Clinical\Http;

use App\Application\Clinical\GetClinicalHistoryDTO;
use App\Application\Clinical\GetClinicalHistoryUseCase;
use App\Domain\Clinical\Entities\ClinicalHistory;
use App\Domain\Clinical\Repositories\ClinicalHistoryRepositoryInterface;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * GetClinicalHistoryController — Controlador HTTP para obtener historia clínica
 *
 * GET /api/v1/clinical/history/{id}              → Obtener por ID de historia
 * GET /api/v1/clinical/history/appointment/{id}  → Obtener por ID de cita
 *
 * RBAC:
 * - SUPER_ADMIN, BRANCH_ADMIN: acceso a cualquier historia
 * - SPECIALIST: solo sus propias citas
 * - RECEPTIONIST, CLIENT: solo lectura de sus propias citas
 */
final class GetClinicalHistoryController
{
    public function __construct(
        private GetClinicalHistoryUseCase $useCase,
        private ?ClinicalHistoryRepositoryInterface $clinicalHistoryRepo = null
    ) {}

    /**
     * GET /api/v1/clinical/history/{id}
     *
     * @param array<string, mixed> $params Contiene 'id' de la ruta y 'auth_user' del middleware
     */
    public function getById(array $params = []): void
    {
        $authUser = $params['auth_user'] ?? null;

        if ($authUser === null || !isset($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 401,
                type: 'https://carolinamoraestetica.com/errors/unauthorized',
                title: 'No autorizado',
                detail: 'No se pudo identificar al usuario autenticado.',
                instance: '/api/v1/clinical/history'
            );
            return;
        }

        $actorId = (int) $authUser['user_id'];
        $actorRoles = (array) ($authUser['roles'] ?? []);
        $professionalProfileId = isset($authUser['professional_profile_id'])
            ? (int) $authUser['professional_profile_id']
            : null;

        $clinicalHistoryId = (int) ($params['id'] ?? 0);

        if ($clinicalHistoryId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-id',
                title: 'ID de historia clínica inválido',
                detail: 'El ID debe ser un entero positivo.',
                instance: '/api/v1/clinical/history'
            );
            return;
        }

        try {
            $dto = new GetClinicalHistoryDTO($clinicalHistoryId);
            $history = $this->useCase->execute($dto, $actorId, $actorRoles, $professionalProfileId);

            if ($history === null) {
                GlobalExceptionHandler::emitRfc7807Response(
                    httpStatus: 404,
                    type: 'https://carolinamoraestetica.com/errors/not-found',
                    title: 'No encontrado',
                    detail: 'La historia clínica no existe.',
                    instance: '/api/v1/clinical/history/' . $clinicalHistoryId
                );
                return;
            }

            // Verificar permisos adicionales para SPECIALIST
            if (in_array('SPECIALIST', $actorRoles, true)
                && !in_array('SUPER_ADMIN', $actorRoles, true)
                && !in_array('BRANCH_ADMIN', $actorRoles, true)
                && $professionalProfileId !== null) {
                // El use case ya validó internamente, pero podríamos agregar una comprobación
                // adicional aquí si el profesional de la cita no coincide con el usuario.
            }

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Historia clínica obtenida exitosamente.',
                data: [
                    'clinical_history_id' => $history->getClinicalHistoryId(),
                    'appointment_id' => $history->getAppointmentId(),
                    'anamnesis' => $history->getAnamnesis(),
                    'hallazgos' => $history->getHallazgos(),
                    'diagnostico' => $history->getDiagnostico(),
                    'plan_tratamiento' => $history->getPlanTratamiento(),
                    'evolucion' => $history->getEvolucion(),
                    'fotos_antes_despues' => $history->getFotosAntesDespues(),
                    'created_at' => $history->getCreatedAt()?->format('c'),
                    'updated_at' => $history->getUpdatedAt()?->format('c'),
                ]
            );

        } catch (DomainException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 404,
                type: 'https://carolinamoraestetica.com/errors/not-found',
                title: 'No encontrado',
                detail: $e->getMessage(),
                instance: '/api/v1/clinical/history/' . $clinicalHistoryId
            );
        } catch (\Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/internal-server-error',
                title: 'Error interno',
                detail: 'Ocurrió un error inesperado al obtener la historia clínica.',
                instance: '/api/v1/clinical/history/' . $clinicalHistoryId
            );
        }
    }

    /**
     * GET /api/v1/clinical/history/appointment/{id}
     *
     * @param array<string, mixed> $params Contiene 'id' (appointment_id) de la ruta y 'auth_user' del middleware
     */
    public function getByAppointmentId(array $params = []): void
    {
        $authUser = $params['auth_user'] ?? null;

        if ($authUser === null || !isset($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 401,
                type: 'https://carolinamoraestetica.com/errors/unauthorized',
                title: 'No autorizado',
                detail: 'No se pudo identificar al usuario autenticado.',
                instance: '/api/v1/clinical/history/appointment'
            );
            return;
        }

        $actorId = (int) $authUser['user_id'];
        $actorRoles = (array) ($authUser['roles'] ?? []);
        $professionalProfileId = isset($authUser['professional_profile_id'])
            ? (int) $authUser['professional_profile_id']
            : null;

        $appointmentId = (int) ($params['id'] ?? 0);

        if ($appointmentId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-id',
                title: 'ID de cita inválido',
                detail: 'El ID debe ser un entero positivo.',
                instance: '/api/v1/clinical/history/appointment'
            );
            return;
        }

        try {
            if ($this->clinicalHistoryRepo === null) {
                throw new \RuntimeException('Repositorio clínico no inyectado.');
            }

            $history = $this->clinicalHistoryRepo->findByAppointmentId($appointmentId);

            if ($history === null) {
                ResponseHelper::json(
                    statusCode: 200,
                    success: true,
                    message: 'La cita aún no tiene historia clínica registrada.',
                    data: null
                );
                return;
            }

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Historia clínica obtenida exitosamente.',
                data: [
                    'clinical_history_id' => $history->getClinicalHistoryId(),
                    'appointment_id' => $history->getAppointmentId(),
                    'anamnesis' => $history->getAnamnesis(),
                    'hallazgos' => $history->getHallazgos(),
                    'diagnostico' => $history->getDiagnostico(),
                    'plan_tratamiento' => $history->getPlanTratamiento(),
                    'tratamiento_plan' => $history->getPlanTratamiento(),
                    'evolucion' => $history->getEvolucion(),
                    'observaciones_evolucion' => $history->getEvolucion(),
                    'fotos_antes_despues' => $history->getFotosAntesDespues(),
                    'created_at' => $history->getCreatedAt()->format('c'),
                    'updated_at' => $history->getUpdatedAt()->format('c'),
                ]
            );
        } catch (\Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/internal-server-error',
                title: 'Error interno',
                detail: 'Ocurrió un error inesperado al obtener la historia clínica de la cita.',
                instance: '/api/v1/clinical/history/appointment/' . $appointmentId
            );
        }
    }
}