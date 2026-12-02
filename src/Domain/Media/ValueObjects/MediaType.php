<?php
declare(strict_types=1);

namespace App\Domain\Media\ValueObjects;

enum MediaType: string
{
    case IMAGE = 'IMAGE';
    case VIDEO = 'VIDEO';
}
