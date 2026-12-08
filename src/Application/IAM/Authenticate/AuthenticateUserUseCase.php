<?php
declare(strict_types=1);

namespace App\Application\IAM\Authenticate;

use App\Domain\IAM\Repositories\UserRepositoryInterface;
use App\Domain\IAM\ValueObjects\Email;
use DomainException;

/**
 * Caso de Uso: Autenticar Usuario
 * Orquesta la validación de credenciales y la emisión del token.
 * Soporta autenticación por email O por teléfono (email es opcional en registro).
 */
final class AuthenticateUserUseCase
{
    public function __construct(
        private readonly UserRepositoryInterface $repository,
        // Desacoplamiento (Skill 1): Depender de la interfaz, no de la implementación
        private readonly TokenManagerInterface $tokenManager
    ) {}

    /**
     * Ejecuta el proceso de autenticación.
     *
     * @param AuthenticateDTO $dto
     * @return string Token JWT generado
     * @throws DomainException Si las credenciales son incorrectas o el usuario está inactivo.
     */
    public function execute(AuthenticateDTO $dto): string
    {
        // 1. Buscar usuario por email O por teléfono
        $user = null;

        if ($dto->isEmail()) {
            // Validar formato de email mediante Value Object
            $emailVO = new Email($dto->email);
            $user = $this->repository->findByEmail($emailVO);
        } elseif ($dto->isPhone()) {
            $user = $this->repository->findByPhone($dto->phone);
        } else {
            throw new DomainException("Se requiere email o teléfono para autenticación.", 400);
        }

        // 2. Verificación de existencia y estado activo
        if (!$user || !$user->isActive()) {
            // Skill 4: Error semántico para el GlobalExceptionHandler
            throw new DomainException("El usuario no existe o se encuentra inhabilitado.", 401);
        }

        // 3. Verificar hash de contraseña (encapsulado en el Value Object de Dominio)
        if (!$user->getPasswordHash()->verify($dto->password)) {
            throw new DomainException("La contraseña ingresada es incorrecta.", 401);
        }

        // 4. Generar Claims para el JWT (Skill 6 del documento 06_Seguridad_JWT_RBAC)
        $roleCode = strtoupper(trim((string) $user->getRole()->getName()));
        $claims = [
            'user_id' => $user->getUserId(),
            'email'   => $user->getEmail()?->getValue(), // Puede ser null si el usuario no tiene email
            'phone'   => $user->getAuthPhone(),
            'status'  => $user->getAccountStatus(),
            'role'    => $roleCode,
            'roles'   => [$roleCode],
        ];

        // El TTL se gestiona internamente en el Infrastructure/JwtTokenManager
        return $this->tokenManager->generate($claims);
    }
}