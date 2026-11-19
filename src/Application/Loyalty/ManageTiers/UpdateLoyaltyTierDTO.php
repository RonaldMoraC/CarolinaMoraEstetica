<?php

declare(strict_types=1);

namespace App\Application\Loyalty\ManageTiers;

use App\Domain\Shared\Exceptions\DomainException;

/**
 * UpdateLoyaltyTierDTO
 *
 * DTO para la actualización de un nivel del Programa de Fidelidad.
 *
 * Skill 1: Tipado estricto e inmutabilidad.
 * Skill 10: Validación y sanitización previa en frontera de aplicación.
 */
final class UpdateLoyaltyTierDTO
{
    /**
     * @param int $tierId
     * @param string $name
     * @param string $icon
     * @param int $minVisits
     * @param int $discountPercentage
     * @param string $badgeClass
     * @param string $gradient
     * @param array<int, string> $benefits
     * @param bool $isActive
     */
    public function __construct(
        public readonly int $tierId,
        public readonly string $name,
        public readonly string $icon,
        public readonly int $minVisits,
        public readonly int $discountPercentage,
        public readonly string $badgeClass,
        public readonly string $gradient,
        public readonly array $benefits,
        public readonly bool $isActive
    ) {
        if ($this->tierId <= 0) {
            throw new DomainException('El ID del nivel de fidelidad debe ser mayor a 0.');
        }

        if (trim($this->name) === '') {
            throw new DomainException('El nombre del nivel no puede estar vacío.');
        }

        if ($this->minVisits < 0) {
            throw new DomainException('Las visitas mínimas no pueden ser negativas.');
        }

        if ($this->discountPercentage < 0 || $this->discountPercentage > 100) {
            throw new DomainException('El porcentaje de descuento debe estar entre 0 y 100.');
        }
    }

    /**
     * Instancia el DTO a partir de un arreglo asociativo con validación y defaults.
     *
     * @param int $tierId
     * @param array<string, mixed> $payload
     * @return self
     */
    public static function fromArray(int $tierId, array $payload): self
    {
        $rawBenefits = $payload['benefits'] ?? [];
        if (is_string($rawBenefits)) {
            $decoded = json_decode($rawBenefits, true);
            $benefits = is_array($decoded) ? $decoded : [];
        } elseif (is_array($rawBenefits)) {
            $benefits = $rawBenefits;
        } else {
            $benefits = [];
        }

        // Sanitizar array de beneficios
        $cleanBenefits = array_values(array_filter(
            array_map('trim', $benefits),
            static fn(string $b) => $b !== ''
        ));

        return new self(
            tierId: $tierId,
            name: trim((string)($payload['name'] ?? '')),
            icon: trim((string)($payload['icon'] ?? '🥉')) ?: '🥉',
            minVisits: (int)($payload['min_visits'] ?? 0),
            discountPercentage: (int)($payload['discount_percentage'] ?? 0),
            badgeClass: trim((string)($payload['badge_class'] ?? '')),
            gradient: trim((string)($payload['gradient'] ?? '')),
            benefits: $cleanBenefits,
            isActive: isset($payload['is_active']) ? (bool)$payload['is_active'] : true
        );
    }

    /**
     * Devuelve el mapa de atributos listos para actualización en repositorio.
     *
     * @return array<string, mixed>
     */
    public function toRepositoryData(): array
    {
        return [
            'name'                => $this->name,
            'icon'                => $this->icon,
            'min_visits'          => $this->minVisits,
            'discount_percentage' => $this->discountPercentage,
            'badge_class'         => $this->badgeClass,
            'gradient'            => $this->gradient,
            'benefits'            => $this->benefits,
            'is_active'           => $this->isActive ? 1 : 0,
        ];
    }
}
