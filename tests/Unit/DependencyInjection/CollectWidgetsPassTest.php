<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\DependencyInjection;

use Byfareska\Crud\Dashboard\DashboardWidget;
use Byfareska\Crud\Attribute\AsDashboardWidget;
use Byfareska\Crud\Attribute\AsTopbarWidget;
use Byfareska\Crud\Dashboard\AttributeDashboardWidgets;
use Byfareska\Crud\DependencyInjection\CollectWidgetsPass;
use Byfareska\Crud\Navigation\AttributeTopbarWidgets;
use Byfareska\Crud\Navigation\TopbarWidget;
use Byfareska\Crud\Tests\Unit\Fixtures\BellWidget;
use Byfareska\Crud\Tests\Unit\Fixtures\CounterWidget;
use Byfareska\Crud\Tests\Unit\Fixtures\NotesWidget;
use Byfareska\Crud\Tests\Unit\Fixtures\OtherSalesWidget;
use Byfareska\Crud\Tests\Unit\Fixtures\SalesWidget;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class CollectWidgetsPassTest extends TestCase
{
    public function testNamesTheComponentsByTheirTwigComponentOrTheAttribute(): void
    {
        $container = $this->container();
        $container->register(SalesWidget::class, SalesWidget::class)
            ->addTag(AsDashboardWidget::TAG)
            ->addTag('twig.component', ['key' => 'Test:Sales']);
        $container->register(NotesWidget::class, NotesWidget::class)
            ->addTag(AsDashboardWidget::TAG)
            ->addTag('twig.component', ['key' => 'Ignored:Name']);
        $container->register(BellWidget::class, BellWidget::class)
            ->addTag(AsTopbarWidget::TAG)
            ->addTag('twig.component', ['key' => 'Test:Bell']);

        new CollectWidgetsPass()->process($container);

        $components = $container->getDefinition(AttributeDashboardWidgets::class)->getArgument('$components');
        self::assertSame([NotesWidget::class => 'Test:Notes', SalesWidget::class => 'Test:Sales'], $components);

        $widgets = [...new AttributeDashboardWidgets($components)->widgets()];
        self::assertSame(
            ['test.notes', 'test.sales'],
            array_map(static fn (DashboardWidget $widget): string => $widget->key, $widgets),
        );
        self::assertSame('Test:Sales', $widgets[1]->component);
        self::assertSame(20, $widgets[1]->priority);

        $topbar = $container->getDefinition(AttributeTopbarWidgets::class)->getArgument('$components');
        self::assertSame([BellWidget::class => 'Test:Bell'], $topbar);
        self::assertEquals([new TopbarWidget('Test:Bell', 5)], [...new AttributeTopbarWidgets($topbar)->widgets()]);
    }

    public function testOneComponentIsSeveralWidgetsOfTheirOwnProps(): void
    {
        $container = $this->container();
        $container->register(CounterWidget::class, CounterWidget::class)
            ->addTag(AsDashboardWidget::TAG)
            ->addTag('twig.component', ['key' => 'Test:Counter']);

        new CollectWidgetsPass()->process($container);

        /** @var array<class-string, string> $components */
        $components = $container->getDefinition(AttributeDashboardWidgets::class)->getArgument('$components');
        $widgets = [...new AttributeDashboardWidgets($components)->widgets()];
        self::assertSame(
            ['test.orders', 'test.tickets'],
            array_map(static fn (DashboardWidget $widget): string => $widget->key, $widgets),
        );
        self::assertSame(
            ['Test:Counter', 'Test:Counter'],
            array_map(static fn (DashboardWidget $widget): string => $widget->component, $widgets),
        );
        self::assertSame(['counts' => 'tickets'], $widgets[1]->props);
    }

    public function testAComponentWithoutANameIsAnError(): void
    {
        $container = $this->container();
        $container->register(SalesWidget::class, SalesWidget::class)
            ->addTag(AsDashboardWidget::TAG)
            ->addTag('twig.component');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('needs the name of its component');

        new CollectWidgetsPass()->process($container);
    }

    public function testAKeyIsOneWidget(): void
    {
        $container = $this->container();
        foreach ([SalesWidget::class, OtherSalesWidget::class] as $class) {
            $container->register($class, $class)
                ->addTag(AsDashboardWidget::TAG)
                ->addTag('twig.component', ['key' => $class]);
        }

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('"test.sales"');

        new CollectWidgetsPass()->process($container);
    }

    public function testTheConfigurationOfTheWidgetsIsChecked(): void
    {
        $container = $this->configured([
            'test.sales' => ['tone' => 'green', 'settings' => ['period' => ['default' => 30]]],
        ]);

        new CollectWidgetsPass()->process($container);

        /** @var array<class-string, string> $components */
        $components = $container->getDefinition(AttributeDashboardWidgets::class)->getArgument('$components');
        /** @var array<string, array{tone: string}> $overrides */
        $overrides = $container->getDefinition(AttributeDashboardWidgets::class)->getArgument('$overrides');
        $widgets = [...new AttributeDashboardWidgets($components, $overrides)->widgets()];
        self::assertSame(['green', '30'], [$widgets[0]->tone, $widgets[0]->setting('period')?->default]);
    }

    /**
     * @return iterable<string, array{array<string, array<string, mixed>>, string}>
     */
    public static function wrongConfigurations(): iterable
    {
        yield 'a key no widget has' => [
            ['test.sale' => ['tone' => 'green']],
            'byfareska_crud.dashboard.widgets: no #[AsDashboardWidget] has the key "test.sale" (those there are: '
            . 'test.sales). A widget of a DashboardWidgetSource is changed by a DashboardWidgetExtension.',
        ];
        yield 'a setting the widget has not' => [
            ['test.sales' => ['settings' => ['zone' => ['searchable' => true]]]],
            'byfareska_crud.dashboard.widgets.test.sales.settings: The widget "test.sales" has no setting "zone"; it '
            . 'has: period, city.',
        ];
        yield 'a default the setting does not take' => [
            ['test.sales' => ['settings' => ['period' => ['default' => 90]]]],
            'byfareska_crud.dashboard.widgets.test.sales.settings.period.default: "90" is not a value the setting '
            . '(Choice) takes.',
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $overrides
     */
    #[DataProvider('wrongConfigurations')]
    public function testAWrongConfigurationOfTheWidgetsIsAnError(array $overrides, string $message): void
    {
        $container = $this->configured($overrides);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage($message);

        new CollectWidgetsPass()->process($container);
    }

    /**
     * The widget "test.sales" and the configuration byfareska_crud.dashboard.widgets.
     *
     * @param array<string, array<string, mixed>> $overrides
     */
    private function configured(array $overrides): ContainerBuilder
    {
        $container = $this->container();
        $container->getDefinition(AttributeDashboardWidgets::class)->setArgument('$overrides', $overrides);
        $container->register(SalesWidget::class, SalesWidget::class)
            ->addTag(AsDashboardWidget::TAG)
            ->addTag('twig.component', ['key' => 'Test:Sales']);

        return $container;
    }

    private function container(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->register(AttributeDashboardWidgets::class, AttributeDashboardWidgets::class);
        $container->register(AttributeTopbarWidgets::class, AttributeTopbarWidgets::class);

        return $container;
    }
}
