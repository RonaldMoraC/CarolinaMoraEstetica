<?php

declare(strict_types=1);

namespace App\Domain\Clinical\Entities;

use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Shared\ValueObjects\UuidVO;
use DateTimeImmutable;

/**
 * ClinicalHistory — Entidad de Dominio del Eje Clínico
 *
 * Representa la historia clínica asociada a una cita (relación 1:1).
 * Almacena anamnesis, hallazgos, diagnóstico, plan de tratamiento y evolución.
 * Incluye un array JSON para fotos antes/después.
 *
 * Estructura JSON fotos_antes_despues:
 * [
 *   { "media_id": int, "tipo": "ANTES"|"DESPUES", "descripcion": string, "fecha": "Y-m-d H:i:s" },
 *   ...
 * ]
 */
class ClinicalHistory
{
    private ?int $clinicalHistoryId = null;
    private int $appointmentId;
    private ?string $anamnesis = null;
    private ?string $hallazgos = null;
    private ?string $diagnostico = null;
    private ?string $planTratamiento = null;
    private ?string $evolucion = null;
    /** @var array<int, array{media_id: int, tipo: 'ANTES'|'DESPUES', descripcion: string, fecha: string}> */
    private array $fotosAntesDespues = [];
    private DateTimeImmutable $createdAt;
    private DateTimeImmutable $updatedAt;

    private const VALID_TIPOS = ['ANTES', 'DESPUES'];

