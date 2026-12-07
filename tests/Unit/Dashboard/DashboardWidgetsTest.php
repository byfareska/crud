<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Dashboard;

use Byfareska\Crud\Dashboard\AttributeDashboardWidgets;
use Byfareska\Crud\Dashboard\BoardWidgetChoices;
use Byfareska\Crud\Dashboard\DashboardWidget;
use Byfareska\Crud\Dashboard\DashboardWidgetExtension;
use Byfareska\Crud\Dashboard\DashboardWidgetFilter;
use Byfareska\Crud\Dashboard\DashboardWidgetSource;
use Byfareska\Crud\Dashboard\DashboardWidgets;
use Byfareska\Crud\Dashboard\WidgetChoices;
use Byfareska\Crud\Dashboard\WidgetSetting;
use Byfareska\Crud\Security\Actor;
use Byfareska\Crud\Tests\Unit\Fixtures\NotesWidget;
use Byfareska\Crud\Tests\Unit\Fixtures\SalesWidget;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;

final class DashboardWidgetsTest extends TestCase
{
    public function testFillsInTheChoicesOfServices(): void
    {
        $sales = $this->widgets()->find('test.sales', 'panel');

        self::assertNotNull($sales);
        self::assertSame(['7' => 'week', '30' => 'month'], $sales->settings[0]->choices);
        self::assertSame(['waw' => 'Warsaw', 'krk' => 'Kraków'], $sales->settings[1]->choices);
        self::assertSame(['period' => '30', 'city' => 'krk'], $sales->settingsOf(['period' => '30', 'city' => 'krk']));
    }

    public function testChoicesThatDependOnTheDashboard(): void
    {
        $cities = new class implements BoardWidgetChoices {
            public function choices(): array
            {
                return ['waw' => 'Warsaw', 'krk' => 'Kraków'];
            }

            public function choicesFor(string $board): array
            {
                return $board === 'admin' ? ['gda' => 'Gdańsk'] : $this->choices();
            }
        };
        $widgets = new DashboardWidgets(
            [$this->source()],
            $this->actor(),
            new ServiceLocator(['test.cities' => static fn (): object => $cities]),
        );

        self::assertSame(['gda' => 'Gdańsk'], $widgets->find('test.sales', 'admin')?->settings[1]->choices);
        self::assertSame(
            ['waw' => 'Warsaw', 'krk' => 'Kraków'],
            $widgets->find('test.sales', 'panel')?->settings[1]->choices,
        );
        self::assertSame('test.cities', $widgets->all()[1]->settings[1]->choicesFrom ?? null);
    }

    public function testLeavesOutTheDisabled(): void
    {
        self::assertSame(['test.notes', 'test.sales'], array_keys($this->widgets()->available('panel')));
        self::assertSame(['test.sales'], array_keys($this->widgets(['test.notes'])->available('panel')));
    }

    public function testAFilterLeavesWidgetsOutForTheRequest(): void
    {
        $noNotes = new class implements DashboardWidgetFilter {
            public function allows(DashboardWidget $widget, string $board): bool
            {
                return $widget->key !== 'test.notes';
            }
        };
        $widgets = new DashboardWidgets(
            [$this->source()],
            $this->actor(),
            $this->choices(),
            filters: [$noNotes],
        );

        self::assertSame(['test.sales'], array_keys($widgets->available('panel')));
        self::assertSame($widgets->available('panel'), $widgets->available('panel'), 'Read once a request.');
    }

    public function testExtensionsChangeTheWidgetsOfEverySourceInTheOrderOfTheirTags(): void
    {
        $runtime = new class implements DashboardWidgetSource {
            public function widgets(): iterable
            {
                yield new DashboardWidget('test.stock', 'Test:Stock', 'stock', 'stock', 'box', tone: 'blue');
            }
        };
        $toned = new class implements DashboardWidgetExtension {
            public function extend(DashboardWidget $widget): DashboardWidget
            {
                return $widget->tone === null ? $widget : $widget->withSettings([
                    ...$widget->settings,
                    new WidgetSetting(DashboardWidget::APPEARANCE, 'app.appearance', choices: ['glass' => 'glass']),
                ]);
            }
        };
        $searchable = new class implements DashboardWidgetExtension {
            public function extend(DashboardWidget $widget): DashboardWidget
            {
                return $widget->key === 'test.sales' ? $widget->withSetting('city', searchable: true) : $widget;
            }
        };
        $blue = new class implements DashboardWidgetExtension {
            public function extend(DashboardWidget $widget): DashboardWidget
            {
                // After $toned, which gave no setting to a widget it saw without a tone.
                return $widget->key === 'test.notes' ? $widget->with(tone: 'blue', accent: 'var(--blue)') : $widget;
            }
        };
        $widgets = new DashboardWidgets(
            [$this->source(), $runtime],
            $this->actor(),
            $this->choices(),
            ['test.sales'],
            extensions: [$toned, $blue, $searchable],
        );

        $all = $widgets->available('panel');
        self::assertSame(['test.stock', 'test.notes'], array_keys($all), 'A widget disabled is not extended.');
        self::assertSame('var(--blue)', $all['test.notes']->accent);
        self::assertSame(['glass'], $all['test.stock']->setting(DashboardWidget::APPEARANCE)?->values());
        self::assertNull($all['test.notes']->setting(DashboardWidget::APPEARANCE), 'In the order of their tags.');
        self::assertNull($widgets->definition('test.sales'), 'Disabled.');

        $sales = new DashboardWidgets([$this->source()], $this->actor(), $this->choices(), extensions: [$searchable]);
        self::assertTrue($sales->find('test.sales', 'panel')?->setting('city')?->searchable);
    }

