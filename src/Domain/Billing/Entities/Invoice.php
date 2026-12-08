<?php

declare(strict_types=1);

namespace App\Domain\Billing\Entities;

use DateTimeImmutable;
use App\Domain\Shared\ValueObjects\Money;

/**
 * Invoice — Entidad de Dominio para Facturación
 *
 * Representa una factura comercial emitida a partir de una cita completada.
 * Incluye información de totales, impuestos, estado de pago y trazabilidad.
 */
class Invoice
{
    private int $invoiceId = 0;
    private ?int $appointmentId;
    private int $cashSessionId;
    private string $invoiceNumber;
    private Money $subtotalAmount;
    private Money $discountAmount;
    private float $taxRate;
    private Money $taxAmount;
    private Money $grandTotal;
    private string $billingStatus;
    private DateTimeImmutable $issuedAt;
    private DateTimeImmutable $updatedAt;
    private int $actorId;
    private array $actorRoles;
    private ?string $notes;
    private ?int $clientProfileId = null;
    private int $branchId = 1;
    private ?string $paymentMethod = null;
    private ?string $gatewayRef = null;
    private string $taxMode = 'INCLUDED';

    public function __construct(
        ?int $appointmentId,
        int $cashSessionId,
        string $invoiceNumber,
        Money $subtotalAmount,
        Money $discountAmount,
        float $taxRate,
        Money $taxAmount,
        Money $grandTotal,
        string $billingStatus,
        int $actorId,
        array $actorRoles,
        ?string $notes = null,
        ?DateTimeImmutable $issuedAt = null,
        ?DateTimeImmutable $updatedAt = null,
        ?int $clientProfileId = null,
        int $branchId = 1,
        ?string $paymentMethod = null,
        ?string $gatewayRef = null,
        string $taxMode = 'INCLUDED'
    ) {
        $this->appointmentId = $appointmentId;
        $this->cashSessionId = $cashSessionId;
        $this->invoiceNumber = $invoiceNumber;
        $this->subtotalAmount = $subtotalAmount;
        $this->discountAmount = $discountAmount;
        $this->taxRate = $taxRate;
        $this->taxAmount = $taxAmount;
        $this->grandTotal = $grandTotal;
        $this->billingStatus = $billingStatus;
        $this->actorId = $actorId;
        $this->actorRoles = $actorRoles;
        $this->notes = $notes;
        $this->issuedAt = $issuedAt ?? new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
        $this->updatedAt = $updatedAt ?? new DateTimeImmutable('now', new \DateTimeZone('America/Bogota'));
        $this->clientProfileId = $clientProfileId;
        $this->branchId = $branchId;
        $this->paymentMethod = $paymentMethod;
        $this->gatewayRef = $gatewayRef;
        $this->taxMode = $taxMode;
    }

    public function getInvoiceId(): int { return $this->invoiceId; }
    public function getAppointmentId(): ?int { return $this->appointmentId; }
    public function getCashSessionId(): int { return $this->cashSessionId; }
    public function getInvoiceNumber(): string { return $this->invoiceNumber; }
    public function getSubtotalAmount(): Money { return $this->subtotalAmount; }
    public function getDiscountAmount(): Money { return $this->discountAmount; }
    public function getTaxRate(): float { return $this->taxRate; }
    public function getTaxAmount(): Money { return $this->taxAmount; }
    public function getGrandTotal(): Money { return $this->grandTotal; }
    public function getBillingStatus(): string { return $this->billingStatus; }
    public function getIssuedAt(): DateTimeImmutable { return $this->issuedAt; }
    public function getUpdatedAt(): DateTimeImmutable { return $this->updatedAt; }
    public function getActorId(): int { return $this->actorId; }
    public function getActorRoles(): array { return $this->actorRoles; }
    public function getNotes(): ?string { return $this->notes; }
    public function getClientProfileId(): ?int { return $this->clientProfileId; }
    public function getBranchId(): int { return $this->branchId; }
    public function getPaymentMethod(): ?string { return $this->paymentMethod; }
    public function getGatewayRef(): ?string { return $this->gatewayRef; }
    public function getTaxMode(): string { return $this->taxMode; }

    public function setInvoiceId(int $id): void { $this->invoiceId = $id; }
    public function setTotalAmount(Money $amount): void { $this->grandTotal = $amount; $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota')); }
    public function setSubtotal(Money $amount): void { $this->subtotalAmount = $amount; $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota')); }
    public function setTaxAmount(Money $amount): void { $this->taxAmount = $amount; $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota')); }
    public function setTaxRate(float $rate): void { $this->taxRate = $rate; $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota')); }
    public function setStatus(string $status): void { $this->billingStatus = $status; $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota')); }
    public function setNotes(?string $notes): void { $this->notes = $notes; $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota')); }
    public function setPaymentMethod(?string $method): void { $this->paymentMethod = $method; $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota')); }
    public function setGatewayRef(?string $ref): void { $this->gatewayRef = $ref; $this->updatedAt = new DateTimeImmutable('now', new \DateTimeZone('America/Bogota')); }

    /**
     * Convierte la entidad a array para auditoría/persistencia.
     */
    public function toArray(): array
    {
        return [
            'invoice_id' => $this->invoiceId,
            'appointment_id' => $this->appointmentId,
            'client_profile_id' => $this->clientProfileId,
            'branch_id' => $this->branchId,
            'cash_session_id' => $this->cashSessionId,
            'invoice_number' => $this->invoiceNumber,
            'subtotal_amount' => (string) $this->subtotalAmount->toDecimal(),
            'discount_amount' => (string) $this->discountAmount->toDecimal(),
            'tax_rate' => $this->taxRate,
            'tax_amount' => (string) $this->taxAmount->toDecimal(),
            'grand_total' => (string) $this->grandTotal->toDecimal(),
            'billing_status' => $this->billingStatus,
            'payment_method' => $this->paymentMethod,
            'gateway_ref' => $this->gatewayRef,
            'tax_mode' => $this->taxMode,
            'issued_at' => $this->issuedAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
            'actor_id' => $this->actorId,
            'actor_roles' => json_encode($this->actorRoles),
            'notes' => $this->notes,
        ];
    }
}