<?php

declare(strict_types=1);

namespace App\Domain\Staffing\Repositories;

use App\Domain\Staffing\Entities\WorkSchedule;
use App\Domain\Staffing\Entities\ScheduleException;
use DateTimeImmutable;

/**
 * StaffingRepositoryInterface
 *
 * Contrato de repositorio para la gestión de mallas horarias, excepciones de agenda,
 * perfiles de especialistas y asignación de servicios habilitados.
 *
 * Skill 1: Clean Architecture, inversión de dependencias mediante interfaces.
 */
interface StaffingRepositoryInterface
{
    /**
     * Persiste o actualiza una malla horaria ordinaria.
     */
    public function saveSchedule(WorkSchedule $schedule): void;

    /**
     * Alias de compatibilidad para persistir una malla horaria ordinaria.
     */
    public function saveWorkSchedule(WorkSchedule $schedule): void;

    /**
     * Elimina las mallas horarias existentes de un profesional en una sucursal determinada.
     */
    public function deleteWorkSchedules(int $professionalId, int $branchId): void;

    /**
     * Persiste una excepción o bloqueo extraordinario.
     */
    public function saveException(ScheduleException $exception): void;

    /**
     * Alias de compatibilidad para persistir una excepción o bloqueo extraordinario.
     */
    public function saveScheduleException(ScheduleException $exception): void;

    /**
     * Recupera todas las excepciones de un profesional ordenadas cronológicamente.
     * @return array<int, array<string, mixed>>
     */
    public function findExceptionsByProfessional(int $professionalId): array;

    /**
     * Elimina una excepción de horario por su ID único.
     */
    public function deleteExceptionById(int $exceptionId): bool;

    /**
     * Obtiene el perfil operativo del profesional por su ID.
     * @return array<string, mixed>|null
     */
    public function findProfessionalProfileById(int $professionalId): ?array;

    /**
     * Recupera todos los horarios activos de un profesional para una sucursal.
     * @return WorkSchedule[]
     */
    public function findSchedulesByProfessional(int $professionalId, int $branchId): array;

    /**
     * Recupera las excepciones dentro de un rango de fechas para un profesional.
     * @return array<int, array<string, mixed>>|ScheduleException[]
     */
    public function findExceptions(int $professionalId, DateTimeImmutable $start, DateTimeImmutable $end): array;

    /**
     * Bloquea pesimistamente (SELECT ... FOR UPDATE) la malla horaria del profesional para evitar colisiones.
     * @return array<string, mixed>|null
     */
    public function lockProfessionalWorkSchedule(int $professionalId, int $branchId, int $dayOfWeek): ?array;

    /**
     * Obtiene excepciones dentro de un rango de timestamps para validaciones anti-overbooking.
     * @return array<int, array<string, mixed>>
     */
    public function getExceptionsInTimeRange(int $professionalId, string $startTimestamp, string $endTimestamp): array;

    /**
     * Retorna todos los profesionales activos en el sistema.
     *
     * @return list<array{
     *   professional_profile_id: int,
     *   first_name: string,
     *   last_name: string,
     *   email: string,
     *   public_biography: string|null,
     *   portfolio_photo_url: string|null,
     *   operational_status: string
     * }>
     */
    public function findAllProfessionals(): array;

    /**
     * Retorna los profesionales habilitados/certificados para realizar un servicio determinado.
     *
     * @param int $serviceId
     * @return list<array{
     *   professional_profile_id: int,
     *   first_name: string,
     *   last_name: string,
     *   email: string,
     *   public_biography: string|null,
     *   portfolio_photo_url: string|null,
     *   operational_status: string
     * }>
     */
    public function findProfessionalsByService(int $serviceId): array;

    /**
     * Retorna los servicios asignados a un perfil profesional.
     *
     * @param int $professionalId
     * @return list<array{service_id: int, name?: string}>
     */
    public function getProfessionalServices(int $professionalId): array;

    /**
     * Sincroniza los servicios asignados a un especialista reemplazando los anteriores.
     *
     * @param int $professionalId
     * @param list<int> $serviceIds
     * @return bool
     */
    public function syncProfessionalServices(int $professionalId, array $serviceIds): bool;

    /**
     * Asegura la existencia de la fila en professional_profile para un user_id (UPSERT defensivo).
     *
     * @param int $professionalId
     */
    public function upsertProfessionalProfile(int $professionalId): void;
}
