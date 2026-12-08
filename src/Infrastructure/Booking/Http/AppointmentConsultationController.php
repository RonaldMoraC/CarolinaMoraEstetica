<?php
declare(strict_types=1);

namespace App\Infrastructure\Booking\Http;

use App\Application\Shared\Audit\AuditService;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use App\Infrastructure\Shared\Security\AuthMiddleware;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * AppointmentConsultationController — Gestión Integral de Consulta en Cabina
 *
 * GET    /api/v1/booking/appointments/{id}/consultation
 * PATCH  /api/v1/booking/appointments/{id}/services/{appointmentServiceId}
 * DELETE /api/v1/booking/appointments/{id}/products/{appointmentProductId}
 * DELETE /api/v1/booking/appointments/{id}/services-extra/{serviceExtraId}
 */
final class AppointmentConsultationController
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly AuditService $auditService
    ) {}

    public function getConsultation(array $params = []): void
    {
        if (!$this->assertStaff($params)) {
            return;
        }

        $appointmentId = (int) ($params['id'] ?? 0);
        if ($appointmentId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(
                400,
                'https://carolinamoraestetica.com/errors/invalid-id',
                'ID inválido',
                'El ID de la cita debe ser un entero positivo.',
                '/api/v1/booking/appointments'
            );
            return;
        }

        $apptStmt = $this->pdo->prepare(
            "SELECT a.*, ast.status_code, ast.label AS status_label, ast.color_hex,
                    u_cli.first_name AS client_first_name, u_cli.last_name AS client_last_name,
                    u_cli.auth_phone AS client_phone, u_cli.email AS client_email,
                    cp.birth_date, cp.medical_notes_allergies, cp.previous_interventions, cp.contraindications_notes,
                    TRIM(CONCAT_WS(' ', u_prof.first_name, u_prof.last_name)) AS professional_name,
                    b.branch_name, b.applies_tax, b.default_tax_rate, b.tax_included_in_price, b.tax_id, b.receipt_footer
             FROM appointment a
             JOIN appointment_status ast ON ast.status_id = a.status_id
             JOIN user u_cli ON u_cli.user_id = a.client_profile_id
             LEFT JOIN client_profile cp ON cp.client_profile_id = a.client_profile_id
             LEFT JOIN user u_prof ON u_prof.user_id = a.professional_profile_id
             JOIN branch b ON b.branch_id = a.branch_id
             WHERE a.appointment_id = :id LIMIT 1"
        );
        $apptStmt->bindValue(':id', $appointmentId, PDO::PARAM_INT);
        $apptStmt->execute();
        $appt = $apptStmt->fetch(PDO::FETCH_ASSOC);

        if ($appt === false) {
            GlobalExceptionHandler::emitRfc7807Response(
                404,
                'https://carolinamoraestetica.com/errors/not-found',
                'Cita no encontrada',
                "No existe la cita #{$appointmentId}.",
                '/api/v1/booking/appointments/' . $appointmentId . '/consultation'
            );
            return;
        }

        // Servicios principales (appointment_service)
        $svcStmt = $this->pdo->prepare(
            "SELECT apps.appointment_service_id, apps.service_id, apps.service_order,
                    apps.base_price_at_booking, apps.agreed_price, apps.status,
                    apps.replaced_by_service_id, apps.price_adjustment_reason,
                    apps.duration_minutes_at_booking, s.name AS service_name,
                    sc.name AS category_name
             FROM appointment_service apps
             JOIN service s ON s.service_id = apps.service_id
             LEFT JOIN service_category sc ON sc.category_id = s.category_id
             WHERE apps.appointment_id = :id
             ORDER BY apps.service_order ASC, apps.appointment_service_id ASC"
        );
        $svcStmt->bindValue(':id', $appointmentId, PDO::PARAM_INT);
        $svcStmt->execute();
        $services = $svcStmt->fetchAll(PDO::FETCH_ASSOC);

        // Si la cita viene de legacy sin filas en appointment_service, sintetizar desde appointment.service_id
        if (empty($services) && !empty($appt['service_id'])) {
            $sStmt = $this->pdo->prepare(
                "SELECT s.service_id, s.name AS service_name, s.duration_minutes, s.base_price, sc.name AS category_name
                 FROM service s LEFT JOIN service_category sc ON sc.category_id = s.category_id
                 WHERE s.service_id = :sid LIMIT 1"
            );
            $sStmt->bindValue(':sid', (int) $appt['service_id'], PDO::PARAM_INT);
            $sStmt->execute();
            $sRow = $sStmt->fetch(PDO::FETCH_ASSOC);
            if ($sRow) {
                $services[] = [
                    'appointment_service_id' => 0,
                    'service_id' => (int) $sRow['service_id'],
                    'service_order' => 1,
                    'base_price_at_booking' => (float) $appt['total_price'],
                    'agreed_price' => (float) $appt['final_price'],
                    'status' => 'ACTIVE',
                    'replaced_by_service_id' => null,
                    'price_adjustment_reason' => null,
                    'duration_minutes_at_booking' => (int) $sRow['duration_minutes'],
                    'service_name' => $sRow['service_name'],
                    'category_name' => $sRow['category_name'],
                ];
            }
        }

        // Servicios adicionales (appointment_service_extra)
        $extStmt = $this->pdo->prepare(
            "SELECT ase.*, s.name AS service_name
             FROM appointment_service_extra ase
             JOIN service s ON s.service_id = ase.service_id
             WHERE ase.appointment_id = :id AND ase.status != 'CANCELLED'
             ORDER BY ase.created_at ASC"
        );
        $extStmt->bindValue(':id', $appointmentId, PDO::PARAM_INT);
        $extStmt->execute();
        $extraServices = $extStmt->fetchAll(PDO::FETCH_ASSOC);

        // Productos suministrados (appointment_product)
        $prodStmt = $this->pdo->prepare(
            "SELECT ap.*, p.name AS product_name, p.sku, p.current_stock
             FROM appointment_product ap
             JOIN product p ON p.id = ap.product_id
             WHERE ap.appointment_id = :id
             ORDER BY ap.created_at ASC"
        );
        $prodStmt->bindValue(':id', $appointmentId, PDO::PARAM_INT);
        $prodStmt->execute();
        $products = $prodStmt->fetchAll(PDO::FETCH_ASSOC);

        // Historia clínica de esta cita
        $chStmt = $this->pdo->prepare("SELECT * FROM clinical_history WHERE appointment_id = :id LIMIT 1");
        $chStmt->bindValue(':id', $appointmentId, PDO::PARAM_INT);
        $chStmt->execute();
        $clinicalHistory = $chStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($clinicalHistory !== null) {
            $clinicalHistory['fotos_antes_despues'] = !empty($clinicalHistory['fotos_antes_despues'])
                ? (json_decode((string) $clinicalHistory['fotos_antes_despues'], true) ?: [])
                : [];
        }

        // Factura si existe
        $invStmt = $this->pdo->prepare("SELECT * FROM invoice WHERE appointment_id = :id LIMIT 1");
        $invStmt->bindValue(':id', $appointmentId, PDO::PARAM_INT);
        $invStmt->execute();
        $invoice = $invStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        // Calcular totales en tiempo real
        $servicesSubtotal = 0.0;
        foreach ($services as &$s) {
            $s['appointment_service_id'] = (int) $s['appointment_service_id'];
            $s['service_id'] = (int) $s['service_id'];
            $s['base_price_at_booking'] = (float) $s['base_price_at_booking'];
            $s['agreed_price'] = $s['agreed_price'] !== null ? (float) $s['agreed_price'] : null;
            $effective = $s['agreed_price'] ?? $s['base_price_at_booking'];
            $s['effective_price'] = $effective;
            if (($s['status'] ?? 'ACTIVE') === 'ACTIVE') {
                $servicesSubtotal += $effective;
            }
        }
        unset($s);

        $extrasSubtotal = 0.0;
        foreach ($extraServices as &$e) {
            $e['appointment_service_extra_id'] = (int) $e['appointment_service_extra_id'];
            $e['service_id'] = (int) $e['service_id'];
            $e['unit_price'] = (float) $e['unit_price'];
            $e['line_total'] = (float) $e['line_total'];
            $extrasSubtotal += $e['line_total'];
        }
        unset($e);

        $productsSubtotal = 0.0;
        foreach ($products as &$p) {
            $p['appointment_product_id'] = (int) $p['appointment_product_id'];
            $p['product_id'] = (int) $p['product_id'];
            $p['quantity'] = (float) $p['quantity'];
            $p['unit_price'] = (float) $p['unit_price'];
            $p['line_total'] = (float) $p['line_total'];
            $productsSubtotal += $p['line_total'];
        }
        unset($p);

        $rawSubtotal = $servicesSubtotal + $extrasSubtotal + $productsSubtotal;
        $appliesTax = (bool) $appt['applies_tax'];
        $taxRate = $appliesTax ? (float) $appt['default_tax_rate'] : 0.0;
        $taxIncluded = (bool) $appt['tax_included_in_price'];

        if (!$appliesTax || $taxRate <= 0.0) {
            $taxAmount = 0.0;
            $grandTotal = $rawSubtotal;
        } elseif ($taxIncluded) {
            $taxAmount = round($rawSubtotal - ($rawSubtotal / (1 + ($taxRate / 100))), 2);
            $grandTotal = $rawSubtotal;
        } else {
            $taxAmount = round($rawSubtotal * ($taxRate / 100), 2);
            $grandTotal = round($rawSubtotal + $taxAmount, 2);
        }

        ResponseHelper::json(200, true, 'Datos de consulta cargados.', [
            'appointment' => [
                'appointment_id' => (int) $appt['appointment_id'],
                'client_profile_id' => (int) $appt['client_profile_id'],
                'professional_profile_id' => (int) $appt['professional_profile_id'],
                'branch_id' => (int) $appt['branch_id'],
                'scheduled_timestamp' => $appt['scheduled_timestamp'],
                'estimated_end_timestamp' => $appt['estimated_end_timestamp'],
                'status_code' => $appt['status_code'],
                'status_label' => $appt['status_label'],
                'color_hex' => $appt['color_hex'],
                'notes' => $appt['notes'],
                'client_name' => trim(($appt['client_first_name'] ?? '') . ' ' . ($appt['client_last_name'] ?? '')),
                'client_phone' => $appt['client_phone'],
                'client_email' => $appt['client_email'],
                'professional_name' => $appt['professional_name'],
            ],
            'patient_clinical_profile' => [
                'client_profile_id' => (int) $appt['client_profile_id'],
                'birth_date' => $appt['birth_date'],
                'medical_notes_allergies' => $appt['medical_notes_allergies'],
                'previous_interventions' => $appt['previous_interventions'],
                'contraindications_notes' => $appt['contraindications_notes'],
            ],
            'clinical_history' => $clinicalHistory,
            'services' => $services,
            'extra_services' => $extraServices,
            'products' => $products,
            'tax_config' => [
                'applies_tax' => $appliesTax,
                'default_tax_rate' => $taxRate,
                'tax_included_in_price' => $taxIncluded,
                'tax_id' => $appt['tax_id'],
                'receipt_footer' => $appt['receipt_footer'],
            ],
            'totals' => [
                'services_subtotal' => $servicesSubtotal,
                'extras_subtotal' => $extrasSubtotal,
                'products_subtotal' => $productsSubtotal,
                'subtotal' => $rawSubtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'grand_total' => $grandTotal,
            ],
            'invoice' => $invoice,
        ]);
    }

    /**
     * PATCH /api/v1/booking/appointments/{id}/services/{appointmentServiceId}
     * Permite:
     *   - Cambiar/reemplazar el servicio (new_service_id)
     *   - Ajustar el precio por valoración/dificultad (agreed_price, price_adjustment_reason)
     *   - Cancelar/quitar un servicio de la cita (action: 'cancel')
     */
    public function modifyBookedService(array $params = []): void
    {
        if (!$this->assertStaff($params)) {
            return;
        }

        $appointmentId = (int) ($params['id'] ?? 0);
        $apptServiceId = (int) ($params['appointmentServiceId'] ?? 0);
        $actorId = (int) ($params['auth_user']['user_id'] ?? 0);

        $raw = file_get_contents('php://input');
        $body = json_decode($raw ?: '', true) ?? [];

        if ($appointmentId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(400, 'https://carolinamoraestetica.com/errors/invalid-id', 'ID inválido', 'appointment_id inválido.', '/api/v1/booking/appointments');
            return;
        }

        try {
            $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $this->pdo->beginTransaction();

            // Bloqueo pesimista sobre la cita (Skill 2)
            $aStmt = $this->pdo->prepare(
                "SELECT a.appointment_id, a.service_id, a.total_price, a.final_price, ast.status_code
                 FROM appointment a
                 JOIN appointment_status ast ON ast.status_id = a.status_id
                 WHERE a.appointment_id = :id FOR UPDATE"
            );
            $aStmt->bindValue(':id', $appointmentId, PDO::PARAM_INT);
            $aStmt->execute();
            $appt = $aStmt->fetch(PDO::FETCH_ASSOC);

            if ($appt === false) {
                $this->pdo->rollBack();
                GlobalExceptionHandler::emitRfc7807Response(404, 'https://carolinamoraestetica.com/errors/not-found', 'No encontrada', 'La cita no existe.', '/api/v1/booking/appointments/' . $appointmentId);
                return;
            }

            if (!in_array($appt['status_code'], ['PENDING', 'CONFIRMED', 'CHECKED_IN', 'IN_PROGRESS'], true)) {
                $this->pdo->rollBack();
                GlobalExceptionHandler::emitRfc7807Response(422, 'https://carolinamoraestetica.com/errors/business-rule', 'Estado no modificable', 'No se pueden modificar servicios en estado ' . $appt['status_code'], '/api/v1/booking/appointments/' . $appointmentId);
                return;
            }

            // Si appointmentServiceId === 0 (cita legacy sin fila en appointment_service), crearla primero
            if ($apptServiceId === 0 && !empty($appt['service_id'])) {
                $insStmt = $this->pdo->prepare(
                    "INSERT IGNORE INTO appointment_service (appointment_id, service_id, service_order, base_price_at_booking, duration_minutes_at_booking, cleanup_margin_at_booking)
                     SELECT :aid, service_id, 1, base_price, duration_minutes, cleanup_margin_minutes FROM service WHERE service_id = :sid"
                );
                $insStmt->execute([':aid' => $appointmentId, ':sid' => (int) $appt['service_id']]);
                $apptServiceId = (int) $this->pdo->lastInsertId();
            }

            $rowStmt = $this->pdo->prepare(
                "SELECT * FROM appointment_service WHERE appointment_service_id = :asid AND appointment_id = :aid FOR UPDATE"
            );
            $rowStmt->execute([':asid' => $apptServiceId, ':aid' => $appointmentId]);
            $currentRow = $rowStmt->fetch(PDO::FETCH_ASSOC);

            if ($currentRow === false) {
                $this->pdo->rollBack();
                GlobalExceptionHandler::emitRfc7807Response(404, 'https://carolinamoraestetica.com/errors/not-found', 'Servicio no encontrado', 'El servicio de la cita no existe.', '/api/v1/booking/appointments/' . $appointmentId);
                return;
            }

            $action = strtolower(trim((string) ($body['action'] ?? 'update')));
            $newServiceId = isset($body['new_service_id']) ? (int) $body['new_service_id'] : 0;
            $agreedPrice = array_key_exists('agreed_price', $body) && $body['agreed_price'] !== null && $body['agreed_price'] !== ''
                ? max(0.0, (float) $body['agreed_price'])
                : null;
            $reason = isset($body['price_adjustment_reason']) ? trim((string) $body['price_adjustment_reason']) : null;
            $nowStr = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');

            if ($action === 'cancel') {
                $upd = $this->pdo->prepare(
                    "UPDATE appointment_service SET status = 'CANCELLED', price_adjustment_reason = :reason WHERE appointment_service_id = :asid"
                );
                $upd->execute([':reason' => $reason ?? 'Retirado en consulta', ':asid' => $apptServiceId]);
            } elseif ($newServiceId > 0 && $newServiceId !== (int) $currentRow['service_id']) {
                // Reemplazar servicio (ej. Cejas Sombreadas -> Cejas Mixtas)
                $sStmt = $this->pdo->prepare("SELECT service_id, name, base_price, duration_minutes, cleanup_margin_minutes FROM service WHERE service_id = :sid AND is_active = 1 LIMIT 1");
                $sStmt->execute([':sid' => $newServiceId]);
                $newSvc = $sStmt->fetch(PDO::FETCH_ASSOC);
                if ($newSvc === false) {
                    $this->pdo->rollBack();
                    GlobalExceptionHandler::emitRfc7807Response(404, 'https://carolinamoraestetica.com/errors/not-found', 'Servicio destino no encontrado', 'El nuevo servicio no existe o está inactivo.', '/api/v1/booking/appointments/' . $appointmentId);
                    return;
                }

                // Marcar anterior como REPLACED
                $markOld = $this->pdo->prepare(
                    "UPDATE appointment_service
                     SET status = 'REPLACED', replaced_by_service_id = :newSid, price_adjustment_reason = :reason
                     WHERE appointment_service_id = :asid"
                );
                $markOld->execute([
                    ':newSid' => $newServiceId,
                    ':reason' => $reason ?? 'Cambio de procedimiento en consulta',
                    ':asid' => $apptServiceId,
                ]);

                // Insertar nuevo servicio o reactivar si ya existía en la cita
                $finalAgreed = $agreedPrice ?? (float) $newSvc['base_price'];
                $existingNew = $this->pdo->prepare(
                    "SELECT appointment_service_id FROM appointment_service WHERE appointment_id = :aid AND service_id = :sid LIMIT 1"
                );
                $existingNew->execute([':aid' => $appointmentId, ':sid' => $newServiceId]);
                $existId = $existingNew->fetchColumn();

                if ($existId !== false) {
                    $react = $this->pdo->prepare(
                        "UPDATE appointment_service
                         SET status = 'ACTIVE', agreed_price = :ap, price_adjustment_reason = :reason, replaced_by_service_id = NULL
                         WHERE appointment_service_id = :id"
                    );
                    $react->execute([
                        ':ap' => $finalAgreed,
                        ':reason' => $reason ?? 'Cambio de procedimiento en consulta',
                        ':id' => (int) $existId,
                    ]);
                } else {
                    $insNew = $this->pdo->prepare(
                        "INSERT INTO appointment_service (
                            appointment_id, service_id, service_order, base_price_at_booking,
                            agreed_price, status, price_adjustment_reason,
                            duration_minutes_at_booking, cleanup_margin_at_booking
                         ) VALUES (:aid, :sid, :ord, :bp, :ap, 'ACTIVE', :reason, :dur, :clean)"
                    );
                    $insNew->execute([
                        ':aid' => $appointmentId,
                        ':sid' => $newServiceId,
                        ':ord' => (int) $currentRow['service_order'],
                        ':bp' => (float) $newSvc['base_price'],
                        ':ap' => $finalAgreed,
                        ':reason' => $reason ?? 'Cambio de procedimiento en consulta',
                        ':dur' => (int) $newSvc['duration_minutes'],
                        ':clean' => (int) $newSvc['cleanup_margin_minutes'],
                    ]);
                }
            } elseif ($agreedPrice !== null) {
                // Ajustar precio por valoración / dificultad
                $updPrice = $this->pdo->prepare(
                    "UPDATE appointment_service
                     SET agreed_price = :ap, price_adjustment_reason = :reason
                     WHERE appointment_service_id = :asid"
                );
                $updPrice->execute([
                    ':ap' => $agreedPrice,
                    ':reason' => $reason ?? 'Ajuste de tarifa en consulta',
                    ':asid' => $apptServiceId,
                ]);
            }

            // Recalcular totales y servicio principal de `appointment`
            $this->recalculateAppointmentTotals($appointmentId, $nowStr);
            $this->pdo->commit();

            $this->auditService->recordMutation(
                actorId: $actorId,
                action: 'UPDATE',
                entityType: 'appointment_service',
                entityId: $apptServiceId,
                oldValues: $currentRow,
                newValues: ['action' => $action, 'new_service_id' => $newServiceId, 'agreed_price' => $agreedPrice, 'reason' => $reason]
            );

            ResponseHelper::json(200, true, 'Servicio de la cita actualizado correctamente.', ['appointment_id' => $appointmentId]);
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('[AppointmentConsultationController] Error: ' . $e->getMessage());
            GlobalExceptionHandler::emitRfc7807Response(500, 'https://carolinamoraestetica.com/errors/internal-error', 'Error interno', 'No se pudo modificar el servicio de la cita.', '/api/v1/booking/appointments/' . $appointmentId);
        }
    }

    /**
     * DELETE /api/v1/booking/appointments/{id}/products/{appointmentProductId}
     */
    public function removeProduct(array $params = []): void
    {
        if (!$this->assertStaff($params)) {
            return;
        }

        $appointmentId = (int) ($params['id'] ?? 0);
        $apId = (int) ($params['appointmentProductId'] ?? 0);
        $actorId = (int) ($params['auth_user']['user_id'] ?? 0);

        $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("SELECT * FROM appointment_product WHERE appointment_product_id = :apid AND appointment_id = :aid FOR UPDATE");
            $stmt->execute([':apid' => $apId, ':aid' => $appointmentId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row === false) {
                $this->pdo->rollBack();
                GlobalExceptionHandler::emitRfc7807Response(404, 'https://carolinamoraestetica.com/errors/not-found', 'No encontrado', 'Producto en cita no encontrado.', '/api/v1/booking/appointments/' . $appointmentId);
                return;
            }

            // Restaurar stock en `product`
            $qty = (int) ceil((float) $row['quantity']);
            $pStmt = $this->pdo->prepare("UPDATE product SET current_stock = current_stock + :qty, updated_at = NOW() WHERE id = :pid");
            $pStmt->execute([':qty' => $qty, ':pid' => (int) $row['product_id']]);

            $mStmt = $this->pdo->prepare(
                "INSERT INTO inventory_movement (product_id, movement_type, quantity, reason) VALUES (:pid, 'AJUSTE', :qty, :reason)"
            );
            $mStmt->execute([':pid' => (int) $row['product_id'], ':qty' => $qty, ':reason' => "Devolución desde cita #{$appointmentId}"]);

            $del = $this->pdo->prepare("DELETE FROM appointment_product WHERE appointment_product_id = :apid");
            $del->execute([':apid' => $apId]);

            $this->pdo->commit();

            $this->auditService->recordMutation($actorId, 'DELETE', 'appointment_product', $apId, $row, []);

            ResponseHelper::json(200, true, 'Producto retirado de la cita y stock restaurado.');
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            GlobalExceptionHandler::emitRfc7807Response(500, 'https://carolinamoraestetica.com/errors/internal-error', 'Error interno', 'No se pudo retirar el producto.', '/api/v1/booking/appointments/' . $appointmentId);
        }
    }

    /**
     * DELETE /api/v1/booking/appointments/{id}/services-extra/{serviceExtraId}
     */
    public function removeExtraService(array $params = []): void
    {
        if (!$this->assertStaff($params)) {
            return;
        }

        $appointmentId = (int) ($params['id'] ?? 0);
        $extraId = (int) ($params['serviceExtraId'] ?? 0);
        $actorId = (int) ($params['auth_user']['user_id'] ?? 0);

        $stmt = $this->pdo->prepare("UPDATE appointment_service_extra SET status = 'CANCELLED', updated_at = NOW() WHERE appointment_service_extra_id = :eid AND appointment_id = :aid");
        $stmt->execute([':eid' => $extraId, ':aid' => $appointmentId]);

        $this->auditService->recordMutation($actorId, 'UPDATE', 'appointment_service_extra', $extraId, [], ['status' => 'CANCELLED']);
        ResponseHelper::json(200, true, 'Servicio adicional retirado.');
    }

    private function recalculateAppointmentTotals(int $appointmentId, string $nowStr): void
    {
        $sStmt = $this->pdo->prepare(
            "SELECT service_id, COALESCE(agreed_price, base_price_at_booking) AS effective_price
             FROM appointment_service
             WHERE appointment_id = :aid AND status = 'ACTIVE'
             ORDER BY service_order ASC, appointment_service_id ASC"
        );
        $sStmt->execute([':aid' => $appointmentId]);
        $activeServices = $sStmt->fetchAll(PDO::FETCH_ASSOC);

        $totalServices = 0.0;
        $firstServiceId = null;
        foreach ($activeServices as $s) {
            if ($firstServiceId === null) {
                $firstServiceId = (int) $s['service_id'];
            }
            $totalServices += (float) $s['effective_price'];
        }

        $updSql = "UPDATE appointment SET total_price = :tp, final_price = :fp, updated_at = :ua";
        $bind = [':tp' => $totalServices, ':fp' => $totalServices, ':ua' => $nowStr, ':aid' => $appointmentId];
        if ($firstServiceId !== null) {
            $updSql .= ", service_id = :sid";
            $bind[':sid'] = $firstServiceId;
        }
        $updSql .= " WHERE appointment_id = :aid";

        $this->pdo->prepare($updSql)->execute($bind);
    }

    private function assertStaff(array $params): bool
    {
        $authUser = $params['auth_user'] ?? null;
        if ($authUser === null || !isset($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(401, 'https://carolinamoraestetica.com/errors/unauthorized', 'No autorizado', 'Autenticación requerida.', '/api/v1/booking');
            return false;
        }
        $roles = (array) ($authUser['roles'] ?? []);
        if (array_intersect($roles, AuthMiddleware::IN_PROGRESS_MODIFY_ROLES) === []) {
            GlobalExceptionHandler::emitRfc7807Response(403, 'https://carolinamoraestetica.com/errors/forbidden', 'Acceso denegado', 'No tienes permisos para operar consultas.', '/api/v1/booking');
            return false;
        }
        return true;
    }
}
