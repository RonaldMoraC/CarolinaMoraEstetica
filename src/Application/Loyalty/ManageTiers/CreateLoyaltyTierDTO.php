<?php

declare(strict_types=1);

namespace App\Application\Loyalty\ManageTiers;

use App\Domain\Shared\Exceptions\DomainException;

/**
 * CreateLoyaltyTierDTO
 *
 * DTO para la creación de un nuevo nivel del Programa de Fidelidad.
 *
 * Skill 1: Tipado estricto e inmutabilidad.
 * Skill 10: Validación y sanitización previa en frontera de aplicación.
 */
final class CreateLoyaltyTierDTO
{
    private const DEFAULT_BADGE_CLASS = 'bg-purple-100 text-purple-800 dark:bg-purple-950/40 dark:text-purple-300 border border-purple-300/50';
    private const DEFAULT_GRADIENT = 'from-purple-600 via-fuchsia-600 to-indigo-700';

    /**
     * @param string $code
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
        public readonly string $code,
        public readonly string $name,
        public readonly string $icon,
        public readonly int $minVisits,
        public readonly int $discountPercentage,
        public readonly string $badgeClass,
        public readonly string $gradient,
        public readonly array $benefits,
        public readonly bool $isActive
    ) {
        if (trim($this->name) === '') {
            throw new DomainException('El nombre del nivel no puede estar vacío.');
        }

        if (mb_strlen($this->name) > 100) {
            throw new DomainException('El nombre del nivel no puede superar los 100 caracteres.');
        }

        if ($this->code === '' || !preg_match('/^[A-Z0-9_]{2,50}$/', $this->code)) {
            throw new DomainException('El código del nivel debe tener entre 2 y 50 caracteres alfanuméricos o guiones bajos (ej. PLATINO).');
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
     * @param array<string, mixed> $payload
     * @return self
     */
    public static function fromArray(array $payload): self
    {
        $name = trim((string)($payload['name'] ?? ''));
        $rawCode = trim((string)($payload['code'] ?? ''));
        $code = $rawCode !== '' ? self::normalizeCode($rawCode) : self::normalizeCode($name);

        $rawBenefits = $payload['benefits'] ?? [];
        if (is_string($rawBenefits)) {
            $decoded = json_decode($rawBenefits, true);
            $benefits = is_array($decoded) ? $decoded : [];
        } elseif (is_array($rawBenefits)) {
            $benefits = $rawBenefits;
        } else {
            $benefits = [];
        }

        $cleanBenefits = array_values(array_filter(
            array_map(static fn(mixed $b): string => trim((string)$b), $benefits),
            static fn(string $b): bool => $b !== ''
        ));

        $badgeClass = trim((string)($payload['badge_class'] ?? ''));
        $gradient = trim((string)($payload['gradient'] ?? ''));

        return new self(
            code: $code,
            name: $name,
            icon: trim((string)($payload['icon'] ?? '⭐')) ?: '⭐',
            minVisits: (int)($payload['min_visits'] ?? 0),
            discountPercentage: (int)($payload['discount_percentage'] ?? 0),
            badgeClass: $badgeClass !== '' ? $badgeClass : self::DEFAULT_BADGE_CLASS,
            gradient: $gradient !== '' ? $gradient : self::DEFAULT_GRADIENT,
            benefits: $cleanBenefits,
            isActive: isset($payload['is_active']) ? (bool)$payload['is_active'] : true
        );
    }

    /**
     * Devuelve el mapa de atributos listos para inserción en repositorio.
     *
     * @return array<string, mixed>
     */
    public function toRepositoryData(): array
    {
        return [
            'code'                => $this->code,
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

    private static function normalizeCode(string $value): string
    {
        $transliterated = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $base = $transliterated !== false ? $transliterated : $value;
        $upper = strtoupper($base);
        $clean = preg_replace('/[^A-Z0-9]+/', '_', $upper) ?? '';

        return trim(substr(trim($clean, '_'), 0, 50), '_');
    }
}
