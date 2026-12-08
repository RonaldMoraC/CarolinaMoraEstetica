<?php

declare(strict_types=1);

namespace App\Infrastructure\Billing\Http;

use App\Application\Shared\Audit\AuditService;
use App\Domain\Billing\Entities\Invoice;
use App\Domain\Billing\Entities\InvoiceItem;
use App\Domain\Shared\ValueObjects\Money;
use App\Infrastructure\Billing\Persistence\PdoInvoiceRepository;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;

final class GetInvoicesController
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly PdoInvoiceRepository $invoiceRepository,
        private readonly ?AuditService $auditService = null
    ) {}

    /**
     * GET /api/v1/billing/invoices
     */
    public function index(array $params = []): void
    {
        try {
            $query = $_GET;
            $dateFrom = trim((string) ($query['date_from'] ?? ''));
            $dateTo = trim((string) ($query['date_to'] ?? ''));
            $status = strtoupper(trim((string) ($query['status'] ?? '')));
            $search = trim((string) ($query['search'] ?? ''));
            $limit = min(200, max(1, (int) ($query['limit'] ?? 50)));
            $offset = max(0, (int) ($query['offset'] ?? 0));

            $where = ["i.billing_status <> 'VOIDED'"];
            $bindings = [];

            if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
                $where[] = "i.issued_at >= :dateFrom";
                $bindings[':dateFrom'] = $dateFrom . ' 00:00:00';
            }
            if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                $where[] = "i.issued_at <= :dateTo";
                $bindings[':dateTo'] = $dateTo . ' 23:59:59';
            }
            if ($status !== '' && $status !== 'ALL') {
                $where[] = "i.billing_status = :status";
                $bindings[':status'] = $status;
            }
            if ($search !== '') {
                $where[] = "(i.invoice_number LIKE :q1 OR CONCAT(COALESCE(cu.first_name,''), ' ', COALESCE(cu.last_name,'')) LIKE :q2 OR COALESCE(cu.auth_phone,'') LIKE :q3)";
                $like = '%' . $search . '%';
                $bindings[':q1'] = $like;
                $bindings[':q2'] = $like;
                $bindings[':q3'] = $like;
            }

            $whereSql = implode(' AND ', $where);

            $sql = "
                SELECT
                    i.invoice_id,
                    i.appointment_id,
                    i.client_profile_id,
                    i.branch_id,
                    i.invoice_number,
                    i.subtotal_amount,
                    i.discount_amount,
                    i.tax_rate,
                    i.tax_amount,
                    i.grand_total,
                    i.billing_status,
                    i.payment_method,
                    i.gateway_ref,
                    i.tax_mode,
                    i.notes,
                    i.issued_at,
                    i.updated_at,
                    COALESCE(CONCAT(cu.first_name, ' ', cu.last_name), 'Cliente Mostrador') AS client_name,
                    cu.auth_phone AS client_phone,
                    a.scheduled_timestamp AS appointment_date,
                    (SELECT COUNT(*) FROM invoice_item ii WHERE ii.invoice_id = i.invoice_id) AS items_count
                FROM invoice i
                LEFT JOIN appointment a ON i.appointment_id = a.appointment_id
                LEFT JOIN user cu ON COALESCE(i.client_profile_id, a.client_profile_id) = cu.user_id
                WHERE {$whereSql}
                ORDER BY i.issued_at DESC, i.invoice_id DESC
                LIMIT :lim OFFSET :off
            ";

            $stmt = $this->pdo->prepare($sql);
            foreach ($bindings as $k => $v) {
                $stmt->bindValue($k, $v, PDO::PARAM_STR);
            }
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $summarySql = "
                SELECT
                    COALESCE(SUM(CASE WHEN i.billing_status = 'PAID' THEN i.grand_total ELSE 0 END), 0) AS total_paid,
                    COALESCE(SUM(CASE WHEN i.billing_status IN ('UNPAID', 'PARTIALLY_PAID') THEN i.grand_total ELSE 0 END), 0) AS total_unpaid,
                    SUM(CASE WHEN i.billing_status = 'PAID' THEN 1 ELSE 0 END) AS count_paid,
                    SUM(CASE WHEN i.billing_status IN ('UNPAID', 'PARTIALLY_PAID') THEN 1 ELSE 0 END) AS count_unpaid
                FROM invoice i
                LEFT JOIN appointment a ON i.appointment_id = a.appointment_id
                LEFT JOIN user cu ON COALESCE(i.client_profile_id, a.client_profile_id) = cu.user_id
                WHERE {$whereSql}
            ";
            $sumStmt = $this->pdo->prepare($summarySql);
            foreach ($bindings as $k => $v) {
                $sumStmt->bindValue($k, $v, PDO::PARAM_STR);
            }
            $sumStmt->execute();
            $summary = $sumStmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $tz = new DateTimeZone('America/Bogota');
            $today = (new DateTimeImmutable('now', $tz))->format('Y-m-d');
            $todayStmt = $this->pdo->prepare("
                SELECT COALESCE(SUM(grand_total), 0)
                FROM invoice
                WHERE billing_status = 'PAID'
                  AND issued_at BETWEEN :start AND :end
            ");
            $todayStmt->execute([
                ':start' => $today . ' 00:00:00',
                ':end' => $today . ' 23:59:59',
            ]);
            $todayIncome = (float) $todayStmt->fetchColumn();

            ResponseHelper::json(200, true, 'Listado de facturas obtenido.', [
                'invoices' => array_map(static function (array $r): array {
                    return [
                        'invoice_id' => (int) $r['invoice_id'],
                        'appointment_id' => $r['appointment_id'] !== null ? (int) $r['appointment_id'] : null,
                        'client_profile_id' => $r['client_profile_id'] !== null ? (int) $r['client_profile_id'] : null,
                        'branch_id' => (int) ($r['branch_id'] ?? 1),
                        'invoice_number' => $r['invoice_number'],
                        'subtotal_amount' => (float) $r['subtotal_amount'],
                        'discount_amount' => (float) $r['discount_amount'],
                        'tax_rate' => (float) $r['tax_rate'],
                        'tax_amount' => (float) $r['tax_amount'],
                        'grand_total' => (float) $r['grand_total'],
                        'billing_status' => $r['billing_status'],
                        'payment_method' => $r['payment_method'],
                        'gateway_ref' => $r['gateway_ref'],
                        'tax_mode' => $r['tax_mode'] ?? 'NONE',
                        'notes' => $r['notes'],
                        'issued_at' => $r['issued_at'],
                        'client_name' => $r['client_name'],
                        'client_phone' => $r['client_phone'],
                        'appointment_date' => $r['appointment_date'],
                        'items_count' => (int) ($r['items_count'] ?? 0),
                    ];
                }, $rows),
                'summary' => [
                    'total_paid' => (float) ($summary['total_paid'] ?? 0),
                    'total_unpaid' => (float) ($summary['total_unpaid'] ?? 0),
                    'count_paid' => (int) ($summary['count_paid'] ?? 0),
                    'count_unpaid' => (int) ($summary['count_unpaid'] ?? 0),
                    'today_income' => $todayIncome,
                ],
            ]);
        } catch (\Throwable $e) {
            error_log('[GetInvoicesController::index] ' . $e->getMessage());
            GlobalExceptionHandler::emitRfc7807Response(
                500,
                'https://carolinamoraestetica.com/errors/internal-server-error',
                'Error al listar facturas',
                'No fue posible obtener el listado de facturación.',
                '/api/v1/billing/invoices'
            );
        }
    }

    /**
     * POST /api/v1/billing/invoices/direct
     * Venta directa de productos en mostrador (sin cita).
     */
    public function createDirect(array $params = []): void
    {
        $authUser = $params['auth_user'] ?? null;
        if (!$authUser || !isset($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(401, 'https://carolinamoraestetica.com/errors/unauthorized', 'No autorizado', 'Autenticación requerida.', '/api/v1/billing/invoices/direct');
            return;
        }

        $actorId = (int) $authUser['user_id'];
        $actorRoles = (array) ($authUser['roles'] ?? []);
        $body = $params['body'] ?? json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];

        $itemsInput = $body['items'] ?? [];
        if (!is_array($itemsInput) || empty($itemsInput)) {
            GlobalExceptionHandler::emitRfc7807Response(400, 'https://carolinamoraestetica.com/errors/validation', 'Ítems requeridos', 'Debe incluir al menos un producto o servicio para facturar.', '/api/v1/billing/invoices/direct');
            return;
        }

        $clientProfileId = !empty($body['client_profile_id']) ? (int) $body['client_profile_id'] : null;
        $branchId = !empty($body['branch_id']) ? (int) $body['branch_id'] : 1;
        $deferPayment = !empty($body['defer_payment']);
        $paymentMethod = strtoupper(trim((string) ($body['payment_method'] ?? ($deferPayment ? 'DEFERRED' : 'CASH'))));
        $gatewayRef = isset($body['gateway_ref']) && trim((string) $body['gateway_ref']) !== '' ? trim((string) $body['gateway_ref']) : null;
        $notes = isset($body['notes']) && trim((string) $body['notes']) !== '' ? trim((string) $body['notes']) : null;
        $discountVal = max(0.0, (float) ($body['discount_amount'] ?? 0));

        $tz = new DateTimeZone('America/Bogota');
        $now = new DateTimeImmutable('now', $tz);
        $nowStr = $now->format('Y-m-d H:i:s');

        try {
            $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $this->pdo->beginTransaction();

            // Cargar config IVA de sucursal
            $bStmt = $this->pdo->prepare("SELECT applies_tax, default_tax_rate, tax_included_in_price FROM branch WHERE branch_id = :bid LIMIT 1");
            $bStmt->execute([':bid' => $branchId]);
            $bRow = $bStmt->fetch(PDO::FETCH_ASSOC) ?: ['applies_tax' => 0, 'default_tax_rate' => 0, 'tax_included_in_price' => 1];

            $preparedItems = [];
            $rawTotal = 0.0;

            foreach ($itemsInput as $idx => $entry) {
                $type = strtoupper(trim((string) ($entry['item_type'] ?? 'PRODUCT')));
                $refId = (int) ($entry['reference_id'] ?? $entry['product_id'] ?? $entry['service_id'] ?? 0);
                $qty = max(0.01, (float) ($entry['quantity'] ?? 1));

                if ($refId <= 0) {
                    throw new \RuntimeException('Referencia de ítem inválida en línea ' . ($idx + 1));
                }

                if ($type === 'PRODUCT') {
                    $pStmt = $this->pdo->prepare("SELECT id, sku, name, unit_price, current_stock, is_active FROM product WHERE id = :pid FOR UPDATE");
                    $pStmt->execute([':pid' => $refId]);
                    $prod = $pStmt->fetch(PDO::FETCH_ASSOC);
                    if (!$prod || !(int) $prod['is_active']) {
                        throw new \RuntimeException("El producto #{$refId} no existe o está inactivo.");
                    }
                    $stock = (int) $prod['current_stock'];
                    if ($stock < $qty) {
                        throw new \RuntimeException("Stock insuficiente para {$prod['name']}. Disponible: {$stock}, solicitado: {$qty}.");
                    }

                    $newStock = (int) max(0, $stock - (int) ceil($qty));
                    $upStmt = $this->pdo->prepare("UPDATE product SET current_stock = :newStock WHERE id = :pid");
                    $upStmt->execute([':newStock' => $newStock, ':pid' => $refId]);

                    $mvStmt = $this->pdo->prepare("
                        INSERT INTO inventory_movement (product_id, movement_type, quantity, reason, movement_date)
                        VALUES (:pid, 'SALIDA_VENTA', :qty, :reason, :createdAt)
                    ");
                    $mvStmt->execute([
                        ':pid' => $refId,
                        ':qty' => (int) ceil($qty),
                        ':reason' => 'Venta POS mostrador (usuario #' . $actorId . ')',
                        ':createdAt' => $nowStr,
                    ]);

                    $unitVal = isset($entry['unit_price']) && (float) $entry['unit_price'] >= 0
                        ? (float) $entry['unit_price']
                        : (float) $prod['unit_price'];
                    $lineVal = round($unitVal * $qty, 2);
                    $rawTotal += $lineVal;

                    $preparedItems[] = new InvoiceItem(
                        invoiceId: 0,
                        itemType: 'PRODUCT',
                        referenceId: $refId,
                        referenceCode: (string) ($prod['sku'] ?? ('PRD-' . $refId)),
                        description: (string) $prod['name'],
                        quantity: $qty,
                        unitPrice: Money::fromDecimal($unitVal),
                        discountAmount: Money::fromDecimal(0.0),
                        taxRate: 0.0,
                        taxAmount: Money::fromDecimal(0.0),
                        lineTotal: Money::fromDecimal($lineVal),
                        appointmentId: null,
                        professionalProfileId: null,
                        sortOrder: (int) $idx
                    );
                } else {
                    $sStmt = $this->pdo->prepare("SELECT service_id, CONCAT('SRV-', service_id) AS service_code, name, base_price FROM service WHERE service_id = :sid LIMIT 1");
                    $sStmt->execute([':sid' => $refId]);
                    $srv = $sStmt->fetch(PDO::FETCH_ASSOC);
                    if (!$srv) {
                        throw new \RuntimeException("El servicio #{$refId} no existe.");
                    }
                    $unitVal = isset($entry['unit_price']) && (float) $entry['unit_price'] >= 0
                        ? (float) $entry['unit_price']
                        : (float) $srv['base_price'];
                    $lineVal = round($unitVal * $qty, 2);
                    $rawTotal += $lineVal;

                    $preparedItems[] = new InvoiceItem(
                        invoiceId: 0,
                        itemType: 'SERVICE',
                        referenceId: $refId,
                        referenceCode: (string) ($srv['service_code'] ?? ('SRV-' . $refId)),
                        description: (string) $srv['name'],
                        quantity: $qty,
                        unitPrice: Money::fromDecimal($unitVal),
                        discountAmount: Money::fromDecimal(0.0),
                        taxRate: 0.0,
                        taxAmount: Money::fromDecimal(0.0),
                        lineTotal: Money::fromDecimal($lineVal),
                        appointmentId: null,
                        professionalProfileId: null,
                        sortOrder: (int) $idx
                    );
                }
            }

            $netBase = max(0.0, $rawTotal - $discountVal);
            $appliesTax = (bool) ((int) ($bRow['applies_tax'] ?? 0));
            $cfgRate = (float) ($bRow['default_tax_rate'] ?? 0.0);
            $included = (bool) ((int) ($bRow['tax_included_in_price'] ?? 1));

            $taxRate = 0.0;
            $taxMode = 'EXEMPT';
            $subtotalVal = $netBase;
            $taxVal = 0.0;
            $grandTotalVal = $netBase;

            if ($appliesTax && $cfgRate > 0) {
                $taxRate = $cfgRate;
                if ($included) {
                    $taxMode = 'INCLUDED';
                    $subtotalVal = round($netBase / (1 + ($taxRate / 100)), 2);
                    $taxVal = round($netBase - $subtotalVal, 2);
                    $grandTotalVal = round($netBase, 2);
                } else {
                    $taxMode = 'EXCLUDED';
                    $subtotalVal = round($netBase, 2);
                    $taxVal = round($netBase * ($taxRate / 100), 2);
                    $grandTotalVal = round($subtotalVal + $taxVal, 2);
                }
            }

            $cashSessionId = $this->invoiceRepository->ensureActiveCashSession($branchId, $actorId);
            $invoiceNumber = 'POS-' . $now->format('Ymd') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
            $billingStatus = $deferPayment ? 'UNPAID' : 'PAID';

            $invoice = new Invoice(
                appointmentId: null,
                cashSessionId: $cashSessionId,
                invoiceNumber: $invoiceNumber,
                subtotalAmount: Money::fromDecimal($subtotalVal),
                discountAmount: Money::fromDecimal($discountVal),
                taxRate: $taxRate,
                taxAmount: Money::fromDecimal($taxVal),
                grandTotal: Money::fromDecimal($grandTotalVal),
                billingStatus: $billingStatus,
                actorId: $actorId,
                actorRoles: $actorRoles,
                notes: $notes,
                issuedAt: $now,
                updatedAt: $now,
                clientProfileId: $clientProfileId,
                branchId: $branchId,
                paymentMethod: $deferPayment ? null : $paymentMethod,
                gatewayRef: $gatewayRef,
                taxMode: $taxMode
            );

            $invoiceId = $this->invoiceRepository->save($invoice);
            foreach ($preparedItems as $item) {
                $item->setInvoiceId($invoiceId);
                $this->invoiceRepository->saveInvoiceItem($item);
            }

            if (!$deferPayment && $grandTotalVal > 0) {
                $methodId = $this->invoiceRepository->resolveMethodId($paymentMethod);
                $payStmt = $this->pdo->prepare("
                    INSERT INTO invoice_payment (invoice_id, method_id, amount_paid, gateway_transaction_reference, payment_timestamp)
                    VALUES (:iid, :mid, :amt, :ref, :ts)
                ");
                $payStmt->execute([
                    ':iid' => $invoiceId,
                    ':mid' => $methodId,
                    ':amt' => number_format($grandTotalVal, 2, '.', ''),
                    ':ref' => $gatewayRef,
                    ':ts' => $nowStr,
                ]);

                $cfStmt = $this->pdo->prepare("
                    INSERT INTO cash_flow_transaction (session_id, transaction_type, amount, concept, registered_at)
                    VALUES (:sessionId, 'INFLOW_INVOICE', :amount, :concept, :createdAt)
                ");
                $cfStmt->execute([
                    ':sessionId' => $cashSessionId,
                    ':amount' => number_format($grandTotalVal, 2, '.', ''),
                    ':concept' => 'Venta directa POS ' . $invoiceNumber,
                    ':createdAt' => $nowStr,
                ]);
            }

            $this->pdo->commit();

            if ($this->auditService !== null) {
                $this->auditService->record($actorId, 'CREATE', 'invoice', $invoiceId, [], $invoice->toArray());
            }

            ResponseHelper::json(201, true, 'Venta registrada exitosamente.', [
                'invoice_id' => $invoiceId,
                'invoice_number' => $invoiceNumber,
                'billing_status' => $billingStatus,
                'subtotal_amount' => $subtotalVal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxVal,
                'tax_mode' => $taxMode,
                'grand_total' => $grandTotalVal,
            ]);
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[GetInvoicesController::createDirect] ' . $e->getMessage());
            GlobalExceptionHandler::emitRfc7807Response(409, 'https://carolinamoraestetica.com/errors/conflict', 'Conflicto de concurrencia o datos', 'No se pudo completar la venta directa. Intenta nuevamente.', '/api/v1/billing/invoices/direct');
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            GlobalExceptionHandler::emitRfc7807Response(422, 'https://carolinamoraestetica.com/errors/business-rule', 'Error en venta directa', $e->getMessage(), '/api/v1/billing/invoices/direct');
        }
    }

    /**
     * POST /api/v1/billing/invoices/{id}/pay
     * Cobrar una factura pendiente (UNPAID / PARTIALLY_PAID).
     */
    public function pay(array $params = []): void
    {
        $authUser = $params['auth_user'] ?? null;
        if (!$authUser || !isset($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(401, 'https://carolinamoraestetica.com/errors/unauthorized', 'No autorizado', 'Autenticación requerida.', '/api/v1/billing/invoices/pay');
            return;
        }

        $invoiceId = (int) ($params['id'] ?? 0);
        if ($invoiceId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(400, 'https://carolinamoraestetica.com/errors/invalid-id', 'ID inválido', 'ID de factura inválido.', '/api/v1/billing/invoices/pay');
            return;
        }

        $body = $params['body'] ?? json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
        $paymentMethod = strtoupper(trim((string) ($body['payment_method'] ?? 'CASH')));
        $gatewayRef = isset($body['gateway_ref']) && trim((string) $body['gateway_ref']) !== '' ? trim((string) $body['gateway_ref']) : null;
        $actorId = (int) $authUser['user_id'];

        $invoice = $this->invoiceRepository->findById($invoiceId);
        if (!$invoice) {
            GlobalExceptionHandler::emitRfc7807Response(404, 'https://carolinamoraestetica.com/errors/not-found', 'Factura no encontrada', "La factura #{$invoiceId} no existe.", "/api/v1/billing/invoices/{$invoiceId}/pay");
            return;
        }

        if ($invoice->getBillingStatus() === 'PAID') {
            ResponseHelper::json(200, true, 'La factura ya estaba pagada.', [
                'invoice_id' => $invoiceId,
                'billing_status' => 'PAID',
                'idempotent_replay' => true,
            ]);
            return;
        }

        $amountToPay = isset($body['amount']) && (float) $body['amount'] > 0
            ? (float) $body['amount']
            : (float) $invoice->getGrandTotal()->toDecimal();

        try {
            $methodId = $this->invoiceRepository->resolveMethodId($paymentMethod);
            $idempKey = 'PAY-' . $invoiceId . '-' . ($gatewayRef ?: uniqid('PAY-', true));
            $res = $this->invoiceRepository->processIdempotentPayment($idempKey, $invoiceId, $methodId, $amountToPay, $gatewayRef);

            if (empty($res['idempotent_replay'])) {
                $nowStr = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');
                $upInv = $this->pdo->prepare("UPDATE invoice SET payment_method = :pm, gateway_ref = COALESCE(:ref, gateway_ref), updated_at = :ts WHERE invoice_id = :id");
                $upInv->execute([':pm' => $paymentMethod, ':ref' => $gatewayRef, ':ts' => $nowStr, ':id' => $invoiceId]);

                $cfStmt = $this->pdo->prepare("
                    INSERT INTO cash_flow_transaction (session_id, transaction_type, amount, concept, registered_at)
                    VALUES (:sessionId, 'INFLOW_INVOICE', :amount, :concept, :createdAt)
                ");
                $cfStmt->execute([
                    ':sessionId' => $invoice->getCashSessionId() > 0 ? $invoice->getCashSessionId() : $this->invoiceRepository->ensureActiveCashSession($invoice->getBranchId(), $actorId),
                    ':amount' => number_format($amountToPay, 2, '.', ''),
                    ':concept' => 'Cobro factura ' . $invoice->getInvoiceNumber(),
                    ':createdAt' => $nowStr,
                ]);

                if ($this->auditService !== null) {
                    $this->auditService->record($actorId, 'PAY', 'invoice', $invoiceId, ['billing_status' => $invoice->getBillingStatus()], ['billing_status' => 'PAID', 'payment_method' => $paymentMethod, 'amount_paid' => $amountToPay]);
                }
            }

            ResponseHelper::json(200, true, 'Pago registrado exitosamente.', $res);
        } catch (\Throwable $e) {
            error_log('[GetInvoicesController::pay] ' . $e->getMessage());
            GlobalExceptionHandler::emitRfc7807Response(500, 'https://carolinamoraestetica.com/errors/internal-server-error', 'Error al registrar pago', 'No se pudo procesar el pago de la factura.', "/api/v1/billing/invoices/{$invoiceId}/pay");
        }
    }

    /**
     * GET /api/v1/billing/invoices/{id}/receipt
     */
    public function getReceipt(array $params = []): void
    {
        $invoiceId = (int) ($params['id'] ?? 0);
        if ($invoiceId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(400, 'https://carolinamoraestetica.com/errors/invalid-id', 'ID inválido', 'ID de factura inválido.', '/api/v1/billing/invoices/receipt');
            return;
        }

        $stmt = $this->pdo->prepare("
            SELECT
                i.*,
                b.branch_name AS branch_name,
                b.physical_address AS branch_address,
                b.contact_phone AS branch_phone,
                b.tax_id AS branch_tax_id,
                b.receipt_footer,
                COALESCE(CONCAT(cu.first_name, ' ', cu.last_name), 'Cliente Mostrador') AS client_name,
                cu.auth_phone AS client_phone,
                cu.email AS client_email
            FROM invoice i
            LEFT JOIN branch b ON i.branch_id = b.branch_id
            LEFT JOIN appointment a ON i.appointment_id = a.appointment_id
            LEFT JOIN user cu ON COALESCE(i.client_profile_id, a.client_profile_id) = cu.user_id
            WHERE i.invoice_id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $invoiceId]);
        $inv = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$inv) {
            GlobalExceptionHandler::emitRfc7807Response(404, 'https://carolinamoraestetica.com/errors/not-found', 'Factura no encontrada', "No existe la factura #{$invoiceId}.", "/api/v1/billing/invoices/{$invoiceId}/receipt");
            return;
        }

        $itStmt = $this->pdo->prepare("SELECT * FROM invoice_item WHERE invoice_id = :id ORDER BY sort_order ASC, invoice_item_id ASC");
        $itStmt->execute([':id' => $invoiceId]);
        $items = $itStmt->fetchAll(PDO::FETCH_ASSOC);

        $pmStmt = $this->pdo->prepare("
            SELECT ip.payment_id, ip.amount_paid, ip.gateway_transaction_reference, ip.payment_timestamp, pm.method_code, pm.name AS display_name
            FROM invoice_payment ip
            INNER JOIN payment_method pm ON ip.method_id = pm.method_id
            WHERE ip.invoice_id = :id
            ORDER BY ip.payment_id ASC
        ");
        $pmStmt->execute([':id' => $invoiceId]);
        $payments = $pmStmt->fetchAll(PDO::FETCH_ASSOC);

        ResponseHelper::json(200, true, 'Recibo obtenido.', [
            'invoice' => [
                'invoice_id' => (int) $inv['invoice_id'],
                'invoice_number' => $inv['invoice_number'],
                'appointment_id' => $inv['appointment_id'] !== null ? (int) $inv['appointment_id'] : null,
                'billing_status' => $inv['billing_status'],
                'payment_method' => $inv['payment_method'],
                'gateway_ref' => $inv['gateway_ref'],
                'tax_mode' => $inv['tax_mode'] ?? 'NONE',
                'subtotal_amount' => (float) $inv['subtotal_amount'],
                'discount_amount' => (float) $inv['discount_amount'],
                'tax_rate' => (float) $inv['tax_rate'],
                'tax_amount' => (float) $inv['tax_amount'],
                'grand_total' => (float) $inv['grand_total'],
                'notes' => $inv['notes'],
                'issued_at' => $inv['issued_at'],
            ],
            'branch' => [
                'name' => $inv['branch_name'] ?? 'Estética Carolina Mora',
                'address' => $inv['branch_address'] ?? '',
                'phone' => $inv['branch_phone'] ?? '',
                'tax_id' => $inv['branch_tax_id'] ?? '',
                'receipt_footer' => $inv['receipt_footer'] ?? '¡Gracias por confiar en Estética Carolina Mora!',
            ],
            'client' => [
                'name' => $inv['client_name'],
                'phone' => $inv['client_phone'],
                'email' => $inv['client_email'],
            ],
            'items' => array_map(static fn (array $r): array => [
                'invoice_item_id' => (int) $r['invoice_item_id'],
                'item_type' => $r['item_type'],
                'reference_code' => $r['reference_code'],
                'description' => $r['description'],
                'quantity' => (float) $r['quantity'],
                'unit_price' => (float) $r['unit_price'],
                'line_total' => (float) $r['line_total'],
            ], $items),
            'payments' => $payments,
        ]);
    }

    /**
     * GET /api/v1/billing/tax-settings
     */
    public function getTaxSettings(array $params = []): void
    {
        $branchId = (int) ($_GET['branch_id'] ?? 1);
        $stmt = $this->pdo->prepare("
            SELECT branch_id, branch_name, physical_address, contact_phone, applies_tax, default_tax_rate, tax_included_in_price, tax_id, receipt_footer
            FROM branch
            WHERE branch_id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $branchId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            GlobalExceptionHandler::emitRfc7807Response(404, 'https://carolinamoraestetica.com/errors/not-found', 'Sucursal no encontrada', 'No se encontró la sucursal.', '/api/v1/billing/tax-settings');
            return;
        }
        ResponseHelper::json(200, true, 'Configuración tributaria obtenida.', [
            'branch_id' => (int) $row['branch_id'],
            'name' => $row['branch_name'],
            'address' => $row['physical_address'],
            'phone' => $row['contact_phone'],
            'applies_tax' => (bool) ((int) $row['applies_tax']),
            'default_tax_rate' => (float) $row['default_tax_rate'],
            'tax_included_in_price' => (bool) ((int) $row['tax_included_in_price']),
            'tax_id' => $row['tax_id'] ?? '',
            'receipt_footer' => $row['receipt_footer'] ?? '',
        ]);
    }

    /**
     * PUT /api/v1/billing/tax-settings
     */
    public function updateTaxSettings(array $params = []): void
    {
        $authUser = $params['auth_user'] ?? null;
        if (!$authUser || !isset($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(401, 'https://carolinamoraestetica.com/errors/unauthorized', 'No autorizado', 'Autenticación requerida.', '/api/v1/billing/tax-settings');
            return;
        }
        $body = $params['body'] ?? json_decode(file_get_contents('php://input') ?: '{}', true) ?? [];
        $branchId = (int) ($body['branch_id'] ?? 1);
        $appliesTax = !empty($body['applies_tax']) ? 1 : 0;
        $taxRate = max(0.0, min(100.0, (float) ($body['default_tax_rate'] ?? 19.0)));
        $taxIncluded = !empty($body['tax_included_in_price']) ? 1 : 0;
        $taxId = trim((string) ($body['tax_id'] ?? ''));
        $receiptFooter = trim((string) ($body['receipt_footer'] ?? ''));

        $stmt = $this->pdo->prepare("
            UPDATE branch
            SET applies_tax = :applies,
                default_tax_rate = :rate,
                tax_included_in_price = :included,
                tax_id = :taxId,
                receipt_footer = :footer
            WHERE branch_id = :id
        ");
        $stmt->execute([
            ':applies' => $appliesTax,
            ':rate' => number_format($taxRate, 2, '.', ''),
            ':included' => $taxIncluded,
            ':taxId' => $taxId !== '' ? $taxId : null,
            ':footer' => $receiptFooter !== '' ? $receiptFooter : null,
            ':id' => $branchId,
        ]);

        if ($this->auditService !== null) {
            $this->auditService->record((int) $authUser['user_id'], 'UPDATE', 'branch', $branchId, [], [
                'applies_tax' => $appliesTax,
                'default_tax_rate' => $taxRate,
                'tax_included_in_price' => $taxIncluded,
                'tax_id' => $taxId,
            ]);
        }

        ResponseHelper::json(200, true, 'Configuración de IVA y recibos guardada.', [
            'branch_id' => $branchId,
            'applies_tax' => (bool) $appliesTax,
            'default_tax_rate' => $taxRate,
            'tax_included_in_price' => (bool) $taxIncluded,
            'tax_id' => $taxId,
            'receipt_footer' => $receiptFooter,
        ]);
    }
}
