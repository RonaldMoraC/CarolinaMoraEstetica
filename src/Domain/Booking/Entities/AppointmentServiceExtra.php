<?php

declare(strict_types=1);

namespace App\Domain\Booking\Entities;

use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Shared\ValueObjects\Money;
use DateTimeImmutable;

/**
 * AppointmentServiceExtra — Entidad de Dominio del Eje Transaccional
 *
 * Representa un servicio adicional ejecutado durante una cita (estado IN_PROGRESS).
 * Permite tracking de estado: PENDING → IN_PROGRESS → COMPLETED / CANCELLED
 */
class AppointmentServiceExtra
{
    private ?int $appointmentServiceExtraId = null;
    private int $appointmentId;
    private int $serviceId;
    private int $professionalProfileId;
    private string $status; // PENDING, IN_PROGRESS, COMPLETED, CANCELLED
    private Money $unitPrice;
    private Money $discountAmount;
    private float $taxRate; // porcentaje, ej. 19.00
    private Money $taxAmount;
    private Money $lineTotal;
    private ?string $notes = null;
    private ?DateTimeImmutable $startedAt = null;
    private ?DateTimeImmutable $completedAt = null;
    private DateTimeImmutable $createdAt;
    private DateTimeImmutable $updatedAt;

    private const VALID_STATUSES = ['PENDING', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'];

    public function __construct(
        int $appointmentId,
        int $serviceId,
        int $professionalProfileId,
        Money $unitPrice,
        Money $discountAmount,
        float $taxRate,
        Money $taxAmount,
        Money $lineTotal,
        ?string $notes = null,
        string $status = 'PENDING'
    ) {
        $this->appointmentId = $appointmentId;
        $this->serviceId = $serviceId;
        $this->professionalProfileId = $professionalProfileId;
        $this->setStatus($status);
        $this->unitPrice = $unitPrice;
        $this->discountAmount = $discountAmount;
        $this->taxRate = $taxRate;
        $this->taxAmount = $taxAmount;
        $this->lineTotal = $lineTotal;
        $this->notes = $notes;

        $now = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    private function setStatus(string $status): void
    {
        $upper = strtoupper($status);
        if (!in_array($upper, self::VALID_STATUSES, true)) {
            throw new DomainException(
                "Estado inválido: '{$status}'. Permitidos: " . implode(', ', self::VALID_STATUSES),
                'AppointmentServiceExtra'
            );
        }
        $this->status = $upper;
    }

    public function getAppointmentServiceExtraId(): ?int
    {
        return $this->appointmentServiceExtraId;
    }

    public function setAppointmentServiceExtraId(int $id): void
    {
        $this->appointmentServiceExtraId = $id;
    }

    public function getAppointmentId(): int
    {
        return $this->appointmentId;
    }

    public function getServiceId(): int
    {
        return $this->serviceId;
    }

    public function getProfessionalProfileId(): int
    {
        return $this->professionalProfileId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getUnitPrice(): Money
    {
        return $this->unitPrice;
    }

    public function getDiscountAmount(): Money
    {
        return $this->discountAmount;
    }

    public function getTaxRate(): float
    {
        return $this->taxRate;
    }

    public function getTaxAmount(): Money
    {
        return $this->taxAmount;
    }

    public function getLineTotal(): Money
    {
        return $this->lineTotal;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function getStartedAt(): ?DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getCompletedAt(): ?DateTimeImmutable
    {
        return $this->completedAt;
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
     * Marca el servicio extra como iniciado.
     */
    public function start(): void
    {
        if ($this->status !== 'PENDING') {
            throw new DomainException(
                "No se puede iniciar un servicio extra en estado '{$this->status}'. Solo desde PENDING.",
                'AppointmentServiceExtra'
            );
        }
        $this->status = 'IN_PROGRESS';
        $this->startedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
        $this->updatedAt = $this->startedAt;
    }

    /**
     * Marca el servicio extra como completado.
     */
    public function complete(): void
    {
        if ($this->status !== 'IN_PROGRESS') {
            throw new DomainException(
                "No se puede completar un servicio extra en estado '{$this->status}'. Solo desde IN_PROGRESS.",
                'AppointmentServiceExtra'
            );
        }
        $this->status = 'COMPLETED';
        $this->completedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
        $this->updatedAt = $this->completedAt;
    }

    /**
     * Cancela el servicio extra.
     */
    public function cancel(): void
    {
        if (in_array($this->status, ['COMPLETED', 'CANCELLED'], true)) {
            throw new DomainException(
                "No se puede cancelar un servicio extra en estado '{$this->status}'.",
                'AppointmentServiceExtra'
            );
        }
        $this->status = 'CANCELLED';
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    public function setNotes(?string $notes): void
    {
        $this->notes = $notes;
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    /**
     * Convierte la entidad a array para persistencia.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'appointment_service_extra_id' => $this->appointmentServiceExtraId,
            'appointment_id' => $this->appointmentId,
            'service_id' => $this->serviceId,
            'professional_profile_id' => $this->professionalProfileId,
            'status' => $this->status,
            'unit_price' => $this->unitPrice->toDecimal(),
            'discount_amount' => $this->discountAmount->toDecimal(),
            'tax_rate' => $this->taxRate,
            'tax_amount' => $this->taxAmount->toDecimal(),
            'line_total' => $this->lineTotal->toDecimal(),
            'notes' => $this->notes,
            'started_at' => $this->startedAt?->format('Y-m-d H:i:s'),
            'completed_at' => $this->completedAt?->format('Y-m-d H:i:s'),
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
            (int) $data['service_id'],
            (int) $data['professional_profile_id'],
            Money::fromDecimal((float) $data['unit_price']),
            Money::fromDecimal((float) $data['discount_amount']),
            (float) $data['tax_rate'],
            Money::fromDecimal((float) $data['tax_amount']),
            Money::fromDecimal((float) $data['line_total']),
            $data['notes'] ?? null,
            $data['status'] ?? 'PENDING'
        );
        $entity->setAppointmentServiceExtraId((int) $data['appointment_service_extra_id']);
        $entity->createdAt = new DateTimeImmutable($data['created_at']);
        $entity->updatedAt = new DateTimeImmutable($data['updated_at']);
        $entity->startedAt = $data['started_at'] !== null ? new DateTimeImmutable($data['started_at']) : null;
        $entity->completedAt = $data['completed_at'] !== null ? new DateTimeImmutable($data['completed_at']) : null;
        return $entity;
    }
}