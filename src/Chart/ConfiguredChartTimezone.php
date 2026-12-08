<?php

declare(strict_types=1);

namespace Byfareska\Crud\Chart;

use DateTimeZone;

/**
 * The default {@see ChartTimezone}: byfareska_crud.timezone, else the zone Twig shows dates in (TwigChartTimezone). The
 * same in a request and outside of one - a worker, a command, an e-mail: it knows nobody signed in. A ChartTimezone of
 * the application for the zone of the one signed in (their profile) falls back to it for nobody:
 *
 *     public function __construct(private Security $security, private ConfiguredChartTimezone $default) {}
 *
 *     public function zone(): DateTimeZone
 *     {
 *         $zone = $this->security->getUser()?->timezone;
 *
 *         return $zone !== null ? new DateTimeZone($zone) : $this->default->zone();
 *     }
 */
final readonly class ConfiguredChartTimezone implements ChartTimezone
{
    /**
     * @param string|null $zone a zone of PHP ("Europe/Warsaw"); null = that of Twig
     */
    public function __construct(
        private TwigChartTimezone $twig,
        private ?string $zone = null,
    ) {
    }

    public function zone(): DateTimeZone
    {
        return $this->zone !== null && $this->zone !== '' ? new DateTimeZone($this->zone) : $this->twig->zone();
    }
}
