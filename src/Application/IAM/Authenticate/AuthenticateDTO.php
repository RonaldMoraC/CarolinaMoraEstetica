<?php
declare(strict_types=1);

namespace App\Application\IAM\Authenticate;

/**
 * DTO para el transporte de credenciales de login.
 * Acepta email o teléfono como identificador (email es opcional en registro).
 */
final readonly class AuthenticateDTO
{
    public function __construct(
        public ?string $email,
        public ?string $phone,
        public string $password
    ) {}

    /**
     * Identificador principal para la búsqueda (email o teléfono).
     */
    public function getIdentifier(): string
    {
        return $this->email ?? $this->phone ?? '';
    }

    /**
     * Indica si el identificador es un email.
     */
    public function isEmail(): bool
    {
        return $this->email !== null && $this->email !== '';
    }

    /**
     * Indica si el identificador es un teléfono.
     */
    public function isPhone(): bool
    {
        return $this->phone !== null && $this->phone !== '';
    }
}