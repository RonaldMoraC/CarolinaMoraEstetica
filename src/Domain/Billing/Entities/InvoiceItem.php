<?php

declare(strict_types=1);

namespace App\Domain\Billing\Entities;

use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Shared\ValueObjects\Money;
use DateTimeImmutable;

/**
 * InvoiceItem — Entidad de Dominio del Eje Financiero
 *
 * Representa una línea de factura (polimórfica: SERVICE o PRODUCT).
 * reference_id apunta a service_id o product_id según item_type.
 */
class InvoiceItem
{
    private ?int $invoiceItemId = null;
    private int $invoiceId;
    private string $itemType; // 'SERVICE' o 'PRODUCT'
    private int $referenceId;
    private string $referenceCode;
    private string $description;
    private float $quantity;
    private Money $unitPrice;
    private Money $discountAmount;
    private float $taxRate; // porcentaje, ej. 19.00
    private Money $taxAmount;
    private Money $lineTotal;
    private ?int $appointmentId = null;
    private ?int $professionalProfileId = null;
    private int $sortOrder;
    private DateTimeImmutable $createdAt;

    private const VALID_ITEM_TYPES = ['SERVICE', 'PRODUCT'];

    public function __construct(
        int $invoiceId,
        string $itemType,
        int $referenceId,
        string $referenceCode,
        string $description,
        float $quantity,
        Money $unitPrice,
        Money $discountAmount,
        float $taxRate,
        Money $taxAmount,
        Money $lineTotal,
        ?int $appointmentId = null,
        ?int $professionalProfileId = null,
        int $sortOrder = 0
    ) {
        $this->invoiceId = $invoiceId;
        $this->setItemType($itemType);
        $this->referenceId = $referenceId;
        $this->referenceCode = $referenceCode;
        $this->description = $description;
        $this->quantity = $quantity;
        $this->unitPrice = $unitPrice;
        $this->discountAmount = $discountAmount;
        $this->taxRate = $taxRate;
        $this->taxAmount = $taxAmount;
        $this->lineTotal = $lineTotal;
        $this->appointmentId = $appointmentId;
        $this->professionalProfileId = $professionalProfileId;
        $this->sortOrder = $sortOrder;

        $this->createdAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
    }

    private function setItemType(string $itemType): void
    {
        $upper = strtoupper($itemType);
        if (!in_array($upper, self::VALID_ITEM_TYPES, true)) {
            throw new DomainException(
                "Tipo de item inválido: '{$itemType}'. Permitidos: " . implode(', ', self::VALID_ITEM_TYPES),
                'InvoiceItem'
            );
        }
        $this->itemType = $upper;
    }

    public function getInvoiceItemId(): ?int
    {
        return $this->invoiceItemId;
    }

    public function setInvoiceItemId(int $id): void
    {
        $this->invoiceItemId = $id;
    }

    public function getInvoiceId(): int
    {
        return $this->invoiceId;
    }

    public function setInvoiceId(int $invoiceId): void
    {
        $this->invoiceId = $invoiceId;
    }

    public function getItemType(): string
    {
        return $this->itemType;
    }

    public function getReferenceId(): int
    {
        return $this->referenceId;
    }

    public function getReferenceCode(): string
    {
        return $this->referenceCode;
    }

    public function getDescription(): string
    {
        return $this->description;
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

    public function getAppointmentId(): ?int
    {
        return $this->appointmentId;
    }

    public function getProfessionalProfileId(): ?int
    {
        return $this->professionalProfileId;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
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
            'invoice_item_id' => $this->invoiceItemId,
            'invoice_id' => $this->invoiceId,
            'item_type' => $this->itemType,
            'reference_id' => $this->referenceId,
            'reference_code' => $this->referenceCode,
            'description' => $this->description,
            'quantity' => $this->quantity,
            'unit_price' => $this->unitPrice->toDecimal(),
            'discount_amount' => $this->discountAmount->toDecimal(),
            'tax_rate' => $this->taxRate,
            'tax_amount' => $this->taxAmount->toDecimal(),
            'line_total' => $this->lineTotal->toDecimal(),
            'appointment_id' => $this->appointmentId,
            'professional_profile_id' => $this->professionalProfileId,
            'sort_order' => $this->sortOrder,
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
            (int) $data['invoice_id'],
            $data['item_type'],
            (int) $data['reference_id'],
            $data['reference_code'],
            $data['description'],
            (float) $data['quantity'],
            Money::fromDecimal((float) $data['unit_price']),
            Money::fromDecimal((float) $data['discount_amount']),
            (float) $data['tax_rate'],
            Money::fromDecimal((float) $data['tax_amount']),
            Money::fromDecimal((float) $data['line_total']),
            $data['appointment_id'] !== null ? (int) $data['appointment_id'] : null,
            $data['professional_profile_id'] !== null ? (int) $data['professional_profile_id'] : null,
            (int) ($data['sort_order'] ?? 0)
        );
        $entity->setInvoiceItemId((int) $data['invoice_item_id']);
        $entity->createdAt = new DateTimeImmutable($data['created_at']);
        return $entity;
    }
}