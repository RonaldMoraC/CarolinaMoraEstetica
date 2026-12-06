<?php

declare(strict_types=1);

namespace App\Domain\Billing\Repositories;

use App\Domain\Billing\Entities\InvoiceItem;

interface InvoiceItemRepositoryInterface
{
    /**
     * Busca un item de factura por su ID.
     */
    public function findById(int $invoiceItemId): ?InvoiceItem;

    /**
     * Busca todos los items de una factura.
     *
     * @return InvoiceItem[]
     */
    public function findByInvoiceId(int $invoiceId): array;

    /**
     * Busca items de factura por cita origen.
     *
     * @return InvoiceItem[]
     */
    public function findByAppointmentId(int $appointmentId): array;

    /**
     * Busca items por tipo y referencia (servicio o producto).
     *
     * @param string $itemType 'SERVICE' o 'PRODUCT'
     * @param int    $referenceId service_id o product_id
     * @return InvoiceItem[]
     */
    public function findByReference(string $itemType, int $referenceId): array;

    /**
     * Guarda un nuevo item de factura.
     *
     * @return int ID del item creado.
     */
    public function save(InvoiceItem $invoiceItem): int;

    /**
     * Guarda múltiples items de factura en lote.
     *
     * @param InvoiceItem[] $items
     * @return int[] IDs de los items creados.
     */
    public function saveBatch(array $items): array;

    /**
     * Elimina items de factura por ID de factura (cascade delete).
     */
    public function deleteByInvoiceId(int $invoiceId): bool;
}