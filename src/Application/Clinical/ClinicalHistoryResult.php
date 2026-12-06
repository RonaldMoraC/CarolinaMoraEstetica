<?php
declare(strict_types=1);

namespace App\Application\Clinical;

use App\Domain\Clinical\Entities\ClinicalHistory;

/**
 * Result of capturing/creating a clinical history.
 *
 * @param ClinicalHistory $entity The created clinical history entity
 * @param bool $newlyCreated Whether this was a new creation (true) or an update (false)
 */
class ClinicalHistoryResult
{
    public function __construct(
        public ClinicalHistory $entity,
        public bool $newlyCreated = true
    ) {}
}