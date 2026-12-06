<?php
declare(strict_types=1);

namespace App\Infrastructure\Booking\Http;

use App\Domain\Booking\Repositories\AppointmentStatusRepositoryInterface;
use App\Infrastructure\Shared\Helpers\ResponseHelper;

/**
 * AppointmentStatusController
 *
 * Controlador HTTP para el endpoint GET /api/v1/booking/appointment-statuses.
 * Devuelve el catálogo dinámico de estados de cita para consumo del frontend.
 *
 * Cumple:
 *  - Skill 1  — strict_types, inyección por constructor
 *  - Skill 10 — Respuesta JSON RFC 7807 consistente
 */
final class AppointmentStatusController
{
    public function __construct(
        private readonly AppointmentStatusRepositoryInterface $statusRepository
    ) {}

    /**
     * Maneja la petición GET /api/v1/booking/appointment-statuses.
     *
     * @param array<string, string> $params Parámetros de ruta inyectados por el Router.
     */
    public function handle(array $params = []): void
    {
        try {
            $statuses = $this->statusRepository->findAllActive();

            $data = array_map(function ($status) {
                return [
                    'status_id'     => (int) $status->getStatusId(),
                    'status_code'   => $status->getStatusCode(),
                    'label'         => $status->getLabel(),
                    'description'   => $status->getDescription(),
                    'color_hex'     => $status->getColorHex(),
                    'display_order' => (int) $status->getDisplayOrder(),
                    'blocks_schedule' => (bool) $status->getBlocksSchedule(),
                    'is_final_state'  => (bool) $status->getIsFinalState(),
                    'is_active'       => (bool) $status->getIsActive(),
                ];
            }, $statuses);

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Estados de cita obtenidos exitosamente.',
                data: $data
            );
        } catch (\Throwable $e) {
            ResponseHelper::json(
                statusCode: 500,
                success: false,
                message: 'Error interno al consultar los estados de cita.',
                data: []
            );
        }
    }
}