<?php declare(strict_types=1);

namespace App\Domain\Booking\Entities;

use DateTimeImmutable;

/**
 * Appointment — Entidad de Dominio del Eje Transaccional
 *
 * Representa una cita programada entre un cliente, un profesional,
 * una sucursal y uno o más servicios del catálogo.
 *
 * Estados del ciclo de vida (máquina de estados):
 *   PENDING → CONFIRMED → CHECKED_IN → IN_PROGRESS → COMPLETED
 *   PENDING → CONFIRMED → CANCELLED
 *   CONFIRMED → NOSHOW
 *   CONFIRMED → RESCHEDULED → PENDING/CONFIRMED
 */
class Appointment
{
    private int $appointmentId;
    private int $clientProfileId;
    private int $professionalProfileId;
    private int $branchId;
    private ?int $promotionId;
    private DateTimeImmutable $scheduledTimestamp;
    private DateTimeImmutable $estimatedEndTimestamp;
    private int $statusId;
    private string $statusCode;
    private float $totalPrice;
    private float $finalPrice;
    private ?string $notes;
    private DateTimeImmutable $createdAt;
    private DateTimeImmutable $updatedAt;

    /**
     * @var array<int, array{service_id: int, service_order: int, base_price: float, duration_minutes: int, cleanup_margin_minutes: int}>
     * Colección de servicios asociados a esta cita.
     * Cada elemento contiene: service_id, service_order, base_price, duration_minutes, cleanup_margin_minutes
     */
    private array $services = [];

    private const CANCELABLE_STATUS_CODES = ['PENDING', 'CONFIRMED', 'CHECKED_IN'];

