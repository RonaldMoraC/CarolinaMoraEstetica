<?php
declare(strict_types=1);

namespace App\Application\Clinical;

/**
 * DTO for completing a service extra during appointment.
 *
 * @param int $appointmentServiceExtraId ID del servicio extra
 * @param string $action 'start' | 'complete' | 'cancel'
 * @param string|null $notes Notas opcionales
 */
class CompleteServiceExtraDTO
{
    public function __construct(
        public int $appointmentServiceExtraId,
        public string $action, // 'start', 'complete', 'cancel'
        public ?string $notes = null
    ) {}
}