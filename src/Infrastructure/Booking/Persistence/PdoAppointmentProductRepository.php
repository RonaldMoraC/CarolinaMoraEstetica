<?php
declare(strict_types=1);

namespace App\Infrastructure\Booking\Persistence;

use App\Domain\Booking\Entities\AppointmentProduct;
use App\Domain\Booking\Repositories\AppointmentProductRepositoryInterface;
use App\Domain\Shared\ValueObjects\Money;
use PDO;

/**
 * Implementación PDO de AppointmentProductRepositoryInterface.
 *
 * Maneja persistencia de productos suministrados durante citas IN_PROGRESS.
 */
class PdoAppointmentProductRepository implements AppointmentProductRepositoryInterface
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function findById(int $appointmentProductId): ?AppointmentProduct
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM appointment_product WHERE appointment_product_id = ?'
        );
        $stmt->execute([$appointmentProductId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return AppointmentProduct::fromArray($row);
    }

    public function findByAppointmentId(int $appointmentId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM appointment_product WHERE appointment_id = ? ORDER BY created_at ASC'
        );
        $stmt->execute([$appointmentId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $products = [];
        foreach ($rows as $row) {
            $products[] = AppointmentProduct::fromArray($row);
        }

        return $products;
    }

    public function findByAppointmentAndProfessional(int $appointmentId, int $professionalProfileId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM appointment_product WHERE appointment_id = ? AND supplied_by_professional_id = ? ORDER BY created_at ASC'
        );
        $stmt->execute([$appointmentId, $professionalProfileId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $products = [];
        foreach ($rows as $row) {
            $products[] = AppointmentProduct::fromArray($row);
        }

        return $products;
    }

    public function findByProductId(int $productId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM appointment_product WHERE product_id = ? ORDER BY created_at ASC'
        );
        $stmt->execute([$productId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $products = [];
        foreach ($rows as $row) {
            $products[] = AppointmentProduct::fromArray($row);
        }

        return $products;
    }

    public function save(AppointmentProduct $appointmentProduct): int
    {
        $data = $appointmentProduct->toArray();

        $stmt = $this->pdo->prepare(
            'INSERT INTO appointment_product (
                appointment_id, product_id, quantity, unit_price, discount_amount,
                tax_rate, tax_amount, line_total, supplied_by_professional_id, notes, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $data['appointment_id'],
            $data['product_id'],
            $data['quantity'],
            $data['unit_price'],
            $data['discount_amount'],
            $data['tax_rate'],
            $data['tax_amount'],
            $data['line_total'],
            $data['supplied_by_professional_id'],
            $data['notes'],
            $data['created_at'],
        ]);

        $id = (int) $this->pdo->lastInsertId();
        $appointmentProduct->setAppointmentProductId($id);

        return $id;
    }

    public function saveBatch(array $products): array
    {
        $ids = [];

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO appointment_product (
                    appointment_id, product_id, quantity, unit_price, discount_amount,
                    tax_rate, tax_amount, line_total, supplied_by_professional_id, notes, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );

            foreach ($products as $product) {
                $data = $product->toArray();

                $stmt->execute([
                    $data['appointment_id'],
                    $data['product_id'],
                    $data['quantity'],
                    $data['unit_price'],
                    $data['discount_amount'],
                    $data['tax_rate'],
                    $data['tax_amount'],
                    $data['line_total'],
                    $data['supplied_by_professional_id'],
                    $data['notes'],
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

    public function update(AppointmentProduct $appointmentProduct): bool
    {
        $data = $appointmentProduct->toArray();

        $stmt = $this->pdo->prepare(
            'UPDATE appointment_product SET
                quantity = ?, unit_price = ?, discount_amount = ?, tax_rate = ?,
                tax_amount = ?, line_total = ?, supplied_by_professional_id = ?, notes = ?
            WHERE appointment_product_id = ?'
        );

        $result = $stmt->execute([
            $data['quantity'],
            $data['unit_price'],
            $data['discount_amount'],
            $data['tax_rate'],
            $data['tax_amount'],
            $data['line_total'],
            $data['supplied_by_professional_id'],
            $data['notes'],
            $data['appointment_product_id'],
        ]);

        return $result;
    }

    public function deleteByAppointmentId(int $appointmentId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM appointment_product WHERE appointment_id = ?'
        );
        $stmt->execute([$appointmentId]);

        return $stmt->rowCount() > 0;
    }
}