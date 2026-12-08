<?php

declare(strict_types=1);

namespace Byfareska\Crud\Translation;

use Byfareska\Crud\Chart\ChartTimezone;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * The default {@see WallClock}: ICU formats a date in the default zone of PHP whatever zone it has, so a time written
 * in UTC would be shown as the server's. This gives the time of the zone the panel shows times in - ChartTimezone: the
 * zone of Twig, or of the user's profile when it is aliased so - as a moment of the default zone with that time on its
 * clock. Not the same moment: for a formatter that formats in the zone of the date it would be shifted twice
 * ({@see ZoneAwareWallClock}).
 */
final readonly class ShiftedWallClock implements WallClock
{
    public function __construct(
        private ChartTimezone $timezone,
    ) {
    }

    public function of(DateTimeInterface|string $value): DateTimeImmutable
    {
        $default = new DateTimeZone(date_default_timezone_get());
        if (is_string($value)) {
            // A day: its midnight where ICU formats it, not a day earlier or later.
            return new DateTimeImmutable($value, $default);
        }

        $shown = DateTimeImmutable::createFromInterface($value)->setTimezone($this->timezone->zone());

        return new DateTimeImmutable($shown->format('Y-m-d H:i:s.u'), $default);
    }
}
