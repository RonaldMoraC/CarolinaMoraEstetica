<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\IAM;

use App\Infrastructure\Shared\Security\JwtTokenManager;
use PHPUnit\Framework\TestCase;

/**
 * JwtTokenManagerTest
 *
 * Valida la generación, firma criptográfica y validación con soporte para refresh de tokens.
 *
 * Cumple:
 *  - Skill 1: strict_types=1, Clean Architecture.
 *  - Skill 10: Validación de integridad criptográfica y expiración.
 */
final class JwtTokenManagerTest extends TestCase
{
    private string $secret = 'super_secret_test_key_for_unit_tests_32ch';
    private JwtTokenManager $tokenManager;

    protected function setUp(): void
    {
        $this->tokenManager = new JwtTokenManager($this->secret, 3600);
    }

    public function testGeneratesAndValidatesTokenSuccessfully(): void
    {
        $claims = [
            'user_id' => 42,
            'email'   => 'cliente@carolinamora.com',
            'role'    => 'CLIENT'
        ];

        $token = $this->tokenManager->generate($claims);
        $this->assertNotEmpty($token);

        $decoded = $this->tokenManager->validate($token);
        $this->assertSame(42, $decoded['user_id']);
        $this->assertSame('cliente@carolinamora.com', $decoded['email']);
        $this->assertSame('CLIENT', $decoded['role']);
        $this->assertGreaterThan(time(), $decoded['exp']);
    }

    public function testValidateThrowsExceptionWhenTokenExpired(): void
    {
        $shortTtlManager = new JwtTokenManager($this->secret, -10); // ya expirado
        $token = $shortTtlManager->generate(['user_id' => 10]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('El token ha expirado.');

        $shortTtlManager->validate($token, allowExpired: false);
    }

    public function testValidateAllowsRecentlyExpiredTokenWhenFlagIsTrue(): void
    {
        $shortTtlManager = new JwtTokenManager($this->secret, -60); // expiró hace 1 minuto
        $token = $shortTtlManager->generate(['user_id' => 99, 'role' => 'CLIENT']);

        $decoded = $shortTtlManager->validate($token, allowExpired: true);

        $this->assertSame(99, $decoded['user_id']);
        $this->assertSame('CLIENT', $decoded['role']);
    }

    public function testValidateRejectsTokenExpiredMoreThanThirtyDays(): void
    {
        $oldTtlManager = new JwtTokenManager($this->secret, -(31 * 86400)); // expiró hace 31 días
        $token = $oldTtlManager->generate(['user_id' => 99]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('El token ha superado la ventana máxima de renovación.');

        $oldTtlManager->validate($token, allowExpired: true);
    }

    public function testValidateRejectsTamperedSignatureEvenIfAllowExpiredIsTrue(): void
    {
        $token = $this->tokenManager->generate(['user_id' => 1]);
        $tamperedToken = $token . 'corrupted';

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Firma de token inválida.');

        $this->tokenManager->validate($tamperedToken, allowExpired: true);
    }

    public function testValidateRejectsMalformedToken(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Formato de token inválido.');

        $this->tokenManager->validate('not.a.valid.jwt.token');
    }
}
