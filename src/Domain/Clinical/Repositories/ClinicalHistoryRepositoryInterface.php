<?php

declare(strict_types=1);

namespace App\Domain\Clinical\Repositories;

use App\Domain\Clinical\Entities\ClinicalHistory;

interface ClinicalHistoryRepositoryInterface
{
    /**
     * Busca una historia clínica por su ID.
     */
    public function findById(int $clinicalHistoryId): ?ClinicalHistory;

    /**
     * Busca la historia clínica asociada a una cita (relación 1:1).
     */
    public function findByAppointmentId(int $appointmentId): ?ClinicalHistory;

    /**
     * Guarda una nueva historia clínica.
     *
     * @return int ID de la historia clínica creada.
     */
    public function save(ClinicalHistory $clinicalHistory): int;

    /**
     * Actualiza una historia clínica existente.
     */
    public function update(ClinicalHistory $clinicalHistory): bool;

    /**
     * Elimina una historia clínica por ID.
     */
    public function delete(int $clinicalHistoryId): bool;
}