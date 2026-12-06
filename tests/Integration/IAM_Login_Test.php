<?php
declare(strict_types=1);

namespace Tests\Integration;

use App\Application\IAM\Authenticate\AuthenticateDTO;
use App\Application\IAM\Authenticate\AuthenticateUserUseCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Test de integración del flujo completo de autenticación (DB -> UseCase -> JWT).
 * Si la base de datos no es accesible en el entorno actual, la prueba se omite de forma segura.
 */
#[Group('integration')]
final class IAM_Login_Test extends TestCase
{
    private ?AuthenticateUserUseCase $useCase = null;

    protected function setUp(): void
    {
        parent::setUp();

        try {
            $router = require __DIR__ . '/../../bootstrap.php';
            $reflection = new \ReflectionClass($router);
            $containerProp = $reflection->getProperty('container');
            $container = $containerProp->getValue($router);
            $this->useCase = $container(AuthenticateUserUseCase::class);
        } catch (\Throwable $e) {
            restore_error_handler();
            restore_exception_handler();
            $this->markTestSkipped('Base de datos no disponible para test de integración: ' . $e->getMessage());
        }
    }

    protected function tearDown(): void
    {
        if ($this->useCase !== null) {
            restore_error_handler();
            restore_exception_handler();
        }
        parent::tearDown();
    }

    public function test_rejects_nonexistent_user(): void
    {
        $this->expectException(\DomainException::class);

        $dto = new AuthenticateDTO('desconocido@estetica.com', null, 'password');
        $this->useCase?->execute($dto);
    }

    public function test_rejects_invalid_password_when_admin_exists(): void
    {
        try {
            $dto = new AuthenticateDTO('admin@estetica.com', null, 'clave_erronea');
            $this->useCase?->execute($dto);
            $this->fail('Se esperaba DomainException por credenciales inválidas.');
        } catch (\DomainException $e) {
            $this->assertNotEmpty($e->getMessage());
        }
    }
}