    public function __construct(
        int $clientProfileId,
        int $professionalProfileId,
        int $branchId,
        DateTimeImmutable $scheduledTimestamp,
        DateTimeImmutable $estimatedEndTimestamp,
        float $totalPrice,
        float $finalPrice,
        ?int $promotionId = null,
        ?string $notes = null,
        int $statusId = 1, // PENDING = 1 en catálogo
        string $statusCode = 'PENDING',
        array $services = []
    ) {
        $this->clientProfileId = $clientProfileId;
        $this->professionalProfileId = $professionalProfileId;
        $this->branchId = $branchId;
        $this->scheduledTimestamp = $scheduledTimestamp;
        $this->estimatedEndTimestamp = $estimatedEndTimestamp;
        $this->totalPrice = $totalPrice;
        $this->finalPrice = $finalPrice;
        $this->promotionId = $promotionId;
        $this->notes = $notes;
        $this->services = $services;
        $this->statusId = $statusId;
        $this->statusCode = $statusCode;

        $now = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function getAppointmentId(): int { return $this->appointmentId; }
    public function getClientProfileId(): int { return $this->clientProfileId; }
    public function getProfessionalProfileId(): int { return $this->professionalProfileId; }
    public function getBranchId(): int { return $this->branchId; }
    public function getPromotionId(): ?int { return $this->promotionId; }
    public function getScheduledTimestamp(): DateTimeImmutable { return $this->scheduledTimestamp; }
    public function getEstimatedEndTimestamp(): DateTimeImmutable { return $this->estimatedEndTimestamp; }
    public function getStatusId(): int { return $this->statusId; }
    public function getStatusCode(): string { return $this->statusCode; }

    /**
     * @deprecated Usar getStatusCode() o getStatusId()
     */
    public function getAppointmentStatus(): string { return $this->statusCode; }

    public function getTotalPrice(): float { return $this->totalPrice; }
    public function getFinalPrice(): float { return $this->finalPrice; }
    public function getNotes(): ?string { return $this->notes; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): DateTimeImmutable { return $this->updatedAt; }

    /**
     * Obtiene el primer servicio (compatibilidad hacia atrás).
     * @deprecated Usar getServices() para obtener todos los servicios.
     */
    public function getServiceId(): int
    {
        return $this->services[0]['service_id'] ?? 0;
    }

    /**
     * Obtiene todos los servicios asociados a la cita.
     * @return array<int, array{service_id: int, service_order: int, base_price: float, duration_minutes: int, cleanup_margin_minutes: int}>
     */
    public function getServices(): array
    {
        return $this->services;
    }

    /**
     * Obtiene los IDs de los servicios como array simple.
     * @return int[]
     */
    public function getServiceIds(): array
    {
        return array_column($this->services, 'service_id');
    }

    /**
     * Verifica si la cita tiene múltiples servicios.
     */
    public function hasMultipleServices(): bool
    {
        return count($this->services) > 1;
    }

    /**
     * Obtiene la duración total de todos los servicios (incluyendo márgenes de limpieza).
     */
    public function getTotalDurationMinutes(): int
    {
        $total = 0;
        foreach ($this->services as $index => $service) {
            $total += (int) $service['duration_minutes'];
            // Agregar margen de limpieza entre servicios (no después del último)
            if ($index < count($this->services) - 1) {
                $total += (int) $service['cleanup_margin_minutes'];
            }
        }
        return $total;
    }

    /**
     * Obtiene el precio total sumando los precios base de todos los servicios.
     */
    public function getServicesTotalBasePrice(): float
    {
        return array_sum(array_column($this->services, 'base_price'));
    }

    public function setAppointmentId(int $id): void { $this->appointmentId = $id; }

    /**
     * Establece el estado de la cita usando status_id y status_code.
     */
    public function setStatus(int $statusId, string $statusCode): void
    {
        $this->statusId = $statusId;
        $this->statusCode = $statusCode;
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    /**
     * @deprecated Usar setStatus(int $statusId, string $statusCode)
     */
    public function setStatusLegacy(string $status): void
    {
        $this->statusCode = $status;
        // Mapear código legacy a status_id conocido
        $legacyMap = [
            'PENDING' => 1, 'CONFIRMED' => 2, 'CHECKED_IN' => 3,
            'IN_PROGRESS' => 4, 'COMPLETED' => 5, 'RESCHEDULED' => 6,
            'CANCELLED' => 7, 'NOSHOW' => 8
        ];
        $this->statusId = $legacyMap[$status] ?? 1;
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    /**
     * Establece los servicios de la cita.
     * @param array<int, array{service_id: int, service_order: int, base_price: float, duration_minutes: int, cleanup_margin_minutes: int}> $services
     */
    public function setServices(array $services): void
    {
        $this->services = $services;
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    /**
     * Agrega un servicio a la cita.
     */
    public function addService(int $serviceId, int $serviceOrder, float $basePrice, int $durationMinutes, int $cleanupMarginMinutes = 0): void
    {
        $this->services[] = [
            'service_id' => $serviceId,
            'service_order' => $serviceOrder,
            'base_price' => $basePrice,
            'duration_minutes' => $durationMinutes,
            'cleanup_margin_minutes' => $cleanupMarginMinutes,
        ];
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    public function canBeRescheduled(): bool
    {
        return in_array($this->statusCode, ['PENDING', 'CONFIRMED'], true);
    }

    public function reschedule(DateTimeImmutable $newStart, DateTimeImmutable $newEnd): void
    {
        if (!$this->canBeRescheduled()) {
            throw new \DomainException("La cita #{$this->appointmentId} no puede ser reprogramada. Estado actual: '{$this->statusCode}'.");
        }
        if ($newEnd <= $newStart) {
            throw new \DomainException("La hora estimada de fin debe ser posterior a la fecha/hora de inicio.");
        }
        $this->scheduledTimestamp = $newStart;
        $this->estimatedEndTimestamp = $newEnd;
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->statusCode, self::CANCELABLE_STATUS_CODES, true);
    }

    public function cancel(?string $reason = null): void
    {
        if (!$this->canBeCancelled()) {
            throw new \DomainException("La cita #{$this->appointmentId} no puede ser cancelada. Estado actual: '{$this->statusCode}'.");
        }
        $this->statusCode = 'CANCELLED';
        $this->statusId = 7; // CANCELLED status_id
        $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    public function belongsToClient(int $clientProfileId): bool
    {
        return $this->clientProfileId === $clientProfileId;
    }
}