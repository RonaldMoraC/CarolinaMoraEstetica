<?php declare(strict_types=1);

namespace App\Application\Booking\CreateBooking;

/**
 * CreateAppointmentDTO — Objeto de Transferencia de Datos
 *
 * Transporta los datos de entrada del endpoint POST /api/v1/booking/appointments
 * desde la periferia HTTP hacia el caso de uso sin exponer la entidad de dominio.
 *
 * Soporta múltiples servicios por cita (N:M).
 */
class CreateAppointmentDTO
{
    /**
     * @var int[] IDs de los servicios seleccionados para la cita.
     * Mantenemos service_id por compatibilidad hacia atrás (primer servicio).
     */
    public array $serviceIds = [];
    public int $serviceId = 0; // Compatibilidad: primer servicio del array
    public int $clientProfileId;
    public int $professionalProfileId;
    public int $branchId;
    public string $scheduledDate;
    public string $scheduledTime;
    public ?int $promotionId = null;
    public ?string $notes = null;
    public string $initialStatus = 'PENDING';
    public ?float $agreedPrice = null;
    public ?int $actorId = null;

    public function __construct(
        int     $serviceId,
        int     $clientProfileId,
        int     $professionalProfileId,
        int     $branchId,
        string  $scheduledDate,
        string  $scheduledTime,
        ?int    $promotionId = null,
        ?string $notes = null,
        string  $initialStatus = 'PENDING',
        ?float  $agreedPrice = null,
        ?int    $actorId = null,
        array   $serviceIds = []
    ) {
        $this->serviceId = $serviceId;
        $this->serviceIds = $serviceIds ?: [$serviceId];
        $this->clientProfileId = $clientProfileId;
        $this->professionalProfileId = $professionalProfileId;
        $this->branchId = $branchId;
        $this->scheduledDate = $scheduledDate;
        $this->scheduledTime = $scheduledTime;
        $this->promotionId = $promotionId;
        $this->notes = $notes;
        $this->initialStatus = $initialStatus;
        $this->agreedPrice = $agreedPrice;
        $this->actorId = $actorId;
    }

    /**
     * Verifica si la cita tiene múltiples servicios.
     */
    public function hasMultipleServices(): bool
    {
        return count($this->serviceIds) > 1;
    }
}