<?php
declare(strict_types=1);

namespace App\Domain\Media\ValueObjects;

enum UsageMoment: string
{
    case BEFORE = 'BEFORE';
    case AFTER  = 'AFTER';
    case BOTH   = 'BOTH';
}
