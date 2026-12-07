<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\DependencyInjection;

use Byfareska\Crud\CrudBundle;
use Byfareska\Crud\Dashboard\AttributeDashboardWidgets;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * byfareska_crud.dashboard.widgets: only what is named, handed to AttributeDashboardWidgets (CollectWidgetsPass checks
 * it against the widgets); what is of no kind refused at once.
 */
final class DashboardWidgetsConfigurationTest extends TestCase
{
    public function testOnlyWhatIsNamed(): void
    {
        self::assertSame([], $this->overrides([]));
        self::assertSame(
            ['panel.clock' => [
                'accent' => 'var(--app-orange)',
                'tone' => null,
                'boards' => ['admin'],
                'settings' => ['zone' => ['default' => 'Europe/Warsaw', 'searchable' => false, 'min' => 1]],
            ]],
            $this->overrides(['panel.clock' => [
                'accent' => 'var(--app-orange)',
                'tone' => null,
                'boards' => ['admin'],
                'settings' => ['zone' => ['default' => 'Europe/Warsaw', 'searchable' => false, 'min' => 1]],
            ]]),
        );
        self::assertSame(['panel.note' => ['settings' => []]], $this->overrides(['panel.note' => []]));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function refused(): iterable
    {
        yield 'no title' => [['title' => '']];
        yield 'no accent' => [['accent' => null]];
        yield 'boards not a list' => [['boards' => 'admin']];
        yield 'an option it has not' => [['colour' => 'red']];
        yield 'a default of no kind' => [['settings' => ['zone' => ['default' => ['a' => ['b']]]]]];
        yield 'a setting\'s option it has not' => [['settings' => ['zone' => ['type' => 'text']]]];
    }

    /**
     * @param array<string, mixed> $widget
     */
    #[DataProvider('refused')]
    public function testWhatIsOfNoKindIsRefused(array $widget): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->overrides(['panel.clock' => $widget]);
    }

    /**
     * @param array<string, mixed> $widgets
     *
     * @return mixed the argument $overrides of AttributeDashboardWidgets
     */
    private function overrides(array $widgets): mixed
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
        $extension->load([['dashboard' => ['widgets' => $widgets]]], $builder);

        return $builder->getDefinition(AttributeDashboardWidgets::class)->getArguments()['$overrides'] ?? null;
    }
}
