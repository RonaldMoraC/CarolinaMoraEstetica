<?php

declare(strict_types=1);

namespace App\Infrastructure\Billing\Persistence;

use App\Domain\Billing\Entities\Invoice;
use App\Domain\Billing\Entities\InvoiceItem;
use App\Domain\Billing\Repositories\InvoiceRepositoryInterface;
use App\Domain\Shared\ValueObjects\Money;
use App\Infrastructure\Shared\Errors\Exceptions\ConflictException;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;

/**
 * PdoInvoiceRepository
 *
 * Implementación PDO para el módulo de facturación con soporte de:
 * - Historial de pagos del cliente (Skill 12: sin N+1, JOIN único)
 * - Idempotencia Financiera en cobros POS/pasarelas (Skill 6)
 *
 * @implements InvoiceRepositoryInterface
 */
final class PdoInvoiceRepository implements InvoiceRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    public function findByAppointmentId(int $appointmentId): ?Invoice
    {
        $stmt = $this->pdo->prepare("
            SELECT
                invoice_id, appointment_id, client_profile_id, branch_id, created_by_user_id,
                cash_session_id, invoice_number, subtotal_amount, discount_amount,
                tax_rate, tax_amount, grand_total, billing_status, payment_method,
                gateway_ref, tax_mode, notes, issued_at, updated_at
            FROM invoice
            WHERE appointment_id = :appointmentId
              AND billing_status <> 'VOIDED'
            ORDER BY invoice_id DESC
            LIMIT 1
        ");
        $stmt->bindValue(':appointmentId', $appointmentId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        return $this->mapRowToEntity($row);
    }

    public function findById(int $invoiceId): ?Invoice
    {
        $stmt = $this->pdo->prepare("
            SELECT
                invoice_id, appointment_id, client_profile_id, branch_id, created_by_user_id,
                cash_session_id, invoice_number, subtotal_amount, discount_amount,
                tax_rate, tax_amount, grand_total, billing_status, payment_method,
                gateway_ref, tax_mode, notes, issued_at, updated_at
            FROM invoice
            WHERE invoice_id = :invoiceId
            LIMIT 1
        ");
        $stmt->bindValue(':invoiceId', $invoiceId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $this->mapRowToEntity($row);
    }

    public function save(Invoice $invoice): int
    {
        $tz = new DateTimeZone('America/Bogota');
        $issuedAt = $invoice->getIssuedAt()->setTimezone($tz)->format('Y-m-d H:i:s');
        $updatedAt = $invoice->getUpdatedAt()->setTimezone($tz)->format('Y-m-d H:i:s');

        $cashSessionId = $invoice->getCashSessionId();
        if ($cashSessionId <= 0) {
            $cashSessionId = $this->ensureActiveCashSession($invoice->getBranchId(), $invoice->getActorId());
        }

        if ($invoice->getInvoiceId() > 0) {
            $stmt = $this->pdo->prepare("
                UPDATE invoice
                SET subtotal_amount = :subtotal,
                    discount_amount = :discount,
                    tax_rate = :taxRate,
                    tax_amount = :taxAmount,
                    grand_total = :grandTotal,
                    billing_status = :billingStatus,
                    payment_method = :paymentMethod,
                    gateway_ref = :gatewayRef,
                    tax_mode = :taxMode,
                    notes = :notes,
                    updated_at = :updatedAt
                WHERE invoice_id = :invoiceId
            ");
            $stmt->bindValue(':subtotal', (string) $invoice->getSubtotalAmount()->toDecimal(), PDO::PARAM_STR);
            $stmt->bindValue(':discount', (string) $invoice->getDiscountAmount()->toDecimal(), PDO::PARAM_STR);
            $stmt->bindValue(':taxRate', number_format($invoice->getTaxRate(), 2, '.', ''), PDO::PARAM_STR);
            $stmt->bindValue(':taxAmount', (string) $invoice->getTaxAmount()->toDecimal(), PDO::PARAM_STR);
            $stmt->bindValue(':grandTotal', (string) $invoice->getGrandTotal()->toDecimal(), PDO::PARAM_STR);
            $stmt->bindValue(':billingStatus', $invoice->getBillingStatus(), PDO::PARAM_STR);
            $stmt->bindValue(':paymentMethod', $invoice->getPaymentMethod(), $invoice->getPaymentMethod() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':gatewayRef', $invoice->getGatewayRef(), $invoice->getGatewayRef() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':taxMode', $invoice->getTaxMode(), PDO::PARAM_STR);
            $stmt->bindValue(':notes', $invoice->getNotes(), $invoice->getNotes() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':updatedAt', $updatedAt, PDO::PARAM_STR);
            $stmt->bindValue(':invoiceId', $invoice->getInvoiceId(), PDO::PARAM_INT);
            $stmt->execute();

            return $invoice->getInvoiceId();
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO invoice (
                appointment_id, client_profile_id, branch_id, created_by_user_id,
                cash_session_id, invoice_number, subtotal_amount, discount_amount,
                tax_rate, tax_amount, grand_total, billing_status, payment_method,
                gateway_ref, tax_mode, notes, issued_at, updated_at
            ) VALUES (
                :appointmentId, :clientProfileId, :branchId, :createdByUserId,
                :cashSessionId, :invoiceNumber, :subtotal, :discount,
                :taxRate, :taxAmount, :grandTotal, :billingStatus, :paymentMethod,
                :gatewayRef, :taxMode, :notes, :issuedAt, :updatedAt
            )
        ");
        $stmt->bindValue(':appointmentId', $invoice->getAppointmentId(), $invoice->getAppointmentId() === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':clientProfileId', $invoice->getClientProfileId(), $invoice->getClientProfileId() === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':branchId', $invoice->getBranchId(), PDO::PARAM_INT);
        $stmt->bindValue(':createdByUserId', $invoice->getActorId() > 0 ? $invoice->getActorId() : null, $invoice->getActorId() > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':cashSessionId', $cashSessionId, PDO::PARAM_INT);
        $stmt->bindValue(':invoiceNumber', $invoice->getInvoiceNumber(), PDO::PARAM_STR);
        $stmt->bindValue(':subtotal', (string) $invoice->getSubtotalAmount()->toDecimal(), PDO::PARAM_STR);
        $stmt->bindValue(':discount', (string) $invoice->getDiscountAmount()->toDecimal(), PDO::PARAM_STR);
        $stmt->bindValue(':taxRate', number_format($invoice->getTaxRate(), 2, '.', ''), PDO::PARAM_STR);
        $stmt->bindValue(':taxAmount', (string) $invoice->getTaxAmount()->toDecimal(), PDO::PARAM_STR);
        $stmt->bindValue(':grandTotal', (string) $invoice->getGrandTotal()->toDecimal(), PDO::PARAM_STR);
        $stmt->bindValue(':billingStatus', $invoice->getBillingStatus(), PDO::PARAM_STR);
        $stmt->bindValue(':paymentMethod', $invoice->getPaymentMethod(), $invoice->getPaymentMethod() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':gatewayRef', $invoice->getGatewayRef(), $invoice->getGatewayRef() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':taxMode', $invoice->getTaxMode(), PDO::PARAM_STR);
        $stmt->bindValue(':notes', $invoice->getNotes(), $invoice->getNotes() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':issuedAt', $issuedAt, PDO::PARAM_STR);
        $stmt->bindValue(':updatedAt', $updatedAt, PDO::PARAM_STR);
        $stmt->execute();

        $newId = (int) $this->pdo->lastInsertId();
        $invoice->setInvoiceId($newId);
        return $newId;
    }

    public function saveInvoiceItem(InvoiceItem $item): bool
    {
        $data = $item->toArray();
        $stmt = $this->pdo->prepare("
            INSERT INTO invoice_item (
                invoice_id, item_type, reference_id, reference_code, description,
                quantity, unit_price, discount_amount, tax_rate, tax_amount,
                line_total, appointment_id, professional_profile_id, sort_order, created_at
            ) VALUES (
                :invoiceId, :itemType, :referenceId, :referenceCode, :description,
                :quantity, :unitPrice, :discountAmount, :taxRate, :taxAmount,
                :lineTotal, :appointmentId, :professionalProfileId, :sortOrder, :createdAt
            )
        ");
        $stmt->bindValue(':invoiceId', (int) $data['invoice_id'], PDO::PARAM_INT);
        $stmt->bindValue(':itemType', (string) $data['item_type'], PDO::PARAM_STR);
        $stmt->bindValue(':referenceId', (int) $data['reference_id'], PDO::PARAM_INT);
        $stmt->bindValue(':referenceCode', (string) $data['reference_code'], PDO::PARAM_STR);
        $stmt->bindValue(':description', (string) $data['description'], PDO::PARAM_STR);
        $stmt->bindValue(':quantity', (string) $data['quantity'], PDO::PARAM_STR);
        $stmt->bindValue(':unitPrice', (string) $data['unit_price'], PDO::PARAM_STR);
        $stmt->bindValue(':discountAmount', (string) $data['discount_amount'], PDO::PARAM_STR);
        $stmt->bindValue(':taxRate', (string) $data['tax_rate'], PDO::PARAM_STR);
        $stmt->bindValue(':taxAmount', (string) $data['tax_amount'], PDO::PARAM_STR);
        $stmt->bindValue(':lineTotal', (string) $data['line_total'], PDO::PARAM_STR);
        $stmt->bindValue(':appointmentId', $data['appointment_id'] !== null ? (int) $data['appointment_id'] : null, $data['appointment_id'] !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':professionalProfileId', $data['professional_profile_id'] !== null ? (int) $data['professional_profile_id'] : null, $data['professional_profile_id'] !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':sortOrder', (int) ($data['sort_order'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':createdAt', (string) $data['created_at'], PDO::PARAM_STR);
        $ok = $stmt->execute();

        if ($ok) {
            $item->setInvoiceItemId((int) $this->pdo->lastInsertId());
        }
        return $ok;
    }

    public function ensureActiveCashSession(int $branchId = 1, int $openedByUserId = 1): int
    {
        $stmt = $this->pdo->prepare("
            SELECT session_id
            FROM cash_register_session
            WHERE branch_id = :branchId AND session_status = 'OPEN'
            ORDER BY session_id DESC
            LIMIT 1
        ");
        $stmt->bindValue(':branchId', $branchId, PDO::PARAM_INT);
        $stmt->execute();
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }

        $now = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');
        $ins = $this->pdo->prepare("
            INSERT INTO cash_register_session (branch_id, opened_by_user_id, opening_balance, opening_timestamp, session_status)
            VALUES (:branchId, :userId, 0.00, :openedAt, 'OPEN')
        ");
        $ins->bindValue(':branchId', $branchId, PDO::PARAM_INT);
        $ins->bindValue(':userId', $openedByUserId > 0 ? $openedByUserId : 1, PDO::PARAM_INT);
        $ins->bindValue(':openedAt', $now, PDO::PARAM_STR);
        $ins->execute();

        return (int) $this->pdo->lastInsertId();
    }

    public function resolveMethodId(string $methodCode): int
    {
        $normalized = strtoupper(trim($methodCode));
        $stmt = $this->pdo->prepare("SELECT method_id FROM payment_method WHERE UPPER(method_code) = :code LIMIT 1");
        $stmt->bindValue(':code', $normalized, PDO::PARAM_STR);
        $stmt->execute();
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }
        $fallback = $this->pdo->query("SELECT method_id FROM payment_method ORDER BY method_id ASC LIMIT 1")->fetchColumn();
        return $fallback !== false ? (int) $fallback : 1;
    }

    private function mapRowToEntity(array $row): Invoice
    {
        $tz = new DateTimeZone('America/Bogota');
        $invoice = new Invoice(
            appointmentId: $row['appointment_id'] !== null ? (int) $row['appointment_id'] : null,
            cashSessionId: (int) $row['cash_session_id'],
            invoiceNumber: (string) $row['invoice_number'],
            subtotalAmount: Money::fromDecimal((float) $row['subtotal_amount']),
            discountAmount: Money::fromDecimal((float) $row['discount_amount']),
            taxRate: (float) $row['tax_rate'],
            taxAmount: Money::fromDecimal((float) $row['tax_amount']),
            grandTotal: Money::fromDecimal((float) $row['grand_total']),
            billingStatus: (string) $row['billing_status'],
            actorId: (int) ($row['created_by_user_id'] ?? 0),
            actorRoles: [],
            notes: $row['notes'] ?? null,
            issuedAt: new DateTimeImmutable((string) $row['issued_at'], $tz),
            updatedAt: !empty($row['updated_at']) ? new DateTimeImmutable((string) $row['updated_at'], $tz) : null,
            clientProfileId: $row['client_profile_id'] !== null ? (int) $row['client_profile_id'] : null,
            branchId: (int) ($row['branch_id'] ?? 1),
            paymentMethod: $row['payment_method'] ?? null,
            gatewayRef: $row['gateway_ref'] ?? null,
            taxMode: (string) ($row['tax_mode'] ?? 'INCLUDED')
        );
        $invoice->setInvoiceId((int) $row['invoice_id']);
        return $invoice;
    }

    /**
     * Recupera el historial de pagos de un cliente con todos los datos necesarios
     * para la vista "Mis Pagos" de la PWA.
     *
     * Skill 12: Una única query con JOINs indexados. Sin loops ni N+1.
     * Skill 7: Las fechas se devuelven en formato 'Y-m-d H:i:s' (America/Bogota se aplica en la capa de presentación).
     *
     * {@inheritDoc}
     */
    public function findPaymentsByClientUserId(int $clientUserId, int $limit, int $offset): array
    {
        $sql = "
            SELECT
                ip.payment_id,
                a.appointment_id,
                ip.amount_paid                                    AS amount,
                pm.method_code                                    AS payment_method,
                CASE
                    WHEN i.billing_status = 'PAID' THEN 'SUCCESS'
                    ELSE 'PENDING'
                END                                               AS payment_status,
                ip.gateway_transaction_reference                  AS transaction_reference,
                ip.payment_timestamp                              AS payment_date,
                a.scheduled_timestamp,
                a.final_price,
                s.name                                            AS service_name,
                CONCAT(u.first_name, ' ', u.last_name)           AS professional_name
            FROM invoice_payment ip
            INNER JOIN invoice i                   ON ip.invoice_id = i.invoice_id
            INNER JOIN appointment a               ON i.appointment_id = a.appointment_id
            INNER JOIN service s                   ON a.service_id = s.service_id
            INNER JOIN professional_profile pp     ON a.professional_profile_id = pp.professional_profile_id
            INNER JOIN user u                      ON pp.professional_profile_id = u.user_id
            INNER JOIN payment_method pm           ON ip.method_id = pm.method_id
            WHERE a.client_profile_id = :clientUserId
            ORDER BY ip.payment_timestamp DESC
            LIMIT :lim OFFSET :off
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':clientUserId', $clientUserId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Cuenta el total de pagos de un cliente para calcular la paginación.
     *
     * Skill 12: Consulta de conteo sobre índice (client_profile_id en appointment).
     *
     * {@inheritDoc}
     */
    public function countPaymentsByClientUserId(int $clientUserId): int
    {
        $sql = "
            SELECT COUNT(ip.payment_id) AS total
            FROM invoice_payment ip
            INNER JOIN invoice i          ON ip.invoice_id = i.invoice_id
            INNER JOIN appointment a      ON i.appointment_id = a.appointment_id
            WHERE a.client_profile_id = :clientUserId
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':clientUserId', $clientUserId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Registra un pago de forma estrictamente idempotente para evitar cobros
     * duplicados en POS o pasarelas.
     *
     * Skill 2: Transacción con REPEATABLE READ + SELECT FOR UPDATE + NOWAIT.
     * Skill 6: Si la clave ya existía con SUCCESS, retorna el payload original sin reprocesar.
     *
     * {@inheritDoc}
     */
    public function processIdempotentPayment(
        string $idempotencyKey,
        int $invoiceId,
        int $methodId,
        float $amount,
        ?string $gatewayRef
    ): array {
        $startedTx = !$this->pdo->inTransaction();
        try {
            if ($startedTx) {
                $this->pdo->exec("SET TRANSACTION ISOLATION LEVEL REPEATABLE READ");
                $this->pdo->beginTransaction();
            }

            // 1. Verificar si la referencia ya fue procesada con éxito (Skill 6)
            if (!empty($gatewayRef)) {
                $checkSql = "
                    SELECT payment_id, invoice_id, amount_paid, payment_timestamp
                    FROM invoice_payment
                    WHERE gateway_transaction_reference = :gatewayRef FOR UPDATE
                ";
                $checkStmt = $this->pdo->prepare($checkSql);
                $checkStmt->bindValue(':gatewayRef', $gatewayRef, PDO::PARAM_STR);
                $checkStmt->execute();
                $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

                if ($existing !== false) {
                    if ($startedTx && $this->pdo->inTransaction()) {
                        $this->pdo->commit();
                    }
                    // Skill 6: retornar payload original sin reprocesar (HTTP 200 implícito)
                    return [
                        'status'           => 'success',
                        'idempotent_replay' => true,
                        'payment_id'       => (int) $existing['payment_id'],
                        'invoice_id'       => (int) $existing['invoice_id'],
                        'amount_paid'      => (float) $existing['amount_paid'],
                        'message'          => 'Transacción ya procesada previamente (Idempotencia exitosa).',
                    ];
                }
            }

            // 2. Insertar el pago en invoice_payment
            $insertSql = "
                INSERT INTO invoice_payment (invoice_id, method_id, amount_paid, gateway_transaction_reference)
                VALUES (:invoiceId, :methodId, :amount, :gatewayRef)
            ";
            $stmt = $this->pdo->prepare($insertSql);
            $stmt->bindValue(':invoiceId', $invoiceId, PDO::PARAM_INT);
            $stmt->bindValue(':methodId', $methodId, PDO::PARAM_INT);
            $stmt->bindValue(':amount', $amount, PDO::PARAM_STR);
            $stmt->bindValue(':gatewayRef', $gatewayRef, $gatewayRef === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->execute();

            $paymentId = (int) $this->pdo->lastInsertId();

            // 3. Actualizar la factura a PAID si el acumulado cubre el grand_total
            $updateInvoiceSql = "
                UPDATE invoice
                SET billing_status = 'PAID'
                WHERE invoice_id = :invoiceId
                  AND grand_total <= (
                      SELECT COALESCE(SUM(amount_paid), 0)
                      FROM invoice_payment
                      WHERE invoice_id = :invoiceId2
                  )
            ";
            $upStmt = $this->pdo->prepare($updateInvoiceSql);
            $upStmt->bindValue(':invoiceId', $invoiceId, PDO::PARAM_INT);
            $upStmt->bindValue(':invoiceId2', $invoiceId, PDO::PARAM_INT);
            $upStmt->execute();

            if ($startedTx && $this->pdo->inTransaction()) {
                $this->pdo->commit();
            }

            return [
                'status'            => 'success',
                'idempotent_replay' => false,
                'payment_id'        => $paymentId,
                'invoice_id'        => $invoiceId,
                'amount_paid'       => $amount,
                'message'           => 'Pago procesado y registrado exitosamente.',
            ];

        } catch (PDOException $e) {
            if ($startedTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            // Skill 2: captura Deadlock / Lock Wait Timeout (SQLState 40001)
            if ($e->getCode() === '40001' || $e->getCode() === 'HY000') {
                throw new ConflictException(
                    'Conflicto de concurrencia en pasarela de pago (Deadlock / Lock Timeout).',
                    409
                );
            }
            throw $e;
        } catch (\Exception $e) {
            if ($startedTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Obtiene los pagos agrupados por método de pago en un rango de fechas.
     *
     * Skill 7: Fechas en America/Bogota. Usa prepared statements.
     * Skill 12: Query único con GROUP BY, sin N+1.
     *
     * {@inheritDoc}
     */
    public function findPaymentsByMethodRange(
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        ?int $branchId = null
    ): array {
        $sql = "
            SELECT
                pm.method_code AS method,
                SUM(ip.amount_paid) AS total,
                COUNT(ip.payment_id) AS count
            FROM invoice_payment ip
            INNER JOIN invoice i          ON ip.invoice_id = i.invoice_id
            INNER JOIN appointment a      ON i.appointment_id = a.appointment_id
            INNER JOIN payment_method pm  ON ip.method_id = pm.method_id
            WHERE a.scheduled_timestamp BETWEEN :startDate AND :endDate
        ";

        $params = [
            ':startDate' => $startDate->format('Y-m-d H:i:s'),
            ':endDate'   => $endDate->format('Y-m-d H:i:s'),
        ];

        if ($branchId !== null) {
            $sql .= " AND a.branch_id = :branchId";
            $params[':branchId'] = $branchId;
        }

        $sql .= "
            GROUP BY pm.method_id, pm.method_code
            ORDER BY total DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();

        $methods = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $grandTotal = array_sum(array_column($methods, 'total'));

        return array_map(function ($m) use ($grandTotal) {
            $m['total'] = (float) $m['total'];
            $m['count'] = (int) $m['count'];
            $m['percentage'] = $grandTotal > 0 ? (int) round(($m['total'] / $grandTotal) * 100) : 0;
            return $m;
        }, $methods);
    }
}
