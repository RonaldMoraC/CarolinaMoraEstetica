<?php
declare(strict_types=1);

namespace App\Infrastructure\Billing\Http;

use App\Application\Billing\GetInvoiceByAppointmentDTO;
use App\Application\Billing\GetInvoiceByAppointmentUseCase;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Domain\Shared\Exceptions\DomainException;

/**
 * GetInvoiceByAppointmentController — Controlador HTTP para obtener factura por cita
 *
 * GET /api/v1/billing/invoices/by-appointment/{appointmentId}  → Obtener factura
 *
 * RBAC:
 * - SUPER_ADMIN, BRANCH_ADMIN: acceso a cualquier factura
 * - RECEPTIONIST: puede ver facturas (rol de caja)
 * - SPECIALIST: solo sus propias facturas
 * - CLIENT: solo sus propias facturas
 */
final class GetInvoiceByAppointmentController
{
    public function __construct(
        private GetInvoiceByAppointmentUseCase $useCase
    ) {}

    /**
     * GET /api/v1/billing/invoices/by-appointment/{appointmentId}
     *
     * @param array<string, mixed> $params Contiene 'appointmentId' de la ruta y 'auth_user' del middleware
     */
    public function getByAppointmentId(array $params = []): void
    {
        $authUser = $params['auth_user'] ?? null;

        if ($authUser === null || !isset($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 401,
                type: 'https://carolinamoraestetica.com/errors/unauthorized',
                title: 'No autorizado',
                detail: 'No se pudo identificar al usuario autenticado.',
                instance: '/api/v1/billing/invoices/by-appointment'
            );
            return;
        }

        $actorId = (int) $authUser['user_id'];
        $actorRoles = (array) ($authUser['roles'] ?? []);

        $appointmentId = (int) ($params['appointmentId'] ?? $params['id'] ?? 0);

        if ($appointmentId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-id',
                title: 'ID de cita inválido',
                detail: 'El ID de la cita debe ser un entero positivo.',
                instance: '/api/v1/billing/invoices/by-appointment'
            );
            return;
        }

        try {
            $dto = new GetInvoiceByAppointmentDTO($appointmentId);
            $invoice = $this->useCase->execute($dto, $actorId, $actorRoles);

            if ($invoice === null) {
                GlobalExceptionHandler::emitRfc7807Response(
                    httpStatus: 404,
                    type: 'https://carolinamoraestetica.com/errors/not-found',
                    title: 'No encontrado',
                    detail: 'No existe factura para esta cita.',
                    instance: '/api/v1/billing/invoices/by-appointment/' . $appointmentId
                );
                return;
            }

            // Obtener ítems de la factura si el método existe
            $items = [];
            if (method_exists($invoice, 'getItems')) {
                $invoiceItems = $invoice->getItems();
                foreach ($invoiceItems as $item) {
                    $items[] = [
                        'invoice_item_id' => $item->getInvoiceItemId() ?? 0,
                        'item_type' => $item->getItemType() ?? 'SERVICE',
                        'reference_id' => $item->getReferenceId() ?? 0,
                        'reference_code' => $item->getReferenceCode() ?? '',
                        'description' => $item->getDescription() ?? '',
                        'quantity' => $item->getQuantity() ?? 1.0,
                        'unit_price_cents' => $item->getUnitPrice()?->getCents() ?? 0,
                        'discount_amount_cents' => $item->getDiscountAmount()?->getCents() ?? 0,
                        'tax_rate' => $item->getTaxRate() ?? 0.0,
                        'tax_amount_cents' => $item->getTaxAmount()?->getCents() ?? 0,
                        'line_total_cents' => $item->getLineTotal()?->getCents() ?? 0,
                        'professional_profile_id' => $item->getProfessionalProfileId() ?? 0,
                        'sort_order' => $item->getSortOrder() ?? 0,
                    ];
                }
            }

            ResponseHelper::json(
                statusCode: 200,
                success: true,
                message: 'Factura obtenida exitosamente.',
                data: [
                    'invoice_id' => $invoice->getInvoiceId(),
                    'appointment_id' => $appointmentId,
                    'invoice_number' => $invoice->getInvoiceNumber(),
                    'status' => $invoice->getBillingStatus(),
                    'billing_status' => $invoice->getBillingStatus(),
                    'subtotal_amount' => (float) $invoice->getSubtotalAmount()->toDecimal(),
                    'discount_amount' => (float) $invoice->getDiscountAmount()->toDecimal(),
                    'tax_amount' => (float) $invoice->getTaxAmount()->toDecimal(),
                    'tax_rate' => $invoice->getTaxRate(),
                    'tax_mode' => $invoice->getTaxMode(),
                    'grand_total' => (float) $invoice->getGrandTotal()->toDecimal(),
                    'subtotal_cents' => $invoice->getSubtotalAmount()->getCents(),
                    'tax_amount_cents' => $invoice->getTaxAmount()->getCents(),
                    'total_amount_cents' => $invoice->getGrandTotal()->getCents(),
                    'payment_method' => $invoice->getPaymentMethod(),
                    'gateway_ref' => $invoice->getGatewayRef(),
                    'notes' => $invoice->getNotes(),
                    'items' => $items,
                    'issued_at' => $invoice->getIssuedAt()->format('Y-m-d H:i:s'),
                    'updated_at' => $invoice->getUpdatedAt()->format('Y-m-d H:i:s'),
                ]
            );

        } catch (DomainException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 404,
                type: 'https://carolinamoraestetica.com/errors/not-found',
                title: 'No encontrado',
                detail: $e->getMessage(),
                instance: '/api/v1/billing/invoices/by-appointment/' . $appointmentId
            );
        } catch (\Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/internal-server-error',
                title: 'Error interno',
                detail: 'Ocurrió un error inesperado al obtener la factura.',
                instance: '/api/v1/billing/invoices/by-appointment/' . $appointmentId
            );
        }
    }
}