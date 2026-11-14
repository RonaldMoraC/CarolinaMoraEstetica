<?php
declare(strict_types=1);

namespace App\Infrastructure\IAM\Http;

use App\Application\IAM\UpdateProfile\UpdateUserProfileUseCase;
use App\Application\IAM\UpdateProfile\UpdateProfileDTO;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;
use InvalidArgumentException;

/**
 * UpdateProfileController
 *
 * Maneja la actualización de datos personales y ficha clínica/estética del usuario autenticado.
 * Soporta actualización integral de first_name, last_name, phone, email, medical_notes_allergies y preferences.
 * (Cumple Skill 1, Skill 4, Skill 10).
 */
final class UpdateProfileController
{
    public function __construct(
        private UpdateUserProfileUseCase $useCase
    ) {}

    public function handle(array $params): void
    {
        // 1. Obtener identidad del usuario (Skill 10: Auth Context)
        $authUser = $params['auth_user'] ?? null;
        if (!$authUser || !isset($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(
                401,
                'https://carolinamoraestetica.com/errors/unauthorized',
                'Sesión no válida',
                'No se pudo identificar al usuario autenticado.',
                '/api/v1/auth/me'
            );
            return;
        }

        $userId = (int) $authUser['user_id'];

        // 2. Leer input JSON (Skill 10 / Soporte desacoplado para testing)
        $body = $params['body'] ?? null;
        if (!is_array($body)) {
            $rawInput = (string) file_get_contents('php://input');
            $body = json_decode($rawInput, true);
        }

        if (!is_array($body)) {
            GlobalExceptionHandler::emitRfc7807Response(
                400,
                'https://carolinamoraestetica.com/errors/invalid-json',
                'JSON Inválido',
                'El cuerpo de la petición debe ser un objeto JSON válido.',
                '/api/v1/auth/me'
            );
            return;
        }

        try {
            // 3. Sanitización y Validación Perimetral (Skill 10 / F-03 / F-08)
            $firstName = array_key_exists('first_name', $body) ? trim((string)$body['first_name']) : null;
            $lastName  = array_key_exists('last_name', $body) ? trim((string)$body['last_name']) : null;
            $phone     = array_key_exists('phone', $body) ? trim((string)$body['phone']) : null;
            $email     = array_key_exists('email', $body) ? trim((string)$body['email']) : null;
            $password  = isset($body['password']) && $body['password'] !== '' ? (string)$body['password'] : null;
            $currentPassword = isset($body['current_password']) && $body['current_password'] !== '' ? (string)$body['current_password'] : null;
            $passwordConfirm = isset($body['password_confirmation']) && $body['password_confirmation'] !== '' ? (string)$body['password_confirmation'] : null;

            // Validación de cambio de contraseña (F-08)
            if ($password !== null) {
                if ($currentPassword === null) {
                    throw new InvalidArgumentException('Debe ingresar su contraseña actual para autorizar el cambio.');
                }
                if (strlen($password) < 6) {
                    throw new InvalidArgumentException('La nueva contraseña debe tener al menos 6 caracteres.');
                }
                if ($passwordConfirm !== null && $password !== $passwordConfirm) {
                    throw new InvalidArgumentException('La nueva contraseña y su confirmación no coinciden.');
                }
            }

            // Ficha clínica y preferencias de estética (MEDIO-04 / F-03)
            $medicalNotesAllergies = array_key_exists('medical_notes_allergies', $body)
                ? (is_null($body['medical_notes_allergies']) ? '' : trim((string)$body['medical_notes_allergies']))
                : (array_key_exists('allergies', $body) ? trim((string)$body['allergies']) : null);

            $preferences = array_key_exists('preferences', $body)
                ? (is_null($body['preferences']) ? '' : trim((string)$body['preferences']))
                : (array_key_exists('consumption_preferences', $body) ? trim((string)$body['consumption_preferences']) : null);

            if ($email !== null && $email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('El formato del correo electrónico no es válido.');
            }

            if ($firstName === null && $lastName === null && $phone === null && $email === null && $password === null && $medicalNotesAllergies === null && $preferences === null) {
                throw new InvalidArgumentException('Debe proporcionar al menos un campo para actualizar.');
            }

            // 4. Ejecución del Caso de Uso (Skill 1)
            $dto = new UpdateProfileDTO(
                firstName: $firstName,
                lastName: $lastName,
                phone: $phone,
                email: $email,
                password: $password,
                medicalNotesAllergies: $medicalNotesAllergies,
                preferences: $preferences,
                currentPassword: $currentPassword
            );

            $this->useCase->execute($userId, $dto);

            ResponseHelper::json(200, true, 'Perfil y preferencias actualizadas correctamente.');

        } catch (DomainException | NotFoundException | InvalidArgumentException $e) {
            // Skill 4: Manejo Estandarizado RFC 7807
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: $e instanceof NotFoundException ? 404 : ($e instanceof DomainException ? 422 : 400),
                type: 'https://carolinamoraestetica.com/errors/' . strtolower((new \ReflectionClass($e))->getShortName()),
                title: 'Error al actualizar perfil',
                detail: $e->getMessage(),
                instance: '/api/v1/auth/me'
            );
        }
    }
}
