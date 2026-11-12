<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Staffing;

use App\Domain\Staffing\Services\BusinessHoursPolicy;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class BusinessHoursPolicyTest extends TestCase
{
    private BusinessHoursPolicy $policy;
    private DateTimeZone $tz;

    protected function setUp(): void
    {
        $this->policy = new BusinessHoursPolicy();
        $this->tz = new DateTimeZone('America/Bogota');
    }

    public function testShouldDetectSundayAsNonWorkingDay(): void
    {
        // 2026-11-15 es domingo
        $sunday = new DateTimeImmutable('2026-11-15 10:00:00', $this->tz);

        $this->assertTrue($this->policy->isSunday($sunday));
        $this->assertFalse($this->policy->isWorkingDay($sunday));
        $this->assertStringContainsString('cerrada los domingos', (string) $this->policy->getClosureReason($sunday));
    }

    public function testShouldDetectStandardWorkingDay(): void
    {
        // 2026-11-17 es martes (no festivo)
        $tuesday = new DateTimeImmutable('2026-11-17 09:00:00', $this->tz);

        $this->assertFalse($this->policy->isSunday($tuesday));
        $this->assertFalse($this->policy->isHoliday($tuesday));
        $this->assertTrue($this->policy->isWorkingDay($tuesday));
        $this->assertNull($this->policy->getClosureReason($tuesday));
    }

    public function testShouldDetectFixedColombianHolidays(): void
    {
        // Navidad: 25 de diciembre
        $christmas = new DateTimeImmutable('2026-12-25 10:00:00', $this->tz);
        $this->assertTrue($this->policy->isHoliday($christmas));
        $this->assertFalse($this->policy->isWorkingDay($christmas));
        $this->assertSame('Navidad', $this->policy->getHolidayName($christmas));
        $this->assertStringContainsString('Navidad', (string) $this->policy->getClosureReason($christmas));

        // Año Nuevo: 1 de enero
        $newYear = new DateTimeImmutable('2026-01-01 10:00:00', $this->tz);
        $this->assertTrue($this->policy->isHoliday($newYear));
        $this->assertSame('Año Nuevo', $this->policy->getHolidayName($newYear));
    }

    public function testShouldDetectEmilianiTransferredHolidays(): void
    {
        // Día de la Raza 2026: 12 de octubre es lunes
        $columbusDay = new DateTimeImmutable('2026-10-12 11:00:00', $this->tz);
        $this->assertTrue($this->policy->isHoliday($columbusDay));
        $this->assertSame('Día de la Raza', $this->policy->getHolidayName($columbusDay));

        // Independencia de Cartagena 2026: 11 nov es miércoles, se traslada al lunes 16 nov
        $cartagenaDay = new DateTimeImmutable('2026-11-16 11:00:00', $this->tz);
        $this->assertTrue($this->policy->isHoliday($cartagenaDay));
        $this->assertSame('Independencia de Cartagena', $this->policy->getHolidayName($cartagenaDay));
    }

    public function testShouldDetectEasterHolidays(): void
    {
        // Jueves Santo 2026: 2 de abril
        $holyThursday = new DateTimeImmutable('2026-04-02 10:00:00', $this->tz);
        $this->assertTrue($this->policy->isHoliday($holyThursday));
        $this->assertSame('Jueves Santo', $this->policy->getHolidayName($holyThursday));

        // Viernes Santo 2026: 3 de abril
        $goodFriday = new DateTimeImmutable('2026-04-03 10:00:00', $this->tz);
        $this->assertTrue($this->policy->isHoliday($goodFriday));
        $this->assertSame('Viernes Santo', $this->policy->getHolidayName($goodFriday));
    }

    public function testShouldValidateWorkingHoursStrictly(): void
    {
        // 08:00 a 09:00 está dentro de la jornada
        $start = new DateTimeImmutable('2026-11-17 08:00:00', $this->tz);
        $end   = new DateTimeImmutable('2026-11-17 09:00:00', $this->tz);
        $this->assertTrue($this->policy->isWithinWorkingHours($start, $end));

        // 07:30 a 08:30 abre antes de las 08:00
        $early = new DateTimeImmutable('2026-11-17 07:30:00', $this->tz);
        $this->assertFalse($this->policy->isWithinWorkingHours($early, $end));

        // 17:30 a 18:30 cierra después de las 18:00
        $lateStart = new DateTimeImmutable('2026-11-17 17:30:00', $this->tz);
        $lateEnd   = new DateTimeImmutable('2026-11-17 18:30:00', $this->tz);
        $this->assertFalse($this->policy->isWithinWorkingHours($lateStart, $lateEnd));
    }

    public function testShouldDetectLunchBreakOverlap(): void
    {
        // 12:30 a 13:30 solapa con el almuerzo (13:00 a 14:00)
        $start = new DateTimeImmutable('2026-11-17 12:30:00', $this->tz);
        $end   = new DateTimeImmutable('2026-11-17 13:30:00', $this->tz);
        $this->assertTrue($this->policy->overlapsWithLunch($start, $end));

        // 13:00 a 14:00 es exactamente el almuerzo
        $lunchStart = new DateTimeImmutable('2026-11-17 13:00:00', $this->tz);
        $lunchEnd   = new DateTimeImmutable('2026-11-17 14:00:00', $this->tz);
        $this->assertTrue($this->policy->overlapsWithLunch($lunchStart, $lunchEnd));

        // 10:00 a 11:00 no solapa
        $morningStart = new DateTimeImmutable('2026-11-17 10:00:00', $this->tz);
        $morningEnd   = new DateTimeImmutable('2026-11-17 11:00:00', $this->tz);
        $this->assertFalse($this->policy->overlapsWithLunch($morningStart, $morningEnd));
    }
}
