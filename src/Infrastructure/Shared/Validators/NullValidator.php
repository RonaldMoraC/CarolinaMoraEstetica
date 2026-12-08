<?php
declare(strict_types=1);

namespace App\Infrastructure\Shared\Validators;

use App\Application\Shared\Validators\ValidatorInterface;

final class NullValidator implements ValidatorInterface
{
    public function __construct() {}
}