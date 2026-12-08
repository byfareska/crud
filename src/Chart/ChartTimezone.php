<?php

declare(strict_types=1);

namespace Byfareska\Crud\Chart;

use DateTimeZone;

/**
 * The time zone the panel shows times in: the periods of a chart, the dates of the translations (WallClock). By
 * default byfareska_crud.timezone, else the one Twig shows dates in ({@see ConfiguredChartTimezone}) - also where
 * nobody is signed in: a worker, a command, an e-mail. Alias it to one of your own for the zone of the one signed in
 * (their profile), without changing every date of Twig - falling back to ConfiguredChartTimezone for nobody.
 */
interface ChartTimezone
{
    public function zone(): DateTimeZone;
}
