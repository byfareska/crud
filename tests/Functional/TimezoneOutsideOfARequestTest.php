<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional;

use Byfareska\Crud\Chart\ChartTimezone;
use Byfareska\Crud\Translation\WallClock;
use DateTimeImmutable;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * A worker, a command, an e-mail: nobody signed in, no request, yet the times are those of the zone of the panel -
 * byfareska_crud.timezone, else that of Twig.
 */
final class TimezoneOutsideOfARequestTest extends PanelTestCase
{
    public function testTheZoneOfTwigUntilOneIsConfigured(): void
    {
        $zone = $this->boot('en')->get(ChartTimezone::class);
        self::assertInstanceOf(ChartTimezone::class, $zone);

        self::assertSame(date_default_timezone_get(), $zone->zone()->getName(), 'twig.date.timezone: that of PHP.');
    }

    public function testTheZoneConfiguredInAWorker(): void
    {
        $container = $this->boot('en', ['timezone' => 'Pacific/Auckland']);
        $requests = $container->get(RequestStack::class);
        self::assertInstanceOf(RequestStack::class, $requests);
        self::assertNull($requests->getMainRequest(), 'As in a worker.');

        $zone = $container->get(ChartTimezone::class);
        self::assertInstanceOf(ChartTimezone::class, $zone);
        self::assertSame('Pacific/Auckland', $zone->zone()->getName());

        $clock = $container->get(WallClock::class);
        self::assertInstanceOf(WallClock::class, $clock);
        // Noon UTC is midnight in Auckland (NZST, +12) - the time a translation shows.
        self::assertSame(
            '2026-07-02 00:00',
            $clock->of(new DateTimeImmutable('2026-07-01T12:00:00+00:00'))->format('Y-m-d H:i'),
        );
    }
}
