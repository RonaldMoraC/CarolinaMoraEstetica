<?php
declare(strict_types=1);

namespace App\Domain\Booking\Repositories;

use App\Domain\Booking\Entities\Appointment;
use DateTimeImmutable;

interface AppointmentRepositoryInterface
{
    public function findById(int $appointmentId): ?Appointment;
    public function findByIdForUpdate(int $appointmentId): ?Appointment;
    public function save(Appointment $appointment): int;
    public function updateStatus(int $appointmentId, string $newStatus, int $actorId, string $reason): bool;
    public function checkIn(int $appointmentId, int $actorId): bool;
    public function startAttention(int $appointmentId, int $actorId): bool;
    public function complete(int $appointmentId, int $actorId): bool;
    public function markNoShow(int $appointmentId, int $actorId, string $reason): bool;
    public function cancel(int $appointmentId, int $actorId, string $reason): bool;
    public function reschedule(int $appointmentId, string $newStartTimestamp, string $newEndTimestamp, int $actorId, string $reason = ''): bool;
    public function getAppointmentsForDateRange(string $startDate, string $endDate, ?int $professionalId = null): array;
    public function getAppointmentsToday(): array;
    public function findByClientId(int $clientProfileId): array;

    /**
     * Verifica si existe alguna cita que se solape con el rango de tiempo dado para un profesional específico.
     *
     * @param int      $professionalId       ID del profesional.
     * @param string   $startTimestamp       Fecha/Hora inicio 'Y-m-d H:i:s' en America/Bogota.
     * @param string   $endTimestamp         Fecha/Hora fin 'Y-m-d H:i:s' en America/Bogota.
     * @param int|null $excludeAppointmentId ID de cita a excluir de la comprobación (ej. la cita siendo reprogramada).
     * @return bool true si existe solapamiento, false si está libre.
     */
    public function hasOverlappingAppointment(int $professionalId, string $startTimestamp, string $endTimestamp, ?int $excludeAppointmentId = null): bool;

    /**
     * Obtiene los servicios asociados a una cita (N:M via appointment_service).
     *
     * @param int $appointmentId ID de la cita.
     * @return array<int, array{service_id: int, service_order: int, base_price: float, duration_minutes: int, cleanup_margin_minutes: int, name: string}>
     */
    public function findServicesByAppointmentId(int $appointmentId): array;

    /**
     * Guarda los servicios de una cita en la tabla appointment_service.
     *
     * @param int $appointmentId ID de la cita.
     * @param array<int, array{service_id: int, service_order: int, base_price: float, duration_minutes: int, cleanup_margin_minutes: int}> $services
     * @return void
     */
    public function saveAppointmentServices(int $appointmentId, array $services): void;

    /**
     * Busca citas en un rango de fechas con filtros opcionales.
     *
     * @param DateTimeImmutable $startDate      Fecha inicio del rango
     * @param DateTimeImmutable $endDate        Fecha fin del rango
     * @param int|null          $branchId       ID de sucursal (opcional)
     * @param int|null          $professionalId ID de profesional (opcional)
     * @param string|null       $status         Código de estado (opcional)
     * @return array<int, Appointment> Lista de citas encontradas
     */
    public function findByDateRangeAndFilters(
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        ?int $branchId = null,
        ?int $professionalId = null,
        ?string $status = null
    ): array;

    /**
     * Busca filas serializables de detalle para reportes en un rango de fechas.
     *
     * @return array<int, array{
     *     appointment_id: int,
     *     scheduled_at: string,
     *     client_name: string,
     *     professional_name: string,
     *     professional_profile_id: int,
     *     service_name: string,
     *     status: string,
     *     amount: float
     * }>
     */
    public function findReportDetailsByDateRangeAndFilters(
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        ?int $branchId = null,
        ?int $professionalId = null,
        ?string $status = null
    ): array;
}