<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Translation;

use Byfareska\Crud\Chart\ChartTimezone;
use Byfareska\Crud\Translation\ShiftedWallClock;
use Byfareska\Crud\Translation\WallClock;
use Byfareska\Crud\Translation\ZoneAwareWallClock;
use Byfareska\Crud\Twig\TimeAgoExtension;
use Byfareska\Crud\Twig\WallClockRuntime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use MessageFormatter;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Contracts\Translation\TranslatorTrait;

/**
 * A moment is shown in the zone of the panel, though ICU formats in the zone of the server - and only once, by a
 * formatter that formats in the zone of the panel itself (byfareska_crud.wall_clock: zone_aware).
 */
final class WallClockTest extends TestCase
{
    private const string PANEL = 'Europe/Warsaw';

    private string $zone;

    protected function setUp(): void
    {
        $this->zone = date_default_timezone_get();
        // The server in UTC, the panel in Warsaw.
        date_default_timezone_set('UTC');
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->zone);
    }

    public function testAMomentIsShownByTheClockOfThePanel(): void
    {
        // 22:30 UTC on Sunday is half past midnight on Monday in Warsaw (summer).
        $written = new DateTimeImmutable('2026-10-18T22:30:00+00:00');

        self::assertSame('2026-10-18 22:30', $this->icu($written), 'ICU alone: the zone of the server.');
        self::assertSame('2026-10-19 00:30', $this->icu($this->clock(ShiftedWallClock::class)->of($written)));
    }

    public function testAFormatterInTheZoneOfThePanelShiftsTheRelabelledMomentTwice(): void
    {
        $written = new DateTimeImmutable('2026-10-18T22:30:00+00:00');

        self::assertSame('2026-10-19 00:30', $this->zoneAware($written), 'The formatter alone: the zone of the panel.');
        self::assertSame(
            '2026-10-19 02:30',
            $this->zoneAware($this->clock(ShiftedWallClock::class)->of($written)),
            'shift: moved into the zone of the panel twice.',
        );
        self::assertSame('2026-10-19 00:30', $this->zoneAware($this->clock(ZoneAwareWallClock::class)->of($written)));
    }

    public function testZoneAwareKeepsTheMoment(): void
    {
        $written = new DateTimeImmutable('2026-10-18T22:30:00+00:00');
        $shown = $this->clock(ZoneAwareWallClock::class)->of($written);

        self::assertSame($written->getTimestamp(), $shown->getTimestamp());
        self::assertSame(self::PANEL, $shown->getTimezone()->getName());
    }

    public function testADayIsThatDay(): void
    {
        $shifted = $this->clock(ShiftedWallClock::class, 'Pacific/Auckland')->of('2026-10-19');
        $zoned = $this->clock(ZoneAwareWallClock::class, 'Pacific/Auckland')->of('2026-10-19');

        self::assertSame('2026-10-19', $this->icu($shifted, 'yyyy-MM-dd'));
        self::assertSame('2026-10-19', $this->zoneAware($zoned, 'yyyy-MM-dd', 'Pacific/Auckland'));
    }

    public function testTheFilterAndTimeAgoHandTheDateAsTheClockDoes(): void
    {
        $written = new DateTimeImmutable('2026-10-18T22:30:00+00:00');
        $clock = $this->clock(ZoneAwareWallClock::class);

        self::assertEquals($clock->of($written), new WallClockRuntime($clock)->of($written));

        $translator = new class implements TranslatorInterface {
            use TranslatorTrait;

            /** @var array<array-key, mixed> */
            public array $parameters = [];

            /**
             * @param array<array-key, mixed> $parameters
             */
            public function trans(
                ?string $id,
                array $parameters = [],
                ?string $domain = null,
                ?string $locale = null,
            ): string {
                $this->parameters = $parameters;

                return (string) $id;
            }
        };
        new TimeAgoExtension($translator, $clock)->ago($written, $written->modify('+30 days'));

        self::assertEquals($clock->of($written), $translator->parameters['at']);
    }

    /**
     * @param class-string<ShiftedWallClock|ZoneAwareWallClock> $class
     */
    private function clock(string $class, string $zone = self::PANEL): WallClock
    {
        return new $class(new readonly class ($zone) implements ChartTimezone {
            public function __construct(private string $zone)
            {
            }

            public function zone(): DateTimeZone
            {
                return new DateTimeZone($this->zone);
            }
        });
    }

    /**
     * As ICU formats a message: in the default zone of PHP.
     */
    private function icu(DateTimeInterface $at, string $pattern = 'yyyy-MM-dd HH:mm'): string
    {
        return trim((string) MessageFormatter::formatMessage('en', '{at, date, ' . $pattern . '}', ['at' => $at]));
    }

    /**
     * As a formatter of an application that formats in the zone of the one looking: PHP in that zone while it does.
     */
    private function zoneAware(
        DateTimeInterface $at,
        string $pattern = 'yyyy-MM-dd HH:mm',
        string $zone = self::PANEL,
    ): string {
        $own = date_default_timezone_get();
        date_default_timezone_set($zone);
        try {
            return $this->icu($at, $pattern);
        } finally {
            date_default_timezone_set($own);
        }
    }
}
