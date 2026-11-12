<?php

declare(strict_types=1);

namespace App\Domain\Staffing\Services;

use DateTimeImmutable;
use DateTimeZone;

/**
 * BusinessHoursPolicy — Servicio de Dominio
 *
 * Centraliza las políticas de horario y días laborables de la Estética Carolina Mora:
 * - Atención ordinaria de Lunes a Sábado de 08:00 a 18:00 (hora local Colombia).
 * - Receso de almuerzo estándar de 13:00 a 14:00.
 * - Domingos cerrados (día de descanso).
 * - Días festivos oficiales de la República de Colombia (Ley 51 de 1983 - Ley Emiliani): cerrados.
 */
final class BusinessHoursPolicy
{
    public const TIMEZONE = 'America/Bogota';
    public const OPENING_TIME = '08:00:00';
    public const CLOSING_TIME = '18:00:00';
    public const LUNCH_START_TIME = '13:00:00';
    public const LUNCH_END_TIME = '14:00:00';

    /**
     * Cache en memoria de festivos por año para optimizar ejecuciones masivas (Skill 12 / O(1)).
     *
     * @var array<int, array<string, string>>
     */
    private static array $holidaysCache = [];

    /**
     * Determina si una fecha corresponde a un día hábil/laborable de la estética.
     */
    public function isWorkingDay(DateTimeImmutable $date): bool
    {
        if ($this->isSunday($date)) {
            return false;
        }

        if ($this->isHoliday($date)) {
            return false;
        }

        return true;
    }

    /**
     * Verifica si la fecha corresponde a un domingo (0 = Domingo).
     */
    public function isSunday(DateTimeImmutable $date): bool
    {
        return (int) $date->format('w') === 0;
    }

    /**
     * Verifica si la fecha es un día festivo oficial de Colombia.
     */
    public function isHoliday(DateTimeImmutable $date): bool
    {
        $holidays = $this->getHolidaysForYear((int) $date->format('Y'));
        $dateKey = $date->format('Y-m-d');

        return isset($holidays[$dateKey]);
    }

    /**
     * Retorna el nombre del festivo si la fecha es un festivo oficial, o null en caso contrario.
     */
    public function getHolidayName(DateTimeImmutable $date): ?string
    {
        $holidays = $this->getHolidaysForYear((int) $date->format('Y'));
        $dateKey = $date->format('Y-m-d');

        return $holidays[$dateKey] ?? null;
    }

    /**
     * Retorna la razón de cierre de la estética para una fecha dada (o null si es día hábil).
     */
    public function getClosureReason(DateTimeImmutable $date): ?string
    {
        if ($this->isSunday($date)) {
            return 'Domingo - La estética permanece cerrada los domingos';
        }

        $holidayName = $this->getHolidayName($date);
        if ($holidayName !== null) {
            return "Día festivo nacional ({$holidayName}) - La estética no presta atención en días festivos";
        }

        return null;
    }

    /**
     * Valida si un intervalo de tiempo cae estrictamente dentro de la jornada laboral de la estética.
     */
    public function isWithinWorkingHours(DateTimeImmutable $start, DateTimeImmutable $end): bool
    {
        if ($start >= $end) {
            return false;
        }

        $tz = new DateTimeZone(self::TIMEZONE);
        $dayStr = $start->format('Y-m-d');

        $opening = new DateTimeImmutable($dayStr . ' ' . self::OPENING_TIME, $tz);
        $closing = new DateTimeImmutable($dayStr . ' ' . self::CLOSING_TIME, $tz);

        return $start >= $opening && $end <= $closing;
    }

    /**
     * Valida si un intervalo horario se solapa con el receso de almuerzo.
     */
    public function overlapsWithLunch(DateTimeImmutable $start, DateTimeImmutable $end): bool
    {
        $tz = new DateTimeZone(self::TIMEZONE);
        $dayStr = $start->format('Y-m-d');

        $lunchStart = new DateTimeImmutable($dayStr . ' ' . self::LUNCH_START_TIME, $tz);
        $lunchEnd = new DateTimeImmutable($dayStr . ' ' . self::LUNCH_END_TIME, $tz);

        return $start < $lunchEnd && $end > $lunchStart;
    }

