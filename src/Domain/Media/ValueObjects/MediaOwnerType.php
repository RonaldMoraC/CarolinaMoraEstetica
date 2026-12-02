<?php
declare(strict_types=1);

namespace App\Domain\Media\ValueObjects;

enum MediaOwnerType: string
{
    case SERVICE = 'SERVICE';
    case PRODUCT = 'PRODUCT';
}
