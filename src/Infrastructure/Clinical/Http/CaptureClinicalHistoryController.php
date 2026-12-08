<?php
declare(strict_types=1);

namespace App\Infrastructure\Clinical\Http;

use App\Application\Clinical\CaptureClinicalHistoryDTO;
use App\Application\Clinical\CaptureClinicalHistoryUseCase;
use App\Domain\Clinical\Entities\ClinicalHistory;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Domain\Shared\Exceptions\DomainException;
use InvalidArgumentException;

/**
 * CaptureClinicalHistoryController — Controlador HTTP para crear/actualizar historia clínica
 *
 * POST   /api/v1/clinical/history           → Crear nueva historia clínica
 * PUT    /api/v1/clinical/history/{id}      → Actualizar historia clínica existente
 *
 * RBAC:
 * - SUPER_ADMIN, BRANCH_ADMIN: acceso a cualquier historia
 * - SPECIALIST: solo sus propias citas (validado en use case)
 * - RECEPTIONIST: solo lectura (GET)
 */
final class CaptureClinicalHistoryController
{
    public function __construct(
        private CaptureClinicalHistoryUseCase $useCase
    ) {}

    /**
     * POST /api/v1/clinical/history
     *
     * @param array<string, mixed> $params Contiene 'auth_user' del middleware
     */
    public function create(array $params = []): void
    {
        $this->execute($params);
    }

    /**
     * PUT /api/v1/clinical/history/{id}
     *
     * @param array<string, mixed> $params Contiene 'id' de la ruta y 'auth_user' del middleware
     */
    public function update(array $params = []): void
    {
        $this->execute($params);
    }

    /**
     * Lógica común para create y update
     *
     * @param array<string, mixed> $params
     */
    private function execute(array $params): void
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

        // Leer body JSON
        $body = $params['body'] ?? null;
        if (!is_array($body)) {
            $raw = file_get_contents('php://input');
            $body = json_decode($raw ?: '', true) ?? [];
        }

        // Validar campos requeridos
        $appointmentId = (int) ($body['appointment_id'] ?? $params['appointment_id'] ?? 0);

        if ($appointmentId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-id',
                title: 'ID de cita inválido',
                detail: 'El campo appointment_id es requerido y debe ser un entero positivo.',
                instance: '/api/v1/clinical/history'
            );
            return;
        }

        // Sanitizar strings de entrada (Skill 10 - defensive casting + sanitization)
        $sanitize = static fn(?string $v): ?string => $v !== null && trim($v) !== '' ? trim($v) : null;

        $anamnesis = $sanitize($body['anamnesis'] ?? null);
        $hallazgos = $sanitize($body['hallazgos'] ?? null);
        $diagnostico = $sanitize($body['diagnostico'] ?? $hallazgos);
        $planTratamiento = $sanitize($body['tratamiento_plan'] ?? $body['plan_tratamiento'] ?? $body['planTratamiento'] ?? null);
        $evolucion = $sanitize($body['observaciones_evolucion'] ?? $body['evolucion'] ?? null);

        // Fotos antes/después: array de objetos {media_id, tipo, descripcion, fecha}
        $fotosAntesDespues = $body['fotos_antes_despues'] ?? $body['fotosAntesDespues'] ?? [];
        if (!is_array($fotosAntesDespues)) {
            $fotosAntesDespues = [];
        }

        // Validar estructura de fotos
        $validatedFotos = [];
        foreach ($fotosAntesDespues as $foto) {
            if (!is_array($foto)) {
                continue;
            }
            $mediaId = (int) ($foto['media_id'] ?? 0);
            $tipo = strtoupper(trim((string) ($foto['tipo'] ?? '')));
            $descripcion = $sanitize($foto['descripcion'] ?? null);
            $fecha = $foto['fecha'] ?? null;

            if ($mediaId <= 0 || !in_array($tipo, ['ANTES', 'DESPUES'], true)) {
                continue;
            }

            $validatedFotos[] = [
                'media_id' => $mediaId,
                'tipo' => $tipo,
                'descripcion' => $descripcion,
                'fecha' => $fecha,
            ];
        }

        try {
            $dto = new CaptureClinicalHistoryDTO(
                appointmentId: $appointmentId,
                anamnesis: $anamnesis,
                hallazgos: $hallazgos,
                diagnostico: $diagnostico,
                planTratamiento: $planTratamiento,
                evolucion: $evolucion,
                fotosAntesDespues: $validatedFotos
            );

            $result = $this->useCase->execute($dto, $actorId, $actorRoles, $professionalProfileId);

            $history = $result->entity;
            $created = $result->newlyCreated;

            ResponseHelper::json(
                statusCode: $created ? 201 : 200,
                success: true,
                message: $created ? 'Historia clínica creada exitosamente.' : 'Historia clínica actualizada exitosamente.',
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
                    'created' => $created,
                ]
            );

        } catch (InvalidArgumentException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-argument',
                title: 'Parámetro inválido',
                detail: $e->getMessage(),
                instance: '/api/v1/clinical/history'
            );
        } catch (DomainException $e) {
            $status = $e->getMessage() === 'No tiene permisos para editar esta historia clínica' ? 403 : 422;
            $type = $status === 403
                ? 'https://carolinamoraestetica.com/errors/forbidden'
                : 'https://carolinamoraestetica.com/errors/business-rule-conflict';
            $title = $status === 403 ? 'Acceso denegado' : 'Operación no permitida';

            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: $status,
                type: $type,
                title: $title,
                detail: $e->getMessage(),
                instance: '/api/v1/clinical/history'
            );
        } catch (\Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/internal-server-error',
                title: 'Error interno',
                detail: 'Ocurrió un error inesperado al procesar la historia clínica.',
                instance: '/api/v1/clinical/history'
            );
        }
    }
}