<?php declare(strict_types=1);

namespace App\Domain\Booking\Entities;

/**
 * AppointmentStatus — Entidad de Dominio para el catálogo de estados de cita
 *
 * Representa un estado del ciclo de vida de una cita con metadatos ricos
 * para UI, reglas de negocio y configuración dinámica.
 */
final class AppointmentStatus
{
    private int $statusId;
    private string $statusCode;
    private string $label;
    private ?string $description;
    private string $colorHex;
    private int $displayOrder;
    private bool $blocksSchedule;
    private bool $isFinalState;
    private bool $isActive;

    public function __construct(
        int $statusId,
        string $statusCode,
        string $label,
        ?string $description,
        string $colorHex,
        int $displayOrder,
        bool $blocksSchedule,
        bool $isFinalState,
        bool $isActive
    ) {
        $this->statusId = $statusId;
        $this->statusCode = $statusCode;
        $this->label = $label;
        $this->description = $description;
        $this->colorHex = $colorHex;
        $this->displayOrder = $displayOrder;
        $this->blocksSchedule = $blocksSchedule;
        $this->isFinalState = $isFinalState;
        $this->isActive = $isActive;
    }

    public function getStatusId(): int { return $this->statusId; }
    public function getStatusCode(): string { return $this->statusCode; }
    public function getLabel(): string { return $this->label; }
    public function getDescription(): ?string { return $this->description; }
    public function getColorHex(): string { return $this->colorHex; }
    public function getDisplayOrder(): int { return $this->displayOrder; }
    public function getBlocksSchedule(): bool { return $this->blocksSchedule; }
    public function getIsFinalState(): bool { return $this->isFinalState; }
    public function getIsActive(): bool { return $this->isActive; }

    /**
     * Verifica si este estado permite transiciones salientes (no es estado final).
     */
    public function canTransitionOut(): bool
    {
        return !$this->isFinalState;
    }

    /**
     * Verifica si este estado ocupa ventana horaria del especialista.
     */
    public function occupiesSchedule(): bool
    {
        return $this->blocksSchedule;
    }

    /**
     * Convierte a array para serialización JSON/API.
     */
    public function toArray(): array
    {
        return [
            'status_id' => $this->statusId,
            'status_code' => $this->statusCode,
            'label' => $this->label,
            'description' => $this->description,
            'color_hex' => $this->colorHex,
            'display_order' => $this->displayOrder,
            'blocks_schedule' => $this->blocksSchedule,
            'is_final_state' => $this->isFinalState,
            'is_active' => $this->isActive,
        ];
    }
}