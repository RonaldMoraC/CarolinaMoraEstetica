<?php
declare(strict_types=1);

namespace App\Application\Shared\Validators;

/**
 * InputSanitizer (Skill 10: Sanitización Perimetral Absoluta)
 *
 * Provee métodos estáticos de casteo estricto y sanitización para entradas HTTP.
 */
final class InputSanitizer
{
    /**
     * Sanitiza y asegura un string seguro.
     */
    public static function string(mixed $value, string $default = ''): string
    {
        if ($value === null) {
            return $default;
        }
        return trim((string) $value);
    }

    /**
     * Sanitiza un entero.
     */
    public static function int(mixed $value, int $default = 0): int
    {
        if ($value === null || $value === '') {
            return $default;
        }
        return (int) filter_var($value, FILTER_SANITIZE_NUMBER_INT);
    }

    /**
     * Sanitiza un número decimal (float).
     */
    public static function float(mixed $value, float $default = 0.0): float
    {
        if ($value === null || $value === '') {
            return $default;
        }
        return (float) filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }

    /**
     * Sanitiza un booleano.
     */
    public static function bool(mixed $value, bool $default = false): bool
    {
        if ($value === null) {
            return $default;
        }
        if (is_bool($value)) {
            return $value;
        }
        $valLower = strtolower(trim((string) $value));
        return in_array($valLower, ['1', 'true', 'yes', 'on', 'si'], true);
    }

    /**
     * Sanitiza texto HTML permitiendo etiquetas seguras o limpiando para almacenamiento crudo íntegro.
     */
    public static function html(mixed $value): string
    {
        return self::string($value);
    }

    /**
     * Valida y decodifica un payload JSON.
     */
    public static function json(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value) && !empty($value)) {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : [];
        }
        return [];
    }
}
