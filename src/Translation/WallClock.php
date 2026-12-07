<?php

declare(strict_types=1);

namespace Byfareska\Crud\Translation;

use DateTimeInterface;

/**
 * How a moment is handed to a translation that formats it ("{at, date, medium}, {at, time, short}") so that it shows
 * the time of the zone the panel shows times in ({@see \Byfareska\Crud\Chart\ChartTimezone}): the filter
 * crud_wall_clock, the date of time_ago. byfareska_crud.wall_clock chooses one of the bundle's - "shift"
 * ({@see ShiftedWallClock}) for ICU as PHP has it, which formats in the default zone of PHP, "zone_aware"
 * ({@see ZoneAwareWallClock}) for a MessageFormatter of the application that formats in the zone shown already - or
 * alias it to one of your own.
 */
interface WallClock
{
    /**
     * @param DateTimeInterface|string $value a moment, or a day ("2026-10-19", no time): that day, in whatever zone
     */
    public function of(DateTimeInterface|string $value): DateTimeInterface;
}
