<?php

declare(strict_types=1);

namespace Byfareska\Crud\Twig;

use Byfareska\Crud\Translation\WallClock;
use DateTimeInterface;
use Twig\Extension\RuntimeExtensionInterface;

/**
 * The filter crud_wall_clock: a moment as the clock of the panel shows it, for a translation that formats it
 * ("{at, date, medium}, {at, time, short}"), as the {@see WallClock} of the application hands it over: by default the
 * time of the zone the panel shows times in (ChartTimezone) relabelled to the default zone of PHP, the one ICU
 * formats in (byfareska_crud.wall_clock). A day ("2026-10-19", no time) is that day, in whatever zone.
 */
final readonly class WallClockRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private WallClock $clock,
    ) {
    }

    public function of(DateTimeInterface|string $value): DateTimeInterface
    {
        return $this->clock->of($value);
    }
}
