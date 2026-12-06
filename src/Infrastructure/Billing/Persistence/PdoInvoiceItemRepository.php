<?php
declare(strict_types=1);

namespace App\Infrastructure\Billing\Persistence;

use App\Domain\Billing\Entities\InvoiceItem;
use App\Domain\Billing\Repositories\InvoiceItemRepositoryInterface;
use App\Domain\Shared\ValueObjects\Money;
use PDO;

/**
 * Implementación PDO de InvoiceItemRepositoryInterface.
 *
 * Maneja persistencia de ítems de factura (polimórficos: SERVICE/PRODUCT).
 * Incluye bulk insert optimizado para múltiples ítems.
 */
class PdoInvoiceItemRepository implements InvoiceItemRepositoryInterface
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function findById(int $invoiceItemId): ?InvoiceItem
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM invoice_item WHERE invoice_item_id = ?'
        );
        $stmt->execute([$invoiceItemId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return InvoiceItem::fromArray($row);
    }

    public function findByInvoiceId(int $invoiceId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM invoice_item WHERE invoice_id = ? ORDER BY sort_order ASC, invoice_item_id ASC'
        );
        $stmt->execute([$invoiceId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        foreach ($rows as $row) {
            $items[] = InvoiceItem::fromArray($row);
        }

        return $items;
    }

    public function findByAppointmentId(int $appointmentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM invoice_item WHERE appointment_id = ? ORDER BY sort_order ASC, invoice_item_id ASC'
        );
        $stmt->execute([$appointmentId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        foreach ($rows as $row) {
            $items[] = InvoiceItem::fromArray($row);
        }

        return $items;
    }

    public function findByReference(string $itemType, int $referenceId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM invoice_item WHERE item_type = ? AND reference_id = ? ORDER BY invoice_item_id ASC'
        );
        $stmt->execute([strtoupper($itemType), $referenceId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        foreach ($rows as $row) {
            $items[] = InvoiceItem::fromArray($row);
        }

        return $items;
    }

    public function save(InvoiceItem $invoiceItem): int
    {
        $data = $invoiceItem->toArray();

        $stmt = $this->pdo->prepare(
            'INSERT INTO invoice_item (
                invoice_id, item_type, reference_id, reference_code, description,
                quantity, unit_price, discount_amount, tax_rate, tax_amount, line_total,
                appointment_id, professional_profile_id, sort_order, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $data['invoice_id'],
            $data['item_type'],
            $data['reference_id'],
            $data['reference_code'],
            $data['description'],
            $data['quantity'],
            $data['unit_price'],
            $data['discount_amount'],
            $data['tax_rate'],
            $data['tax_amount'],
            $data['line_total'],
            $data['appointment_id'],
            $data['professional_profile_id'],
            $data['sort_order'],
            $data['created_at'],
        ]);

        $id = (int) $this->pdo->lastInsertId();
        $invoiceItem->setInvoiceItemId($id);

        return $id;
    }

    public function saveBatch(array $items): array
    {
        $ids = [];

        // Transacción para atomicidad del bulk insert
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO invoice_item (
                    invoice_id, item_type, reference_id, reference_code, description,
                    quantity, unit_price, discount_amount, tax_rate, tax_amount, line_total,
                    appointment_id, professional_profile_id, sort_order, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );

            foreach ($items as $item) {
                $data = $item->toArray();

                $stmt->execute([
                    $data['invoice_id'],
                    $data['item_type'],
                    $data['reference_id'],
                    $data['reference_code'],
                    $data['description'],
                    $data['quantity'],
                    $data['unit_price'],
                    $data['discount_amount'],
                    $data['tax_rate'],
                    $data['tax_amount'],
                    $data['line_total'],
                    $data['appointment_id'],
                    $data['professional_profile_id'],
                    $data['sort_order'],
                    $data['created_at'],
                ]);

                $ids[] = (int) $this->pdo->lastInsertId();
            }

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $ids;
    }

    public function deleteByInvoiceId(int $invoiceId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM invoice_item WHERE invoice_id = ?'
        );
        $stmt->execute([$invoiceId]);

        return $stmt->rowCount() > 0;
    }
}