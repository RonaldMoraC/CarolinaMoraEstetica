<?php

declare(strict_types=1);

namespace App\Domain\Booking\Repositories;

use App\Domain\Booking\Entities\AppointmentProduct;

interface AppointmentProductRepositoryInterface
{
    /**
     * Busca un producto de cita por su ID.
     */
    public function findById(int $appointmentProductId): ?AppointmentProduct;

    /**
     * Busca todos los productos suministrados en una cita.
     *
     * @return AppointmentProduct[]
     */
    public function findByAppointmentId(int $appointmentId): array;

    /**
     * Busca productos suministrados por un profesional en una cita.
     *
     * @return AppointmentProduct[]
     */
    public function findByAppointmentAndProfessional(int $appointmentId, int $professionalProfileId): array;

    /**
     * Busca suministros de un producto específico.
     *
     * @return AppointmentProduct[]
     */
    public function findByProductId(int $productId): array;

    /**
     * Guarda un nuevo producto suministrado en cita.
     *
     * @return int ID del registro creado.
     */
    public function save(AppointmentProduct $appointmentProduct): int;

    /**
     * Guarda múltiples productos en lote.
     *
     * @param AppointmentProduct[] $products
     * @return int[] IDs de los registros creados.
     */
    public function saveBatch(array $products): array;

    /**
     * Actualiza un producto de cita existente.
     */
    public function update(AppointmentProduct $appointmentProduct): bool;

    /**
     * Elimina productos de cita por ID de cita (cascade delete).
     */
    public function deleteByAppointmentId(int $appointmentId): bool;
}