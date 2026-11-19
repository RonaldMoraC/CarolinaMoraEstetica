<?php

declare(strict_types=1);

namespace App\Domain\Loyalty;

use App\Domain\Shared\Exceptions\DomainException;

/**
 * LoyaltyTier
 *
 * Value Object inmutable que representa un escalafón o nivel dentro del
 * Programa de Fidelidad de Carolina Mora Estética.
 *
 * Skill 1: Tipado estricto, inmutabilidad de Value Objects de Dominio.
 */
final class LoyaltyTier
{
    public const TIER_BRONCE = 'BRONCE';
    public const TIER_PLATA = 'PLATA';
    public const TIER_ORO = 'ORO';
    public const TIER_DIAMANTE = 'DIAMANTE';

    private const CONFIG = [
        self::TIER_BRONCE => [
            'name' => 'Nivel Bronce',
            'icon' => '🥉',
            'discount_percentage' => 0,
            'min_visits' => 0,
            'badge_class' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-300/40',
            'gradient' => 'from-amber-600 via-yellow-700 to-amber-800',
            'benefits' => [
                'Acceso al catálogo completo y agendamiento 24/7',
                'Recordatorios de citas mediante notificaciones web PWA',
                'Promociones y ofertas de temporada'
            ]
        ],
        self::TIER_PLATA => [
            'name' => 'Nivel Plata',
            'icon' => '🥈',
            'discount_percentage' => 5,
            'min_visits' => 3,
            'badge_class' => 'bg-slate-100 text-slate-800 dark:bg-white/10 dark:text-slate-200 border border-slate-300/50',
            'gradient' => 'from-slate-600 via-slate-500 to-zinc-700',
            'benefits' => [
                '5% de descuento automático en cualquier servicio',
                'Atención preferencial y prioridad en reprogramaciones',
                'Historial estético digital y recomendaciones personalizadas'
            ]
        ],
        self::TIER_ORO => [
            'name' => 'Nivel Oro',
            'icon' => '🥇',
            'discount_percentage' => 10,
            'min_visits' => 6,
            'badge_class' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-950/40 dark:text-yellow-300 border border-yellow-400/50',
            'gradient' => 'from-amber-500 via-yellow-500 to-amber-600',
            'benefits' => [
                '10% de descuento automático en cualquier servicio',
                'Prioridad máxima en lista de espera ante cancelaciones',
                'Acceso prioritario a lanzamientos y nuevos tratamientos estéticos'
            ]
        ],
        self::TIER_DIAMANTE => [
            'name' => 'Nivel Diamante',
            'icon' => '💎',
            'discount_percentage' => 15,
            'min_visits' => 10,
            'badge_class' => 'bg-cyan-100 text-cyan-800 dark:bg-cyan-950/40 dark:text-cyan-300 border border-cyan-400/50',
            'gradient' => 'from-cyan-600 via-teal-600 to-sky-700',
            'benefits' => [
                '15% de descuento permanente en todos los servicios',
                'Regalo sorpresa en tu mes de cumpleaños',
                'Invitación exclusiva a eventos y experiencias VIP del centro'
            ]
        ],
    ];

    private function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $icon,
        public readonly int $discountPercentage,
        public readonly int $minVisits,
        public readonly string $badgeClass,
        public readonly string $gradient,
        public readonly array $benefits
    ) {}

    public static function fromId(string $tierId): self
    {
        $upper = strtoupper(trim($tierId));
        if (!isset(self::CONFIG[$upper])) {
            throw new DomainException("Nivel de fidelidad inválido: '{$tierId}'");
        }

        $cfg = self::CONFIG[$upper];
        return new self(
            id: $upper,
            name: $cfg['name'],
            icon: $cfg['icon'],
            discountPercentage: $cfg['discount_percentage'],
            minVisits: $cfg['min_visits'],
            badgeClass: $cfg['badge_class'],
            gradient: $cfg['gradient'],
            benefits: $cfg['benefits']
        );
    }

    public static function bronce(): self
    {
        return self::fromId(self::TIER_BRONCE);
    }

    public static function plata(): self
    {
        return self::fromId(self::TIER_PLATA);
    }

    public static function oro(): self
    {
        return self::fromId(self::TIER_ORO);
    }

    public static function diamante(): self
    {
        return self::fromId(self::TIER_DIAMANTE);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'icon' => $this->icon,
            'discount_percentage' => $this->discountPercentage,
            'min_visits' => $this->minVisits,
            'badge_class' => $this->badgeClass,
            'gradient' => $this->gradient,
            'benefits' => $this->benefits
        ];
    }
}
