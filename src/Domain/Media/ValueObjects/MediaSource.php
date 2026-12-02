<?php
declare(strict_types=1);

namespace App\Domain\Media\ValueObjects;

enum MediaSource: string
{
    case LOCAL_UPLOAD = 'LOCAL_UPLOAD';
    case EXTERNAL_URL = 'EXTERNAL_URL';
}
