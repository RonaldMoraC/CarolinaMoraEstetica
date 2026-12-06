<?php
declare(strict_types=1);

namespace App\Infrastructure\Billing\Http;

use App\Application\Billing\GenerateInvoiceDTO;
use App\Application\Billing\GenerateInvoiceFromAppointmentUseCase;
use App\Application\Billing\GenerateInvoiceResult;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * GenerateInvoiceController — Controlador HTTP para generar factura desde cita
 *
 * POST /api/v1/billing/invoices/from-appointment  → Generar factura
 *
 * Body: { "appointment_id": int, "payment_method": string, "gateway_ref": string?, "notes": string? }
 *
 * RBAC:
 * - SUPER_ADMIN, BRANCH_ADMIN: acceso a cualquier cita
 * - RECEPTIONIST: puede generar facturas (rol de caja)
 * - SPECIALIST: solo sus propias citas
 * - CLIENT: no acceso
 */
final class GenerateInvoiceController
{
    public function __construct(
        private GenerateInvoiceFromAppointmentUseCase $useCase
    ) {}

    /**
     * POST /api/v1/billing/invoices/from-appointment
     *
     * @param array<string, mixed> $params Contiene 'auth_user' del middleware
     */
    public function generate(array $params = []): void
    {
        $authUser = $params['auth_user'] ?? null;

        if ($authUser === null || !isset($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 401,
                type: 'https://carolinamoraestetica.com/errors/unauthorized',
                title: 'No autorizado',
                detail: 'No se pudo identificar al usuario autenticado.',
                instance: '/api/v1/billing/invoices/from-appointment'
            );
            return;
        }

        $actorId = (int) $authUser['user_id'];
        $actorRoles = (array) ($authUser['roles'] ?? []);

        // Leer body JSON
        $body = $params['body'] ?? null;
        if (!is_array($body)) {
            $raw = file_get_contents('php://input');
            $body = json_decode($raw ?: '', true) ?? [];
        }

        $appointmentId = (int) ($body['appointment_id'] ?? $params['appointment_id'] ?? 0);

        if ($appointmentId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-id',
                title: 'ID de cita inválido',
                detail: 'El campo appointment_id es requerido y debe ser un entero positivo.',
                instance: '/api/v1/billing/invoices/from-appointment'
            );
            return;
        }

        $paymentMethod = strtoupper(trim((string) ($body['payment_method'] ?? '')));
        $validPaymentMethods = ['CASH', 'CREDIT_CARD', 'DEBIT_CARD', 'PAYPAL', 'TRANSFER', 'OTHER'];

        if (!in_array($paymentMethod, $validPaymentMethods, true)) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-argument',
                title: 'Método de pago inválido',
                detail: 'El campo payment_method es requerido. Valores permitidos: ' . implode(', ', $validPaymentMethods),
                instance: '/api/v1/billing/invoices/from-appointment'
            );
            return;
        }

        $gatewayRef = null;
        if (isset($body['gateway_ref']) && is_string($body['gateway_ref'])) {
            $trimmed = trim($body['gateway_ref']);
            if ($trimmed !== '') {
                $gatewayRef = $trimmed;
            }
        }

        $notes = null;
        if (isset($body['notes']) && is_string($body['notes'])) {
            $trimmed = trim($body['notes']);
            if ($trimmed !== '') {
                $notes = $trimmed;
            }
        }

        try {
            $dto = new GenerateInvoiceDTO(
                appointmentId: $appointmentId,
                actorId: $actorId,
                actorRoles: $actorRoles,
                paymentMethod: $paymentMethod,
                gatewayRef: $gatewayRef,
                notes: $notes
            );

            $result = $this->useCase->execute($dto, $actorId, $actorRoles);

            $invoice = $result->getInvoice();
            $alreadyExists = $result->alreadyExists();
            $appointment = $result->getAppointment();

            ResponseHelper::json(
                statusCode: $alreadyExists ? 200 : 201,
                success: true,
                message: $alreadyExists
                    ? 'La factura ya existía para esta cita. Se retorna la factura existente.'
                    : 'Factura generada exitosamente.',
                data: [
                    'invoice_id' => $invoice->getInvoiceId(),
                    'appointment_id' => $appointmentId,
                    'invoice_number' => $invoice->getInvoiceNumber() ?? null,
                    'status' => $invoice->getStatus(),
                    'subtotal_cents' => $invoice->getSubtotal()->getCents(),
                    'tax_amount_cents' => $invoice->getTaxAmount()->getCents(),
                    'tax_rate' => $invoice->getTaxRate(),
                    'total_amount_cents' => $invoice->getTotalAmount()->getCents(),
                    'payment_method' => $invoice->getPaymentMethod(),
                    'gateway_ref' => $invoice->getGatewayRef(),
                    'notes' => $invoice->getNotes(),
                    'created_at' => $invoice->getCreatedAt()?->format('c'),
                    'updated_at' => $invoice->getUpdatedAt()?->format('c'),
                    'already_exists' => $alreadyExists,
                ]
            );

        } catch (DomainException $e) {
            $status = str_contains($e->getMessage(), 'permisos') || str_contains($e->getMessage(), 'permiso') ? 403 : 422;
            $type = $status === 403
                ? 'https://carolinamoraestetica.com/errors/forbidden'
                : 'https://carolinamoraestetica.com/errors/business-rule-conflict';
            $title = $status === 403 ? 'Acceso denegado' : 'Operación no permitida';

            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: $status,
                type: $type,
                title: $title,
                detail: $e->getMessage(),
                instance: '/api/v1/billing/invoices/from-appointment'
            );
        } catch (\Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/internal-server-error',
                title: 'Error interno',
                detail: 'Ocurrió un error inesperado al generar la factura.',
                instance: '/api/v1/billing/invoices/from-appointment'
            );
        }
    }
}