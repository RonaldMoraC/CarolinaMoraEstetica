<?php

declare(strict_types=1);

namespace App\Domain\Loyalty;

use App\Domain\Shared\Exceptions\DomainException;

/**
 * LoyaltyTier
 *
 * Entidad / Value Object inmutable que representa un escalafón o nivel dentro del
 * Programa de Fidelidad de Carolina Mora Estética.
 *
 * Soporta configuración dinámica desde la base de datos (tabla loyalty_tier)
 * con valores predeterminados para resiliencia y pruebas unitarias.
 *
 * Skill 1: Tipado estricto, inmutabilidad de objetos de Dominio.
 */
final class LoyaltyTier
{
    public const TIER_BRONCE = 'BRONCE';
    public const TIER_PLATA = 'PLATA';
    public const TIER_ORO = 'ORO';
    public const TIER_DIAMANTE = 'DIAMANTE';

    /**
     * @param int $tierId ID de la clave primaria (0 si es en memoria/fallback)
     * @param string $id Código identificador del tier (e.g. 'BRONCE', 'PLATA')
     * @param string $code Código en BD (e.g. 'BRONCE')
     * @param string $name Nombre legible (e.g. 'Nivel Bronce')
     * @param string $icon Emoji o icono distintivo
     * @param int $discountPercentage Porcentaje de descuento (0 a 100)
     * @param int $minVisits Citas completadas requeridas para alcanzar este tier
     * @param string $badgeClass Clases de Tailwind para badges
     * @param string $gradient Clases de Tailwind para gradientes
     * @param array<int, string> $benefits Lista de beneficios incluidos
     * @param bool $isActive Si el tier está activo para ser asignado
     */
    public function __construct(
        public readonly int $tierId,
        public readonly string $id,
        public readonly string $code,
        public readonly string $name,
        public readonly string $icon,
        public readonly int $discountPercentage,
        public readonly int $minVisits,
        public readonly string $badgeClass,
        public readonly string $gradient,
        public readonly array $benefits,
        public readonly bool $isActive = true
    ) {}

    /**
     * Hidrata una instancia de LoyaltyTier a partir de una fila de base de datos.
     *
     * @param array<string, mixed> $row
     */
    public static function fromDbRow(array $row): self
    {
        $rawBenefits = $row['benefits'] ?? [];
        if (is_string($rawBenefits)) {
            $decoded = json_decode($rawBenefits, true);
            $benefits = is_array($decoded) ? $decoded : [];
        } elseif (is_array($rawBenefits)) {
            $benefits = $rawBenefits;
        } else {
            $benefits = [];
        }

        $code = strtoupper(trim((string)($row['code'] ?? 'BRONCE')));

        return new self(
            tierId: (int)($row['tier_id'] ?? 0),
            id: $code,
            code: $code,
            name: (string)($row['name'] ?? 'Nivel ' . ucfirst(strtolower($code))),
            icon: (string)($row['icon'] ?? '🥉'),
            discountPercentage: (int)($row['discount_percentage'] ?? 0),
            minVisits: (int)($row['min_visits'] ?? 0),
            badgeClass: (string)($row['badge_class'] ?? ''),
            gradient: (string)($row['gradient'] ?? ''),
            benefits: array_values($benefits),
            isActive: (bool)($row['is_active'] ?? 1)
        );
    }

    /**
     * Devuelve el catálogo completo de tiers por defecto (fallback seguro).
     *
     * @return array<int, self>
     */
    public static function defaultTiers(): array
    {
        return [
            self::bronce(),
            self::plata(),
            self::oro(),
            self::diamante(),
        ];
    }

    public static function bronce(): self
    {
        return new self(
            tierId: 1,
            id: self::TIER_BRONCE,
            code: self::TIER_BRONCE,
            name: 'Nivel Bronce',
            icon: '🥉',
            discountPercentage: 0,
            minVisits: 0,
            badgeClass: 'bg-amber-100 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-300/40',
            gradient: 'from-amber-600 via-yellow-700 to-amber-800',
            benefits: [
                'Acceso al catálogo completo y agendamiento 24/7',
                'Recordatorios de citas mediante notificaciones web PWA',
                'Promociones y ofertas de temporada'
            ],
            isActive: true
        );
    }

    public static function plata(): self
    {
        return new self(
            tierId: 2,
            id: self::TIER_PLATA,
            code: self::TIER_PLATA,
            name: 'Nivel Plata',
            icon: '🥈',
            discountPercentage: 5,
            minVisits: 3,
            badgeClass: 'bg-slate-100 text-slate-800 dark:bg-white/10 dark:text-slate-200 border border-slate-300/50',
            gradient: 'from-slate-600 via-slate-500 to-zinc-700',
            benefits: [
                '5% de descuento automático en cualquier servicio',
                'Atención preferencial y prioridad en reprogramaciones',
                'Historial estético digital y recomendaciones personalizadas'
            ],
            isActive: true
        );
    }

    public static function oro(): self
    {
        return new self(
            tierId: 3,
            id: self::TIER_ORO,
            code: self::TIER_ORO,
            name: 'Nivel Oro',
            icon: '🥇',
            discountPercentage: 10,
            minVisits: 6,
            badgeClass: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-950/40 dark:text-yellow-300 border border-yellow-400/50',
            gradient: 'from-amber-500 via-yellow-500 to-amber-600',
            benefits: [
                '10% de descuento automático en cualquier servicio',
                'Prioridad máxima en lista de espera ante cancelaciones',
                'Acceso prioritario a lanzamientos y nuevos tratamientos estéticos'
            ],
            isActive: true
        );
    }

    public static function diamante(): self
    {
        return new self(
            tierId: 4,
            id: self::TIER_DIAMANTE,
            code: self::TIER_DIAMANTE,
            name: 'Nivel Diamante',
            icon: '💎',
            discountPercentage: 15,
            minVisits: 10,
            badgeClass: 'bg-cyan-100 text-cyan-800 dark:bg-cyan-950/40 dark:text-cyan-300 border border-cyan-400/50',
            gradient: 'from-cyan-600 via-teal-600 to-sky-700',
            benefits: [
                '15% de descuento permanente en todos los servicios',
                'Regalo sorpresa en tu mes de cumpleaños',
                'Invitación exclusiva a eventos y experiencias VIP del centro'
            ],
            isActive: true
        );
    }

    public static function fromId(string $tierId): self
    {
        $upper = strtoupper(trim($tierId));
        return match ($upper) {
            self::TIER_BRONCE => self::bronce(),
            self::TIER_PLATA => self::plata(),
            self::TIER_ORO => self::oro(),
            self::TIER_DIAMANTE => self::diamante(),
            default => throw new DomainException("Nivel de fidelidad inválido: '{$tierId}'"),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'tier_id'             => $this->tierId,
            'id'                  => $this->id,
            'code'                => $this->code,
            'name'                => $this->name,
            'icon'                => $this->icon,
            'discount_percentage' => $this->discountPercentage,
            'min_visits'          => $this->minVisits,
            'badge_class'         => $this->badgeClass,
            'gradient'            => $this->gradient,
            'benefits'            => $this->benefits,
            'is_active'           => $this->isActive
        ];
    }
}
