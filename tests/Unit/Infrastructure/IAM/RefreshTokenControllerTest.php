<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\IAM;

use App\Infrastructure\IAM\Http\RefreshTokenController;
use App\Infrastructure\Shared\Security\JwtTokenManager;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use PHPUnit\Framework\TestCase;
use PDO;
use PDOStatement;

/**
 * RefreshTokenControllerTest
 *
 * Valida el endpoint POST /api/v1/auth/refresh (CRÍTICO-01).
 *
 * Cumple:
 *  - Skill 1: strict_types=1, Clean Architecture.
 *  - Skill 4: Respuestas RFC 7807 y normalizadas.
 *  - Skill 10: Validación y sanitización perimetral de tokens.
 */
final class RefreshTokenControllerTest extends TestCase
{
    private JwtTokenManager $jwtManager;

    protected function setUp(): void
    {
        ResponseHelper::$stopExecution = false;
        unset($_SERVER['HTTP_AUTHORIZATION'], $_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
        $_COOKIE = [];
        $this->jwtManager = new JwtTokenManager('test_secret_key_refresh_12345678', 3600);
    }

    public function testReturns401WhenNoTokenProvided(): void
    {
        $pdoMock = $this->createMock(PDO::class);

        $controller = new RefreshTokenController($this->jwtManager, $pdoMock);

        ob_start();
        $controller->handle([]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Token no provisto', (string) $output);
        $this->assertStringContainsString('401', (string) $output);
    }

    public function testRefreshesTokenSuccessfullyWhenValid(): void
    {
        // Generar un token (incluso si estuviese expirado hace 1 hora, allowExpired: true lo admite)
        $shortJwt = new JwtTokenManager('test_secret_key_refresh_12345678', -3600);
        $expiredToken = $shortJwt->generate(['user_id' => 15, 'email' => 'ana@example.com', 'role' => 'CLIENT']);

        $stmtMock = $this->createMock(PDOStatement::class);
        $stmtMock->expects($this->once())->method('bindValue')->with(':uid', 15, PDO::PARAM_INT);
        $stmtMock->expects($this->once())->method('execute');
        $stmtMock->expects($this->once())->method('fetch')->willReturn([
            'user_id' => 15,
            'account_status' => 'ACTIVE'
        ]);

        $pdoMock = $this->createMock(PDO::class);
        $pdoMock->expects($this->once())->method('prepare')->willReturn($stmtMock);

        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $expiredToken;

        $controller = new RefreshTokenController($this->jwtManager, $pdoMock);

        ob_start();
        $controller->handle([]);
        $output = ob_get_clean();

        $data = json_decode((string) $output, true);

        $this->assertTrue($data['success']);
        $this->assertNotEmpty($data['data']['access_token']);
        $this->assertSame('CLIENT', $data['data']['role_code']);

        // Verificar que el token devuelto es válido y no expirado
        $newClaims = $this->jwtManager->validate($data['data']['access_token']);
        $this->assertSame(15, $newClaims['user_id']);
        $this->assertSame('CLIENT', $newClaims['role']);
    }

    public function testRejectsRefreshWhenUserIsDeactivated(): void
    {
        $token = $this->jwtManager->generate(['user_id' => 20, 'email' => 'banned@example.com', 'role' => 'CLIENT']);

        $stmtMock = $this->createMock(PDOStatement::class);
        $stmtMock->expects($this->once())->method('execute');
        $stmtMock->expects($this->once())->method('fetch')->willReturn([
            'user_id' => 20,
            'account_status' => 'SUSPENDED' // Desactivado
        ]);

        $pdoMock = $this->createMock(PDO::class);
        $pdoMock->expects($this->once())->method('prepare')->willReturn($stmtMock);

        $_COOKIE['auth_token'] = $token;

        $controller = new RefreshTokenController($this->jwtManager, $pdoMock);

        ob_start();
        $controller->handle([]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Token inválido o expirado', (string) $output);
        $this->assertStringContainsString('401', (string) $output);
    }
}
