<?php

declare(strict_types=1);

namespace App\Domain\Booking\Entities;

use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Shared\ValueObjects\Money;
use DateTimeImmutable;

/**
 * AppointmentProduct — Entidad de Dominio del Eje Transaccional
 *
 * Representa un producto suministrado al cliente durante una cita (estado IN_PROGRESS).
 * Registra la deducción de stock y los detalles financieros del suministro.
 */
class AppointmentProduct
{
    private ?int $appointmentProductId = null;
    private int $appointmentId;
    private int $productId;
    private float $quantity;
    private Money $unitPrice;
    private Money $discountAmount;
    private float $taxRate; // porcentaje, ej. 19.00
    private Money $taxAmount;
    private Money $lineTotal;
    private int $suppliedByProfessionalId;
    private ?string $notes = null;
    private DateTimeImmutable $createdAt;

    public function __construct(
        int $appointmentId,
        int $productId,
        float $quantity,
        Money $unitPrice,
        Money $discountAmount,
        float $taxRate,
        Money $taxAmount,
        Money $lineTotal,
        int $suppliedByProfessionalId,
        ?string $notes = null
    ) {
        if ($quantity <= 0.0) {
            throw new DomainException(
                'La cantidad debe ser mayor a cero.',
                'AppointmentProduct'
            );
        }

        $this->appointmentId = $appointmentId;
        $this->productId = $productId;
        $this->quantity = $quantity;
        $this->unitPrice = $unitPrice;
        $this->discountAmount = $discountAmount;
        $this->taxRate = $taxRate;
        $this->taxAmount = $taxAmount;
        $this->lineTotal = $lineTotal;
        $this->suppliedByProfessionalId = $suppliedByProfessionalId;
        $this->notes = $notes;

        $this->createdAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    public function getAppointmentProductId(): ?int
    {
        return $this->appointmentProductId;
    }

    public function setAppointmentProductId(int $id): void
    {
        $this->appointmentProductId = $id;
    }

    public function getAppointmentId(): int
    {
        return $this->appointmentId;
    }

    public function getProductId(): int
    {
        return $this->productId;
    }

    public function getQuantity(): float
    {
        return $this->quantity;
    }

    public function getUnitPrice(): Money
    {
        return $this->unitPrice;
    }

    public function getDiscountAmount(): Money
    {
        return $this->discountAmount;
    }

    public function getTaxRate(): float
    {
        return $this->taxRate;
    }

    public function getTaxAmount(): Money
    {
        return $this->taxAmount;
    }

    public function getLineTotal(): Money
    {
        return $this->lineTotal;
    }

    public function getSuppliedByProfessionalId(): int
    {
        return $this->suppliedByProfessionalId;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): void
    {
        $this->notes = $notes;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * Convierte la entidad a array para persistencia.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'appointment_product_id' => $this->appointmentProductId,
            'appointment_id' => $this->appointmentId,
            'product_id' => $this->productId,
            'quantity' => $this->quantity,
            'unit_price' => $this->unitPrice->toDecimal(),
            'discount_amount' => $this->discountAmount->toDecimal(),
            'tax_rate' => $this->taxRate,
            'tax_amount' => $this->taxAmount->toDecimal(),
            'line_total' => $this->lineTotal->toDecimal(),
            'supplied_by_professional_id' => $this->suppliedByProfessionalId,
            'notes' => $this->notes,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Crea una entidad desde array de base de datos.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $entity = new self(
            (int) $data['appointment_id'],
            (int) $data['product_id'],
            (float) $data['quantity'],
            Money::fromDecimal((float) $data['unit_price']),
            Money::fromDecimal((float) $data['discount_amount']),
            (float) $data['tax_rate'],
            Money::fromDecimal((float) $data['tax_amount']),
            Money::fromDecimal((float) $data['line_total']),
            (int) $data['supplied_by_professional_id'],
            $data['notes'] ?? null
        );
        $entity->setAppointmentProductId((int) $data['appointment_product_id']);
        $entity->createdAt = new DateTimeImmutable($data['created_at']);
        return $entity;
    }
}