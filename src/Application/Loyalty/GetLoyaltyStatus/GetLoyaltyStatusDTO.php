<?php

declare(strict_types=1);

namespace App\Application\Loyalty\GetLoyaltyStatus;

use App\Domain\Shared\Exceptions\DomainException;

/**
 * GetLoyaltyStatusDTO
 *
 * DTO para la consulta de métricas del programa de fidelidad del cliente.
 *
 * Skill 1: Tipado estricto.
 * Skill 10: Validación perimetral.
 */
final class GetLoyaltyStatusDTO
{
    public readonly int $clientId;
    public readonly int $historyLimit;

    public function __construct(int $clientId, int $historyLimit = 5)
    {
        if ($clientId <= 0) {
            throw new DomainException('El ID de cliente debe ser un entero positivo.');
        }

        if ($historyLimit < 1 || $historyLimit > 20) {
            throw new DomainException('El límite de historial debe estar entre 1 y 20.');
        }

        $this->clientId = $clientId;
        $this->historyLimit = $historyLimit;
    }
}
