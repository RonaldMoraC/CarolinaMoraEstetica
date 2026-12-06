<?php
declare(strict_types=1);

namespace App\Application\Clinical;

use App\Domain\Clinical\Entities\ClinicalHistory;

/**
 * DTO for retrieving a clinical history.
 *
 * @param int $clinicalHistoryId ID de la historia clínica
 */
class GetClinicalHistoryDTO
{
    public function __construct(
        public int $clinicalHistoryId
    ) {}
}