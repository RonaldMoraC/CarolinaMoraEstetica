<?php

declare(strict_types=1);

namespace App\Application\Billing\GetPaymentHistory;

use App\Domain\Billing\Repositories\InvoiceRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;

/**
 * GetClientPaymentHistoryUseCase
 *
 * Caso de Uso: Recupera el historial de pagos del cliente autenticado con soporte
 * de paginación. Devuelve los datos enriquecidos (servicio, profesional, fechas)
 * necesarios para renderizar la vista "Mis Pagos" en la PWA.
 *
 * NOTA: Clase sin `final` para permitir mocking en PHPUnit (lección de F-08).
 *
 * Skill 1:  Tipado estricto completo.
 * Skill 7:  Todas las fechas se normalizan a America/Bogota antes de retornar.
 * Skill 12: El repositorio ejecuta 1 sola query JOIN (sin N+1).
 */
class GetClientPaymentHistoryUseCase
{
    private const TIMEZONE = 'America/Bogota';

    public function __construct(
        private readonly InvoiceRepositoryInterface $invoiceRepository
    ) {}

    /**
     * Ejecuta el caso de uso.
     *
     * @param GetClientPaymentHistoryDTO $dto Parámetros de consulta validados
     * @return array{
     *   data: array<int, array<string, mixed>>,
     *   meta: array{total: int, page: int, per_page: int, total_pages: int}
     * }
     */
    public function execute(GetClientPaymentHistoryDTO $dto): array
    {
        $tz = new DateTimeZone(self::TIMEZONE);

        // 1. Contar el total de registros para la paginación
        $total = $this->invoiceRepository->countPaymentsByClientUserId($dto->userId);

        // 2. Recuperar la página solicitada (Skill 12: 1 query JOIN, sin N+1)
        $rows = $this->invoiceRepository->findPaymentsByClientUserId(
            $dto->userId,
            $dto->perPage,
            $dto->offset
        );

        // 3. Normalizar fechas a America/Bogota (Skill 7)
        $data = array_map(function (array $row) use ($tz): array {
            // Normalizar payment_date
            if (!empty($row['payment_date'])) {
                $dt = new DateTimeImmutable($row['payment_date'], $tz);
                $row['payment_date'] = $dt->format('Y-m-d H:i:s');
            }

            // Normalizar scheduled_timestamp
            if (!empty($row['scheduled_timestamp'])) {
                $dt = new DateTimeImmutable($row['scheduled_timestamp'], $tz);
                $row['scheduled_timestamp'] = $dt->format('Y-m-d H:i:s');
            }

            // Casteos de tipos para consistencia en JSON
            $row['payment_id']    = (int) ($row['payment_id'] ?? 0);
            $row['appointment_id'] = (int) ($row['appointment_id'] ?? 0);
            $row['amount']        = number_format((float) ($row['amount'] ?? 0), 2, '.', '');
            $row['final_price']   = number_format((float) ($row['final_price'] ?? 0), 2, '.', '');

            return $row;
        }, $rows);

        // 4. Calcular total de páginas
        $totalPages = $dto->perPage > 0
            ? (int) ceil($total / $dto->perPage)
            : 0;

        return [
            'data' => $data,
            'meta' => [
                'total'       => $total,
                'page'        => $dto->page,
                'per_page'    => $dto->perPage,
                'total_pages' => $totalPages,
            ],
        ];
    }
}
