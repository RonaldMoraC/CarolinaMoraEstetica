<?php

declare(strict_types=1);

namespace App\Domain\Billing\Repositories;

use App\Domain\Billing\Entities\Invoice;
use DateTimeImmutable;

interface InvoiceRepositoryInterface
{
    /**
     * Recupera el historial de pagos de un cliente específico.
     *
     * Realiza un JOIN entre payment → appointment → service → user para obtener
     * todos los datos necesarios para el historial del cliente en una sola consulta.
     *
     * @param int $clientUserId ID del usuario cliente autenticado
     * @param int $limit        Número máximo de registros por página
     * @param int $offset       Desplazamiento para paginación
     * @return array<int, array<string, mixed>> Lista de pagos con datos enriquecidos
     */
    public function findPaymentsByClientUserId(int $clientUserId, int $limit, int $offset): array;

    /**
     * Cuenta el total de pagos de un cliente para calcular la paginación.
     *
     * @param int $clientUserId ID del usuario cliente autenticado
     * @return int Total de registros de pago del cliente
     */
    public function countPaymentsByClientUserId(int $clientUserId): int;

    /**
     * Busca una factura por ID de cita (para idempotencia).
     *
     * @param int $appointmentId ID de la cita
     * @return Invoice|null La factura si existe, null si no
     */
    public function findByAppointmentId(int $appointmentId): ?Invoice;

    /**
     * Guarda una factura.
     *
     * @param Invoice $invoice La factura a guardar
     * @return int ID de la factura guardada
     */
    public function save(Invoice $invoice): int;

    /**
     * Guarda un ítem de factura.
     *
     * @param \App\Domain\Billing\Entities\InvoiceItem $item El ítem a guardar
     * @return bool
     */
    public function saveInvoiceItem(\App\Domain\Billing\Entities\InvoiceItem $item): bool;

    /**
     * Registra un pago de forma estrictamente idempotente.
     *
     * Implementa el patrón Skill 6 (Idempotencia Financiera) para evitar cobros
     * duplicados originados por reintentos de pasarelas o dobles clics.
     *
     * @param string      $idempotencyKey Clave única de idempotencia
     * @param int         $invoiceId      ID de la factura asociada
     * @param int         $methodId       ID del método de pago
     * @param float       $amount         Monto pagado
     * @param string|null $gatewayRef     Referencia externa de la pasarela
     * @return array Resultado de la transacción con flag idempotent_replay
     */
    public function processIdempotentPayment(
        string $idempotencyKey,
        int $invoiceId,
        int $methodId,
        float $amount,
        ?string $gatewayRef
    ): array;

    /**
     * Obtiene los pagos agrupados por método de pago en un rango de fechas.
     *
     * @param DateTimeImmutable $startDate Fecha de inicio del rango
     * @param DateTimeImmutable $endDate   Fecha de fin del rango
     * @param int|null          $branchId  ID de sucursal opcional
     * @return array<int, array{method: string, total: float, count: int, percentage: int}>
     */
    public function findPaymentsByMethodRange(
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        ?int $branchId = null
    ): array;
}
