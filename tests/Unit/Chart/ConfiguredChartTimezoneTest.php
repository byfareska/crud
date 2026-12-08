<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Chart;

use Byfareska\Crud\Chart\ChartTimezone;
use Byfareska\Crud\Chart\ConfiguredChartTimezone;
use Byfareska\Crud\Chart\TwigChartTimezone;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Extension\CoreExtension;
use Twig\Loader\ArrayLoader;

/**
 * The zone of the panel where nobody is signed in - a worker, a command, an e-mail: byfareska_crud.timezone, else that
 * of Twig; a ChartTimezone of the application for the one signed in falls back to it.
 */
final class ConfiguredChartTimezoneTest extends TestCase
{
    public function testTheZoneOfTwigUntilOneIsConfigured(): void
    {
        self::assertSame('America/Chicago', new ConfiguredChartTimezone($this->twig())->zone()->getName());
        self::assertSame(
            'Europe/Warsaw',
            new ConfiguredChartTimezone($this->twig(), 'Europe/Warsaw')->zone()->getName(),
        );
    }

    public function testAZoneOfTheApplicationFallsBackToItForNobody(): void
    {
        $default = new ConfiguredChartTimezone($this->twig(), 'Europe/Warsaw');
        $ofTheUser = fn (?string $user): ChartTimezone => $this->ofTheUser($user, $default);

        self::assertSame('Asia/Tokyo', $ofTheUser('Asia/Tokyo')->zone()->getName());
        self::assertSame('Europe/Warsaw', $ofTheUser(null)->zone()->getName(), 'A worker: nobody signed in.');
    }

    /**
     * A ChartTimezone of an application: the zone of the profile of the one signed in, else the bundle's.
     */
    private function ofTheUser(?string $user, ConfiguredChartTimezone $default): ChartTimezone
    {
        return new readonly class ($user, $default) implements ChartTimezone {
            public function __construct(private ?string $user, private ConfiguredChartTimezone $default)
            {
            }

            public function zone(): DateTimeZone
            {
                return $this->user !== null ? new DateTimeZone($this->user) : $this->default->zone();
            }
        };
    }

    private function twig(): TwigChartTimezone
    {
        $twig = new Environment(new ArrayLoader());
        $twig->getExtension(CoreExtension::class)->setTimezone('America/Chicago');

        return new TwigChartTimezone($twig);
    }
}
