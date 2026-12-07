<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\DependencyInjection;

use Byfareska\Crud\CrudBundle;
use Byfareska\Crud\Translation\ShiftedWallClock;
use Byfareska\Crud\Translation\WallClock;
use Byfareska\Crud\Translation\ZoneAwareWallClock;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * byfareska_crud.wall_clock chooses the WallClock: "shift" until told otherwise.
 */
final class WallClockConfigurationTest extends TestCase
{
    public function testShiftedByDefault(): void
    {
        self::assertSame(ShiftedWallClock::class, (string) $this->load([])->getAlias(WallClock::class));
    }

    public function testZoneAware(): void
    {
        self::assertSame(
            ZoneAwareWallClock::class,
            (string) $this->load(['wall_clock' => 'zone_aware'])->getAlias(WallClock::class),
        );
    }

    public function testAnotherIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['wall_clock' => 'none']);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function load(array $config): ContainerBuilder
    {
        $builder = new ContainerBuilder();
        $builder->setParameter('kernel.environment', 'test');
        $builder->setParameter('kernel.debug', false);
        $builder->setParameter('kernel.bundles', []);
        $builder->setParameter('kernel.secret', 'test');
        $builder->setParameter('kernel.project_dir', sys_get_temp_dir());
        $extension = new CrudBundle()->getContainerExtension();
        self::assertNotNull($extension);
        $builder->registerExtension($extension);
        $extension->load([$config], $builder);

        return $builder;
    }
}
