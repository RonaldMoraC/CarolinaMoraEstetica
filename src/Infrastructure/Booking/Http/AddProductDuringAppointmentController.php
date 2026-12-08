<?php
declare(strict_types=1);

namespace App\Infrastructure\Booking\Http;

use App\Application\Booking\Operation\AddServiceProductDTO;
use App\Application\Booking\Operation\AddServiceProductDuringAppointmentUseCase;
use App\Application\Booking\Operation\AddServiceProductResult;
use App\Domain\Booking\Entities\AppointmentProduct;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Domain\Shared\Exceptions\DomainException;
use InvalidArgumentException;

/**
 * AddProductDuringAppointmentController — Controlador HTTP para agregar producto durante cita
 *
 * POST /api/v1/booking/appointments/{id}/products  → Agregar producto suministrado
 *
 * RBAC:
 * - SUPER_ADMIN, BRANCH_ADMIN: acceso a cualquier cita
 * - SPECIALIST: solo sus propias citas en IN_PROGRESS
 * - RECEPTIONIST: solo lectura
 *
 * Body: { "product_id": int, "quantity": float, "agreed_price_cents": int?, "notes": string? }
 */
final class AddProductDuringAppointmentController
{
    public function __construct(
        private AddServiceProductDuringAppointmentUseCase $useCase
    ) {}

    /**
     * POST /api/v1/booking/appointments/{id}/products
     *
     * @param array<string, mixed> $params Contiene 'id' (appointment_id) de la ruta y 'auth_user' del middleware
     */
    public function add(array $params = []): void
    {
        $authUser = $params['auth_user'] ?? null;

        if ($authUser === null || !isset($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 401,
                type: 'https://carolinamoraestetica.com/errors/unauthorized',
                title: 'No autorizado',
                detail: 'No se pudo identificar al usuario autenticado.',
                instance: '/api/v1/booking/appointments'
            );
            return;
        }

        $actorId = (int) $authUser['user_id'];
        $actorRoles = (array) ($authUser['roles'] ?? []);
        $professionalProfileId = isset($authUser['professional_profile_id'])
            ? (int) $authUser['professional_profile_id']
            : null;

        $appointmentId = (int) ($params['id'] ?? 0);

        if ($appointmentId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-id',
                title: 'ID de cita inválido',
                detail: 'El ID de la cita debe ser un entero positivo.',
                instance: '/api/v1/booking/appointments'
            );
            return;
        }

        // Leer body JSON
        $body = $params['body'] ?? null;
        if (!is_array($body)) {
            $raw = file_get_contents('php://input');
            $body = json_decode($raw ?: '', true) ?? [];
        }

        $productId = (int) ($body['product_id'] ?? 0);

        if ($productId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-id',
                title: 'ID de producto inválido',
                detail: 'El campo product_id es requerido y debe ser un entero positivo.',
                instance: '/api/v1/booking/appointments/' . $appointmentId . '/products'
            );
            return;
        }

        // Cantidad (float, default 1.0)
        $quantity = 1.0;
        if (isset($body['quantity'])) {
            $q = (float) $body['quantity'];
            if ($q > 0) {
                $quantity = $q;
            }
        }

        // Precio acordado opcional (pesos o centavos)
        $agreedPrice = null;
        if (isset($body['agreed_price']) && $body['agreed_price'] !== '') {
            $agreedPrice = \App\Domain\Shared\ValueObjects\Money::fromDecimal((float) $body['agreed_price']);
        } elseif (isset($body['agreed_price_cents'])) {
            $agreedPrice = \App\Domain\Shared\ValueObjects\Money::fromCents((int) $body['agreed_price_cents']);
        }

        // Sanitizar notes
        $notes = null;
        if (isset($body['notes']) && is_string($body['notes'])) {
            $trimmed = trim($body['notes']);
            if ($trimmed !== '') {
                $notes = $trimmed;
            }
        }

        try {
            $dto = new AddServiceProductDTO(
                appointmentId: $appointmentId,
                itemType: 'PRODUCT',
                referenceId: $productId,
                quantity: $quantity,
                agreedPrice: $agreedPrice,
                notes: $notes,
                actorId: $actorId,
                actorRoles: $actorRoles
            );

            $result = $this->useCase->execute($dto, $actorId, $actorRoles, $professionalProfileId);

            $entity = $result->getEntity();
            $itemType = $result->getItemType();

            if ($entity instanceof AppointmentProduct) {
                ResponseHelper::json(
                    statusCode: 201,
                    success: true,
                    message: 'Producto agregado a la cita.',
                    data: [
                        'appointment_product_id' => $entity->getAppointmentProductId(),
                        'appointment_id' => $entity->getAppointmentId(),
                        'product_id' => $entity->getProductId(),
                        'quantity' => $entity->getQuantity(),
                        'unit_price_cents' => $entity->getUnitPrice()->getCents(),
                        'discount_amount_cents' => $entity->getDiscountAmount()->getCents(),
                        'tax_rate' => $entity->getTaxRate(),
                        'tax_amount_cents' => $entity->getTaxAmount()->getCents(),
                        'line_total_cents' => $entity->getLineTotal()->getCents(),
                        'supplied_by_professional_id' => $entity->getSuppliedByProfessionalId(),
                        'notes' => $entity->getNotes(),
                        'created_at' => $entity->getCreatedAt()?->format('c'),
                    ]
                );
            } else {
                GlobalExceptionHandler::emitRfc7807Response(
                    httpStatus: 500,
                    type: 'https://carolinamoraestetica.com/errors/internal-server-error',
                    title: 'Error interno',
                    detail: 'Tipo de entidad inesperado en el resultado.',
                    instance: '/api/v1/booking/appointments/' . $appointmentId . '/products'
                );
            }

        } catch (InvalidArgumentException $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-argument',
                title: 'Parámetro inválido',
                detail: $e->getMessage(),
                instance: '/api/v1/booking/appointments/' . $appointmentId . '/products'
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
                instance: '/api/v1/booking/appointments/' . $appointmentId . '/products'
            );
        } catch (\Throwable $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/internal-server-error',
                title: 'Error interno',
                detail: 'Ocurrió un error inesperado al agregar el producto.',
                instance: '/api/v1/booking/appointments/' . $appointmentId . '/products'
            );
        }
    }
}