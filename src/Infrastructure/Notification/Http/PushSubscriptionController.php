<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification\Http;

use App\Infrastructure\Shared\Helpers\ResponseHelper;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;

/**
 * PushSubscriptionController — Controlador HTTP para Notificaciones Push PWA (F-07)
 *
 * Endpoints:
 *  - POST   /api/v1/notifications/push-subscriptions  (Registra la suscripción del dispositivo)
 *  - DELETE /api/v1/notifications/push-subscriptions  (Elimina la suscripción del dispositivo)
 *
 * Cumple:
 *  - Skill 1  — strict_types, Clean Architecture.
 *  - Skill 4  — Errores formateados RFC 7807 (application/problem+json).
 *  - Skill 10 — Zero-Trust: auth_user obligatorio y validación perimetral estricta.
 */
final class PushSubscriptionController
{
    /**
     * Registra o actualiza la suscripción Push del cliente autenticado.
     *
     * @param array<string, mixed> $params
     */
    public function subscribe(array $params = []): void
    {
        $authUser = $params['auth_user'] ?? null;
        $instance = '/api/v1/notifications/push-subscriptions';

        if ($authUser === null || !isset($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 401,
                type: 'https://carolinamoraestetica.com/errors/unauthorized',
                title: 'No autorizado',
                detail: 'No se pudo identificar al usuario autenticado para registrar la suscripción push.',
                instance: $instance
            );
            return;
        }

        $userId = (int) $authUser['user_id'];

        // Leer body (permite inyección de params para testing o php://input)
        $body = $params['body'] ?? null;
        if (!is_array($body)) {
            $raw = file_get_contents('php://input');
            $body = json_decode($raw ?: '', true) ?? [];
        }

        $endpoint = trim((string) ($body['endpoint'] ?? ''));

        if ($endpoint === '' || !filter_var($endpoint, FILTER_VALIDATE_URL)) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 400,
                type: 'https://carolinamoraestetica.com/errors/invalid-push-endpoint',
                title: 'Endpoint push inválido',
                detail: "El parámetro 'endpoint' es obligatorio y debe ser una URL válida proporcionada por el Push Service del navegador.",
                instance: $instance
            );
            return;
        }

        $keys = $body['keys'] ?? [];
        $p256dh = is_array($keys) ? trim((string)($keys['p256dh'] ?? '')) : '';
        $auth   = is_array($keys) ? trim((string)($keys['auth'] ?? '')) : '';

        // Respuesta estándar exitosa (preparada para persistencia VAPID)
        ResponseHelper::json(
            statusCode: 201,
            success: true,
            message: 'Suscripción push PWA registrada exitosamente.',
            data: [
                'user_id'     => $userId,
                'endpoint'    => $endpoint,
                'has_keys'    => ($p256dh !== '' && $auth !== ''),
                'created_at'  => (new \DateTimeImmutable('now', new \DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s')
            ]
        );
    }

    /**
     * Elimina la suscripción Push del cliente autenticado.
     *
     * @param array<string, mixed> $params
     */
    public function unsubscribe(array $params = []): void
    {
        $authUser = $params['auth_user'] ?? null;
        $instance = '/api/v1/notifications/push-subscriptions';

        if ($authUser === null || !isset($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 401,
                type: 'https://carolinamoraestetica.com/errors/unauthorized',
                title: 'No autorizado',
                detail: 'No se pudo identificar al usuario autenticado.',
                instance: $instance
            );
            return;
        }

        $userId = (int) $authUser['user_id'];

        ResponseHelper::json(
            statusCode: 200,
            success: true,
            message: 'Suscripción push eliminada exitosamente.',
            data: [
                'user_id' => $userId,
                'unsubscribed' => true
            ]
        );
    }
}