    /**
     * Obtiene el listado completo indexado [YYYY-MM-DD => Nombre] de festivos en Colombia para un año.
     * Implementa la Ley 51 de 1983 (Ley Emiliani) y el cómputo canónico del Domingo de Pascua (algoritmo Butcher).
     *
     * @return array<string, string>
     */
    public function getHolidaysForYear(int $year): array
    {
        if (isset(self::$holidaysCache[$year])) {
            return self::$holidaysCache[$year];
        }

        $tz = new DateTimeZone(self::TIMEZONE);
        $easter = $this->getEasterSunday($year);

        $holidays = [];

        // 1. Festivos de fecha fija (no se trasladan)
        $holidays[(new DateTimeImmutable("{$year}-01-01", $tz))->format('Y-m-d')] = 'Año Nuevo';
        $holidays[(new DateTimeImmutable("{$year}-05-01", $tz))->format('Y-m-d')] = 'Día del Trabajo';
        $holidays[(new DateTimeImmutable("{$year}-07-20", $tz))->format('Y-m-d')] = 'Día de la Independencia';
        $holidays[(new DateTimeImmutable("{$year}-08-07", $tz))->format('Y-m-d')] = 'Batalla de Boyacá';
        $holidays[(new DateTimeImmutable("{$year}-12-08", $tz))->format('Y-m-d')] = 'Inmaculada Concepción';
        $holidays[(new DateTimeImmutable("{$year}-12-25", $tz))->format('Y-m-d')] = 'Navidad';

        // 2. Festivos con traslado al siguiente lunes (Ley Emiliani)
        $holidays[$this->moveToNextMonday(new DateTimeImmutable("{$year}-01-06", $tz))->format('Y-m-d')] = 'Día de los Reyes Magos';
        $holidays[$this->moveToNextMonday(new DateTimeImmutable("{$year}-03-19", $tz))->format('Y-m-d')] = 'Día de San José';
        $holidays[$this->moveToNextMonday(new DateTimeImmutable("{$year}-06-29", $tz))->format('Y-m-d')] = 'San Pedro y San Pablo';
        $holidays[$this->moveToNextMonday(new DateTimeImmutable("{$year}-08-15", $tz))->format('Y-m-d')] = 'Asunción de la Virgen';
        $holidays[$this->moveToNextMonday(new DateTimeImmutable("{$year}-10-12", $tz))->format('Y-m-d')] = 'Día de la Raza';
        $holidays[$this->moveToNextMonday(new DateTimeImmutable("{$year}-11-01", $tz))->format('Y-m-d')] = 'Todos los Santos';
        $holidays[$this->moveToNextMonday(new DateTimeImmutable("{$year}-11-11", $tz))->format('Y-m-d')] = 'Independencia de Cartagena';

        // 3. Festivos religiosos relativos al Domingo de Pascua
        $holidays[$easter->modify('-3 days')->format('Y-m-d')] = 'Jueves Santo';
        $holidays[$easter->modify('-2 days')->format('Y-m-d')] = 'Viernes Santo';
        $holidays[$this->moveToNextMonday($easter->modify('+39 days'))->format('Y-m-d')] = 'Ascensión del Señor';
        $holidays[$this->moveToNextMonday($easter->modify('+60 days'))->format('Y-m-d')] = 'Corpus Christi';
        $holidays[$this->moveToNextMonday($easter->modify('+68 days'))->format('Y-m-d')] = 'Sagrado Corazón de Jesús';

        ksort($holidays);
        self::$holidaysCache[$year] = $holidays;

        return $holidays;
    }

    /**
     * Calcula la fecha del Domingo de Pascua para un año específico mediante el algoritmo de Butcher/Meeus.
     */
    public function getEasterSunday(int $year): DateTimeImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return new DateTimeImmutable(
            sprintf('%04d-%02d-%02d 00:00:00', $year, $month, $day),
            new DateTimeZone(self::TIMEZONE)
        );
    }

    /**
     * Aplica la regla Emiliani: si la fecha cae en lunes, se mantiene; si no, se mueve al lunes siguiente.
     */
    private function moveToNextMonday(DateTimeImmutable $date): DateTimeImmutable
    {
        $dayOfWeek = (int) $date->format('N'); // 1 = Lunes, 7 = Domingo
        if ($dayOfWeek === 1) {
            return $date;
        }

        $daysToAdd = 8 - $dayOfWeek;
        return $date->modify("+{$daysToAdd} days");
    }
}
