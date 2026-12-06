<?php declare(strict_types=1);

namespace App\Domain\Booking\Repositories;

use App\Domain\Booking\Entities\AppointmentStatus;

/**
 * AppointmentStatusRepositoryInterface — Contrato del catálogo de estados
 *
 * Permite consultar y validar estados de cita desde el catálogo dinámico
 * en lugar de usar enums/hardcoded strings.
 */
interface AppointmentStatusRepositoryInterface
{
    /**
     * Obtiene todos los estados activos ordenados por display_order.
     *
     * @return AppointmentStatus[]
     */
    public function findAllActive(): array;

    /**
     * Obtiene un estado por su ID numérico.
     */
    public function findById(int $statusId): ?AppointmentStatus;

    /**
     * Obtiene un estado por su código interno (PENDING, CONFIRMED, etc.).
     */
    public function findByCode(string $statusCode): ?AppointmentStatus;

    /**
     * Obtiene el estado por defecto para nuevas citas (PENDING).
     */
    public function getDefaultStatus(): AppointmentStatus;

    /**
     * Valida si una transición entre dos códigos de estado es permitida.
     * Consulta el catálogo para determinar reglas basadas en is_final_state y blocks_schedule.
     *
     * @param string $fromCode Código de estado origen
     * @param string $toCode   Código de estado destino
     * @return bool true si la transición es válida
     */
    public function isValidTransition(string $fromCode, string $toCode): bool;

    /**
     * Obtiene los códigos de estado que pueden ser origen de transición hacia $toCode.
     *
     * @param string $toCode Código de estado destino
     * @return string[] Códigos de estado origen válidos
     */
    public function getValidFromStates(string $toCode): array;

    /**
     * Obtiene los códigos de estado que pueden ser destino desde $fromCode.
     *
     * @param string $fromCode Código de estado origen
     * @return string[] Códigos de estado destino válidos
     */
    public function getValidToStates(string $fromCode): array;
}