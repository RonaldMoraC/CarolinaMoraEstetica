<?php
declare(strict_types=1);

namespace App\Application\Clinical;

use App\Domain\Clinical\Entities\ClinicalHistory;
use App\Domain\Shared\ValueObjects\Money;

/**
 * DTO for capturing a clinical history.
 *
 * @param int $appointmentId ID de la cita asociada
 * @param string|null $anamnesis Anamnesis del paciente
 * @param string|null $hallazgos Hallazgos clínicos
 * @param string|null $diagnostico Diagnóstico clínico
 * @param string|null $planTratamiento Plan de tratamiento
 * @param string|null $evolucion Evolución del caso
 * @param array $fotosAntesDespues Fotos antes/después (array de arrays con media_id, tipo, descripcion, fecha)
 */
class CaptureClinicalHistoryDTO
{
    public function __construct(
        public int $appointmentId,
        public ?string $anamnesis = null,
        public ?string $hallazgos = null,
        public ?string $diagnostico = null,
        public ?string $planTratamiento = null,
        public ?string $evolucion = null,
        public array $fotosAntesDespues = []
    ) {}
}