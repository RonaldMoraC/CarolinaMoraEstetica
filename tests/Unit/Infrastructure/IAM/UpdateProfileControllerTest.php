<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\IAM;

use App\Application\IAM\UpdateProfile\UpdateProfileDTO;
use App\Application\IAM\UpdateProfile\UpdateUserProfileUseCase;
use App\Infrastructure\IAM\Http\UpdateProfileController;
use PHPUnit\Framework\TestCase;

/**
 * UpdateProfileControllerTest
 *
 * Valida la capa HTTP del controlador de actualización de perfil y cambio de contraseña (F-08).
 *
 * Cumple:
 *  - Skill 1  — strict_types, Clean Architecture.
 *  - Skill 4  — Formato de error estandarizado RFC 7807 (application/problem+json).
 *  - Skill 10 — Principio Zero-Trust: auth_user obligatorio y sanitización perimetral.
 */
final class UpdateProfileControllerTest extends TestCase
{
    /**
     * @test
     * Rechaza con HTTP 401 si no hay usuario autenticado (Skill 10: Zero-Trust).
     */
    public function testReturns401WhenAuthUserMissing(): void
    {
        $useCase = $this->createMock(UpdateUserProfileUseCase::class);
        $useCase->expects($this->never())->method('execute');

        $controller = new UpdateProfileController($useCase);

        ob_start();
        $controller->handle([]);
        $output = ob_get_clean();

        $this->assertStringContainsString('unauthorized', $output);
        $this->assertStringContainsString('401', $output);
    }

    /**
     * @test
     * Rechaza con HTTP 400 si no se proporciona ningún campo para actualizar.
     */
    public function testReturns400WhenNoFieldsProvided(): void
    {
        $useCase = $this->createMock(UpdateUserProfileUseCase::class);
        $useCase->expects($this->never())->method('execute');

        $controller = new UpdateProfileController($useCase);

        ob_start();
        $controller->handle([
            'auth_user' => ['user_id' => 7],
            'body'      => []
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('Debe proporcionar al menos un campo', $output);
        $this->assertStringContainsString('400', $output);
    }

    /**
     * @test
     * Rechaza con HTTP 400 si se envía nueva contraseña pero no la contraseña actual (F-08).
     */
    public function testReturns400WhenPasswordProvidedWithoutCurrentPassword(): void
    {
        $useCase = $this->createMock(UpdateUserProfileUseCase::class);
        $useCase->expects($this->never())->method('execute');

        $controller = new UpdateProfileController($useCase);

        ob_start();
        $controller->handle([
            'auth_user' => ['user_id' => 7],
            'body'      => [
                'password'              => 'NuevaPasswordSegura',
                'password_confirmation' => 'NuevaPasswordSegura'
            ]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('contraseña actual para autorizar el cambio', $output);
        $this->assertStringContainsString('400', $output);
    }

    /**
     * @test
     * Rechaza con HTTP 400 si la nueva contraseña tiene menos de 6 caracteres.
     */
    public function testReturns400WhenPasswordIsTooShort(): void
    {
        $useCase = $this->createMock(UpdateUserProfileUseCase::class);
        $useCase->expects($this->never())->method('execute');

        $controller = new UpdateProfileController($useCase);

        ob_start();
        $controller->handle([
            'auth_user' => ['user_id' => 7],
            'body'      => [
                'current_password'      => 'ClaveActual123',
                'password'              => '123',
                'password_confirmation' => '123'
            ]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('al menos 6 caracteres', $output);
        $this->assertStringContainsString('400', $output);
    }

    /**
     * @test
     * Rechaza con HTTP 400 si la nueva contraseña y su confirmación no coinciden.
     */
    public function testReturns400WhenPasswordConfirmationDoesNotMatch(): void
    {
        $useCase = $this->createMock(UpdateUserProfileUseCase::class);
        $useCase->expects($this->never())->method('execute');

        $controller = new UpdateProfileController($useCase);

        ob_start();
        $controller->handle([
            'auth_user' => ['user_id' => 7],
            'body'      => [
                'current_password'      => 'ClaveActual123',
                'password'              => 'NuevaPasswordSegura',
                'password_confirmation' => 'OtraClaveDistinta'
            ]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('no coinciden', $output);
        $this->assertStringContainsString('400', $output);
    }

    /**
     * @test
     * Retorna HTTP 200 en cambio de contraseña exitoso cuando los parámetros son válidos.
     */
    public function testReturns200OnSuccessfulPasswordChange(): void
    {
        $useCase = $this->createMock(UpdateUserProfileUseCase::class);
        $useCase->expects($this->once())
            ->method('execute')
            ->with(
                $this->equalTo(7),
                $this->callback(function (UpdateProfileDTO $dto) {
                    return $dto->password === 'MiNuevaClaveSegura2026'
                        && $dto->currentPassword === 'MiClaveActual123';
                })
            );

        $controller = new UpdateProfileController($useCase);

        ob_start();
        $controller->handle([
            'auth_user' => ['user_id' => 7],
            'body'      => [
                'current_password'      => 'MiClaveActual123',
                'password'              => 'MiNuevaClaveSegura2026',
                'password_confirmation' => 'MiNuevaClaveSegura2026'
            ]
        ]);
        $output = ob_get_clean();

        $this->assertStringContainsString('actualizadas correctamente', $output);
    }
}
