<?php

declare(strict_types=1);

namespace App\Domain\Booking\Repositories;

use App\Domain\Booking\Entities\AppointmentServiceExtra;

interface AppointmentServiceExtraRepositoryInterface
{
    /**
     * Busca un servicio extra de cita por su ID.
     */
    public function findById(int $appointmentServiceExtraId): ?AppointmentServiceExtra;

    /**
     * Busca todos los servicios extra de una cita.
     *
     * @return AppointmentServiceExtra[]
     */
    public function findByAppointmentId(int $appointmentId): array;

    /**
     * Busca servicios extra de una cita filtrados por estado.
     *
     * @param string $status PENDING, IN_PROGRESS, COMPLETED, CANCELLED
     * @return AppointmentServiceExtra[]
     */
    public function findByAppointmentAndStatus(int $appointmentId, string $status): array;

    /**
     * Busca servicios extra ejecutados por un profesional.
     *
     * @return AppointmentServiceExtra[]
     */
    public function findByProfessionalId(int $professionalProfileId): array;

    /**
     * Busca servicios extra de un servicio específico.
     *
     * @return AppointmentServiceExtra[]
     */
    public function findByServiceId(int $serviceId): array;

    /**
     * Guarda un nuevo servicio extra de cita.
     *
     * @return int ID del registro creado.
     */
    public function save(AppointmentServiceExtra $appointmentServiceExtra): int;

    /**
     * Guarda múltiples servicios extra en lote.
     *
     * @param AppointmentServiceExtra[] $services
     * @return int[] IDs de los registros creados.
     */
    public function saveBatch(array $services): array;

    /**
     * Actualiza un servicio extra de cita existente.
     */
    public function update(AppointmentServiceExtra $appointmentServiceExtra): bool;

    /**
     * Elimina servicios extra de cita por ID de cita (cascade delete).
     */
    public function deleteByAppointmentId(int $appointmentId): bool;
}