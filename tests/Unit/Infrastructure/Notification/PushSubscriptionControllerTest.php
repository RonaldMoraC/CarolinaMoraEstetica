<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Notification;

use App\Infrastructure\Notification\Http\PushSubscriptionController;
use PHPUnit\Framework\TestCase;

/**
 * PushSubscriptionControllerTest
 *
 * Valida los endpoints de registro y eliminación de suscripciones push PWA (F-07).
 *
 * Cumple:
 *  - Skill 1  — strict_types, Clean Architecture.
 *  - Skill 4  — Formato de error estandarizado RFC 7807 (application/problem+json).
 *  - Skill 10 — Principio Zero-Trust: auth_user obligatorio y validación perimetral.
 */
final class PushSubscriptionControllerTest extends TestCase
{
    private PushSubscriptionController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new PushSubscriptionController();
    }

    /**
     * @test
     * Rechaza suscripción con HTTP 401 si no hay usuario autenticado (Skill 10: Zero-Trust).
     */
    public function testSubscribeReturns401WhenAuthUserMissing(): void
    {
        ob_start();
        $this->controller->subscribe([
            'body' => ['endpoint' => 'https://fcm.googleapis.com/fcm/send/sample-token']
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('No autorizado', $output);
        $this->assertStringContainsString('401', $output);
    }

    /**
     * @test
     * Rechaza suscripción con HTTP 400 si el endpoint está ausente o no es una URL válida.
     */
    public function testSubscribeReturns400WhenEndpointMissingOrInvalid(): void
    {
        ob_start();
        $this->controller->subscribe([
            'auth_user' => ['user_id' => 5],
            'body' => ['endpoint' => 'not-a-valid-url']
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Endpoint push inválido', $output);
        $this->assertStringContainsString('400', $output);
    }

    /**
     * @test
     * Retorna HTTP 201 y datos de registro cuando el payload de suscripción es válido.
     */
    public function testSubscribeReturns201OnValidPayload(): void
    {
        ob_start();
        $this->controller->subscribe([
            'auth_user' => ['user_id' => 12],
            'body' => [
                'endpoint' => 'https://updates.push.services.mozilla.com/wpush/v2/gAAAAABsample',
                'keys' => [
                    'p256dh' => 'BDsampleKeyP256dhBase64UrlEncodedString',
                    'auth'   => 'sampleAuthSecret123'
                ]
            ]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Suscripción push PWA registrada exitosamente', $output);
        $this->assertStringContainsString('12', $output);
    }

    /**
     * @test
     * Rechaza desuscripción con HTTP 401 si no hay usuario autenticado.
     */
    public function testUnsubscribeReturns401WhenAuthUserMissing(): void
    {
        ob_start();
        $this->controller->unsubscribe([]);
        $output = ob_get_clean();

        $this->assertStringContainsString('No autorizado', $output);
        $this->assertStringContainsString('401', $output);
    }

    /**
     * @test
     * Retorna HTTP 200 en desuscripción exitosa para un usuario autenticado.
     */
    public function testUnsubscribeReturns200OnSuccess(): void
    {
        ob_start();
        $this->controller->unsubscribe([
            'auth_user' => ['user_id' => 15]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Suscripción push eliminada exitosamente', $output);
        $this->assertStringContainsString('15', $output);
    }
}
