<?php
declare(strict_types=1);

namespace App\Infrastructure\Booking\Http;

use App\Domain\Booking\Repositories\AppointmentRepositoryInterface;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use DateTimeImmutable;
use DateTimeZone;

/**
 * GetAppointmentsController
 *
 * Controlador HTTP para el endpoint GET /api/v1/booking/appointments.
 * Soporta:
 *   - ?date_start=YYYY-MM-DD&date_end=YYYY-MM-DD[&professional_id=X] (Calendario Maestro)
 *   - ?date=today|YYYY-MM-DD (Dashboard Administrativo)
 *
 * Cumple:
 *  - Skill 1  — strict_types, inyección por constructor
 *  - Skill 7  — DateTimeImmutable con zona America/Bogota
 *  - Skill 10 — Parámetros saneados con casteo explícito
 */
final class GetAppointmentsController
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointmentRepository
    ) {}

    /**
     * Maneja la petición GET /api/v1/booking/appointments.
     *
     * @param array<string, string> $params Parámetros de ruta inyectados por el Router.
     */
    public function handle(array $params = []): void
    {
        try {
            $tz = new DateTimeZone('America/Bogota');
            $dateStartParam = trim((string) ($_GET['date_start'] ?? ''));
            $dateEndParam   = trim((string) ($_GET['date_end'] ?? ''));
            $profIdParam    = isset($_GET['professional_id']) && $_GET['professional_id'] !== '' && $_GET['professional_id'] !== 'todos'
                ? (int) $_GET['professional_id']
                : null;

            if ($dateStartParam !== '' && $dateEndParam !== '') {
                $startParsed = DateTimeImmutable::createFromFormat('Y-m-d', $dateStartParam, $tz);
                $endParsed   = DateTimeImmutable::createFromFormat('Y-m-d', $dateEndParam, $tz);

                if ($startParsed === false || $endParsed === false) {
                    ResponseHelper::json(
                        statusCode: 400,
                        success: false,
                        message: 'Los parámetros "date_start" y "date_end" deben tener formato YYYY-MM-DD.',
                        data: []
                    );
                    return;
                }

                $appointments = $this->appointmentRepository->getAppointmentsForDateRange(
                    $startParsed->format('Y-m-d') . ' 00:00:00',
                    $endParsed->format('Y-m-d') . ' 23:59:59',
                    $profIdParam !== null && $profIdParam > 0 ? $profIdParam : null
                );

                // Enriquecer citas con servicios (N:M)
                $appointments = $this->enrichWithServices($appointments);

                ResponseHelper::json(
                    statusCode: 200,
                    success: true,
                    message: 'Citas obtenidas exitosamente.',
                    data: $appointments
                );
                return;
            }

            // Modo compatibilidad: ?date=today | YYYY-MM-DD
            $dateParam = trim((string) ($_GET['date'] ?? ''));

            if ($dateParam === 'today' || $dateParam === '') {
                $date = (new DateTimeImmutable('now', $tz))->format('Y-m-d');
            } else {
                $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $dateParam, $tz);
                if ($parsed === false) {
                    ResponseHelper::json(
                        statusCode: 400,
                        success: false,
                        message: 'El parámetro "date" debe ser "today" o una fecha en formato YYYY-MM-DD.',
                        data: []
                    );
                    return;
                }
                $date = $parsed->format('Y-m-d');
            }

            $appointments = $this->appointmentRepository->getAppointmentsForDateRange(
                $date . ' 00:00:00',
                $date . ' 23:59:59',
                $profIdParam !== null && $profIdParam > 0 ? $profIdParam : null
            );

            // Enriquecer citas con servicios (N:M)
            $appointments = $this->enrichWithServices($appointments);

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Citas obtenidas exitosamente.',
                data: $appointments
            );
        } catch (\Throwable $e) {
            ResponseHelper::json(
                statusCode: 500,
                success: false,
                message: 'Error interno al consultar las citas.',
                data: []
            );
        }
    }

    /**
     * Enriquece el array de citas con la información de servicios asociados.
     *
     * @param array<int, array> $appointments
     * @return array<int, array>
     */
    private function enrichWithServices(array $appointments): array
    {
        foreach ($appointments as &$appointment) {
            $appointmentId = $appointment['appointment_id'] ?? 0;
            if ($appointmentId > 0) {
                $services = $this->appointmentRepository->findServicesByAppointmentId($appointmentId);
                if (!empty($services)) {
                    $appointment['services'] = array_map(function ($s) {
                        return [
                            'service_id' => (int) $s['service_id'],
                            'name' => $s['name'] ?? '',
                            'duration_minutes' => (int) $s['duration_minutes'],
                            'base_price' => (float) $s['base_price'],
                        ];
                    }, $services);
                }
            }
        }
        return $appointments;
    }
}