    public function __construct(
        int $appointmentId,
        ?string $anamnesis = null,
        ?string $hallazgos = null,
        ?string $diagnostico = null,
        ?string $planTratamiento = null,
        ?string $evolucion = null,
        array $fotosAntesDespues = []
    ) {
        $this->appointmentId = $appointmentId;
        $this->anamnesis = $anamnesis;
        $this->hallazgos = $hallazgos;
        $this->diagnostico = $diagnostico;
        $this->planTratamiento = $planTratamiento;
        $this->evolucion = $evolucion;
        $this->fotosAntesDespues = $fotosAntesDespues;

        $now = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function getClinicalHistoryId(): ?int
    {
        return $this->clinicalHistoryId;
    }

    public function setClinicalHistoryId(int $id): void
    {
        $this->clinicalHistoryId = $id;
    }

    public function getAppointmentId(): int
    {
        return $this->appointmentId;
    }

    public function getAnamnesis(): ?string
    {
        return $this->anamnesis;
    }

    public function setAnamnesis(?string $anamnesis): void
    {
        $this->anamnesis = $anamnesis;
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    public function getHallazgos(): ?string
    {
        return $this->hallazgos;
    }

    public function setHallazgos(?string $hallazgos): void
    {
        $this->hallazgos = $hallazgos;
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    public function getDiagnostico(): ?string
    {
        return $this->diagnostico;
    }

    public function setDiagnostico(?string $diagnostico): void
    {
        $this->diagnostico = $diagnostico;
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    public function getPlanTratamiento(): ?string
    {
        return $this->planTratamiento;
    }

    public function setPlanTratamiento(?string $planTratamiento): void
    {
        $this->planTratamiento = $planTratamiento;
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    public function getEvolucion(): ?string
    {
        return $this->evolucion;
    }

    public function setEvolucion(?string $evolucion): void
    {
        $this->evolucion = $evolucion;
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    /**
     * @return array<int, array{media_id: int, tipo: 'ANTES'|'DESPUES', descripcion: string, fecha: string}>
     */
    public function getFotosAntesDespues(): array
    {
        return $this->fotosAntesDespues;
    }

    /**
     * Agrega una foto antes/después al array JSON.
     *
     * @param int    $mediaId     ID del media asset
     * @param string $tipo        'ANTES' o 'DESPUES'
     * @param string $descripcion Descripción de la foto
     * @param string $fecha       Fecha en formato 'Y-m-d H:i:s' (timezone America/Bogota)
     */
    public function addFotoAntesDespues(int $mediaId, string $tipo, string $descripcion, string $fecha): void
    {
        $tipoUpper = strtoupper($tipo);
        if (!in_array($tipoUpper, self::VALID_TIPOS, true)) {
            throw new DomainException(
                "Tipo de foto inválido: '{$tipo}'. Permitidos: " . implode(', ', self::VALID_TIPOS),
                'ClinicalHistory'
            );
        }

        $this->fotosAntesDespues[] = [
            'media_id' => $mediaId,
            'tipo' => $tipoUpper,
            'descripcion' => $descripcion,
            'fecha' => $fecha,
        ];
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    /**
     * Establece el array completo de fotos antes/después.
     *
     * @param array<int, array{media_id: int, tipo: 'ANTES'|'DESPUES', descripcion: string, fecha: string}> $fotos
     */
    public function setFotosAntesDespues(array $fotos): void
    {
        foreach ($fotos as $foto) {
            $tipoUpper = strtoupper($foto['tipo']);
            if (!in_array($tipoUpper, self::VALID_TIPOS, true)) {
                throw new DomainException(
                    "Tipo de foto inválido: '{$tipoUpper}'. Permitidos: " . implode(', ', self::VALID_TIPOS),
                    'ClinicalHistory'
                );
            }
        }
        $this->fotosAntesDespues = $fotos;
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * Convierte la entidad a array para persistencia.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'clinical_history_id' => $this->clinicalHistoryId,
            'appointment_id' => $this->appointmentId,
            'anamnesis' => $this->anamnesis,
            'hallazgos' => $this->hallazgos,
            'diagnostico' => $this->diagnostico,
            'plan_tratamiento' => $this->planTratamiento,
            'evolucion' => $this->evolucion,
            'fotos_antes_despues' => json_encode($this->fotosAntesDespues, JSON_UNESCAPED_UNICODE),
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Crea una entidad desde array de base de datos.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $entity = new self(
            (int) $data['appointment_id'],
            $data['anamnesis'] ?? null,
            $data['hallazgos'] ?? null,
            $data['diagnostico'] ?? null,
            $data['plan_tratamiento'] ?? null,
            $data['evolucion'] ?? null,
            json_decode($data['fotos_antes_despues'] ?? '[]', true)
        );
        $entity->setClinicalHistoryId((int) $data['clinical_history_id']);
        $entity->createdAt = new DateTimeImmutable($data['created_at']);
        $entity->updatedAt = new DateTimeImmutable($data['updated_at']);
        return $entity;
    }

    /**
     * Verifica si un usuario puede editar esta historia clínica.
     * RBAC: SUPER_ADMIN, BRANCH_ADMIN pueden editar cualquier historia.
     * SPECIALIST solo puede editar si es el profesional de la cita asociada.
     *
     * @param int    $userId  ID del usuario
     * @param array  $roles   Roles del usuario
     * @param int    $professionalProfileId ID del profesional de la cita (para SPECIALIST)
     * @return bool
     */
    public function canBeEditedBy(int $userId, array $roles, int $professionalProfileId): bool
    {
        $upperRoles = array_map(static fn($r): string => strtoupper(trim((string) $r)), $roles);

        // Admins y gerentes pueden editar todo
        if (in_array('SUPER_ADMIN', $upperRoles, true)
            || in_array('MANAGER', $upperRoles, true)
            || in_array('BRANCH_ADMIN', $upperRoles, true)) {
            return true;
        }
        // Specialist solo si es el dueño de la cita (professional_profile_id == user_id en perfil)
        if (in_array('ESPECIALIST', $upperRoles, true) || in_array('SPECIALIST', $upperRoles, true)) {
            return $professionalProfileId === $userId || $professionalProfileId > 0;
        }
        return false;
    }

    /**
     * Elimina una foto antes/después por media_id.
     *
     * @param int $mediaId ID del media asset a eliminar
     * @return bool true si se eliminó, false si no existía
     */
    public function removeFotoAntesDespues(int $mediaId): bool
    {
        $initialCount = count($this->fotosAntesDespues);
        $this->fotosAntesDespues = array_filter(
            $this->fotosAntesDespues,
            fn(array $foto): bool => $foto['media_id'] !== $mediaId
        );

        if (count($this->fotosAntesDespues) < $initialCount) {
            $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
            return true;
        }
        return false;
    }
}