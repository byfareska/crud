<?php

declare(strict_types=1);

namespace Byfareska\Crud\Translation;

use Byfareska\Crud\Chart\ChartTimezone;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * The {@see WallClock} of byfareska_crud.wall_clock: zone_aware, for an application whose MessageFormatter formats a
 * date in the zone shown already (a decorator of translator.formatter.default that formats in the zone of the user,
 * or in the zone of the date): the same moment, in the zone the panel shows times in (ChartTimezone) - nothing
 * relabelled, so not shifted a second time. A day ("2026-10-19") is its midnight in that zone.
 */
final readonly class ZoneAwareWallClock implements WallClock
{
    public function __construct(
        private ChartTimezone $timezone,
    ) {
    }

    public function of(DateTimeInterface|string $value): DateTimeImmutable
    {
        $zone = $this->timezone->zone();
        if (is_string($value)) {
            return new DateTimeImmutable($value, $zone);
        }

        return DateTimeImmutable::createFromInterface($value)->setTimezone($zone);
    }
}