    public function testTheDefinitionOfAWidgetIsReadWithoutItsChoices(): void
    {
        // No WidgetChoices at all: all() would refuse "test.cities".
        $widgets = new DashboardWidgets([$this->source()], $this->actor(), new ServiceLocator([]));

        self::assertSame([], $widgets->definition('test.sales')?->setting('city')?->choices);
        self::assertSame('test.cities', $widgets->definition('test.sales')->setting('city')->choicesFrom);
        self::assertNull($widgets->definition('test.nothing'));
    }

    public function testAWidgetChangedKeepsWhatIsNotChanged(): void
    {
        $widget = new DashboardWidget(
            'stock.warehouse_5',
            'App:Stock',
            'Magazyn 5',
            'Stany',
            'box',
            settings: [new WidgetSetting('period', 'app.period', choicesFrom: 'app.periods')],
            props: ['warehouse' => 5],
        );

        $chosen = $widget->withSettings([new WidgetSetting('period', 'app.period', choices: ['7' => 'app.week'])]);

        self::assertSame(['warehouse' => 5], $chosen->props, 'Its props stay: one widget per record.');
        self::assertSame(['7'], $chosen->settings[0]->values());
        self::assertSame('Inny', $widget->with(title: 'Inny')->title);

        $this->expectException(InvalidArgumentException::class);
        $widget->with(colour: 'red');
    }

    public function testASettingOfAWidgetChanged(): void
    {
        $widget = new DashboardWidget('test.weather', 'App:Weather', 'weather', 'weather', 'cloud', settings: [
            new WidgetSetting('place', 'app.place', choicesFrom: 'app.places', personal: true, maxLength: 80),
            new WidgetSetting('unit', 'app.unit', choices: ['c' => 'app.celsius', 'f' => 'app.fahrenheit']),
        ]);

        $changed = $widget->withSetting('place', searchable: true, label: 'app.city');

        $place = $changed->setting('place');
        self::assertNotNull($place);
        self::assertTrue($place->searchable);
        self::assertSame('app.city', $place->label);
        self::assertSame(['app.places', true, 80], [$place->choicesFrom, $place->personal, $place->maxLength]);
        self::assertSame($widget->settings[1], $changed->settings[1]);
        self::assertFalse($widget->setting('place')?->searchable, 'The widget itself stays as it was.');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The widget "test.weather" has no setting "zone"; it has: place, unit.');
        $widget->withSetting('zone', searchable: true);
    }

    public function testUnknownChoicesAreAnError(): void
    {
        $widgets = new DashboardWidgets([$this->source()], $this->actor(), new ServiceLocator([]));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('"test.cities"');

        $widgets->all();
    }

    /**
     * @param list<string> $disabled
     */
    private function widgets(array $disabled = []): DashboardWidgets
    {
        return new DashboardWidgets([$this->source()], $this->actor(), $this->choices(), $disabled);
    }

    /**
     * @return ServiceLocator<WidgetChoices>
     */
    private function choices(): ServiceLocator
    {
        $cities = new class implements WidgetChoices {
            public function choices(): array
            {
                return ['waw' => 'Warsaw', 'krk' => 'Kraków'];
            }
        };

        return new ServiceLocator(['test.cities' => static fn (): object => $cities]);
    }

    private function source(): AttributeDashboardWidgets
    {
        return new AttributeDashboardWidgets([SalesWidget::class => 'Test:Sales', NotesWidget::class => 'Test:Notes']);
    }

    private function actor(): Actor
    {
        return new class implements Actor {
            public function id(): string
            {
                return '1';
            }

            public function isGranted(string $attribute, mixed $subject = null): bool
            {
                return true;
            }
        };
    }
}
