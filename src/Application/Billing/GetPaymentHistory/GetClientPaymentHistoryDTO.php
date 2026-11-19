<?php

declare(strict_types=1);

namespace App\Application\Billing\GetPaymentHistory;

use App\Domain\Shared\Exceptions\DomainException;

/**
 * GetClientPaymentHistoryDTO
 *
 * Objeto de Transferencia de Datos para la consulta del historial de pagos
 * del cliente autenticado en la PWA.
 *
 * Skill 1: Tipado estricto en todas las propiedades y parámetros.
 * Skill 10: Validación perimetral de datos de entrada antes de llegar al Use Case.
 */
final class GetClientPaymentHistoryDTO
{
    public readonly int $userId;
    public readonly int $page;
    public readonly int $perPage;
    public readonly int $offset;

    private const MIN_PER_PAGE = 1;
    private const MAX_PER_PAGE = 50;

    public function __construct(int $userId, int $page, int $perPage)
    {
        if ($userId <= 0) {
            throw new DomainException('El ID de usuario debe ser un entero positivo.');
        }

        if ($page < 1) {
            throw new DomainException('El número de página debe ser mayor o igual a 1.');
        }

        if ($perPage < self::MIN_PER_PAGE || $perPage > self::MAX_PER_PAGE) {
            throw new DomainException(
                "El parámetro per_page debe estar entre " . self::MIN_PER_PAGE
                . " y " . self::MAX_PER_PAGE . "."
            );
        }

        $this->userId  = $userId;
        $this->page    = $page;
        $this->perPage = $perPage;
        $this->offset  = ($page - 1) * $perPage;
    }
}
