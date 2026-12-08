<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Dashboard;

use Byfareska\Crud\Dashboard\AttributeDashboardWidgets;
use Byfareska\Crud\Dashboard\DashboardWidget;
use Byfareska\Crud\Dashboard\WidgetOverrides;
use Byfareska\Crud\Dashboard\WidgetSetting;
use Byfareska\Crud\Dashboard\WidgetSettingType;
use Byfareska\Crud\Tests\Unit\Fixtures\NotesWidget;
use Byfareska\Crud\Tests\Unit\Fixtures\SalesWidget;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * byfareska_crud.dashboard.widgets: what the configuration changes in the widgets of #[AsDashboardWidget].
 */
final class WidgetOverridesTest extends TestCase
{
    public function testChangesWhatIsNamedAndKeepsTheRest(): void
    {
        $widgets = [...new AttributeDashboardWidgets(
            [SalesWidget::class => 'Test:Sales', NotesWidget::class => 'Test:Notes'],
            ['test.sales' => [
                'title' => 'app.sales',
                'accent' => 'var(--app-green)',
                'tone' => 'green',
                'default' => true,
                'boards' => ['admin'],
                'settings' => [
                    'period' => ['default' => 30, 'label' => 'app.period'],
                    'city' => ['searchable' => true],
                ],
            ]],
        )->widgets()];

        [$sales, $notes] = $widgets;
        self::assertSame(
            ['app.sales', 'sales', 'graph-up', 'var(--app-green)', 'green', true, ['admin'], 20],
            [$sales->title, $sales->description, $sales->icon, $sales->accent, $sales->tone, $sales->default,
                $sales->boards, $sales->priority],
        );
        $period = $sales->setting('period');
        self::assertNotNull($period);
        self::assertSame(['30', 'app.period', ['7', '30']], [$period->default, $period->label, $period->values()]);
        $city = $sales->setting('city');
        self::assertNotNull($city);
        self::assertTrue($city->searchable);
        self::assertSame('test.cities', $city->choicesFrom);
        self::assertSame(['notes', '#8b5cf6', null], [$notes->title, $notes->accent, $notes->tone], 'Not configured.');
    }

    public function testATypeOfItsOwnIsTheTextOfAValue(): void
    {
        $widget = $this->widget(
            new WidgetSetting('compact', 'app.compact', WidgetSettingType::Toggle),
            new WidgetSetting('limit', 'app.limit', WidgetSettingType::Number, default: '5', min: 1, max: 20),
            new WidgetSetting('tags', 'app.tags', WidgetSettingType::Multiple, ['a' => 'A', 'b' => 'B'], []),
        );

        $configured = new WidgetOverrides(['test.feed' => ['settings' => [
            'compact' => ['default' => true],
            'limit' => ['default' => 10, 'max' => 50, 'max_length' => 3],
            'tags' => ['default' => ['b']],
        ]]])->apply($widget);

        self::assertSame('1', $configured->setting('compact')?->default);
        $limit = $configured->setting('limit');
        self::assertNotNull($limit);
        self::assertSame(['10', 50, 3], [$limit->default, $limit->max, $limit->maxLength]);
        self::assertSame(['b'], $configured->setting('tags')?->default);
        self::assertSame(['test.feed'], new WidgetOverrides(['test.feed' => []])->keys());
    }

    public function testASettingTheWidgetHasNotIsAnError(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'byfareska_crud.dashboard.widgets.test.feed.settings: The widget "test.feed" has no setting "zone"; it '
            . 'has: limit.',
        );

        new WidgetOverrides(['test.feed' => ['settings' => ['zone' => ['searchable' => true]]]])
            ->apply($this->widget(new WidgetSetting('limit', 'app.limit', WidgetSettingType::Number)));
    }

    /**
     * @return iterable<string, array{WidgetSetting, mixed}>
     */
    public static function refusedDefaults(): iterable
    {
        yield 'not a choice' => [new WidgetSetting('period', 'app.period', choices: ['7' => 'week']), '30'];
        yield 'a list for one choice' => [new WidgetSetting('zone', 'app.zone', choicesFrom: 'app.zones'), ['UTC']];
        yield 'one value for a multiple choice of a service' => [
            new WidgetSetting('tags', 'app.tags', WidgetSettingType::Multiple, choicesFrom: 'app.tags'),
            'a',
        ];
        yield 'not one of the choices' => [
            new WidgetSetting('tags', 'app.tags', WidgetSettingType::Multiple, ['a' => 'A']),
            ['a', 'z'],
        ];
        yield 'out of bounds' => [new WidgetSetting('limit', 'app.limit', WidgetSettingType::Number, max: 20), 25];
        yield 'not a day' => [new WidgetSetting('since', 'app.since', WidgetSettingType::Date), '2026-02-30'];
        yield 'not a colour' => [new WidgetSetting('colour', 'app.colour', WidgetSettingType::Color), 'red'];
        yield 'too long' => [new WidgetSetting('text', 'app.text', WidgetSettingType::Text, maxLength: 3), 'four'];
    }

    #[DataProvider('refusedDefaults')]
    public function testADefaultTheSettingDoesNotTakeIsAnError(WidgetSetting $setting, mixed $default): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf(
            'byfareska_crud.dashboard.widgets.test.feed.settings.%s.default: ',
            $setting->name,
        ));

        // @phpstan-ignore argument.type (what the configuration may hold)
        new WidgetOverrides(['test.feed' => ['settings' => [$setting->name => ['default' => $default]]]])
            ->apply($this->widget($setting));
    }

    public function testNoneIsADefaultOfAnyKindAndChoicesOfAServiceAreKnownLater(): void
    {
        $zone = new WidgetSetting('zone', 'app.zone', choicesFrom: 'app.zones');
        $period = new WidgetSetting('period', 'app.period', choices: ['7' => 'week']);
        $overrides = new WidgetOverrides(['test.feed' => ['settings' => [
            'zone' => ['default' => 'Europe/Warsaw'],
            'period' => ['default' => ''],
        ]]]);

        $widget = $overrides->apply($this->widget($zone, $period));

        self::assertSame('Europe/Warsaw', $widget->setting('zone')?->default);
        self::assertSame('', $widget->setting('period')?->default);
    }

    private function widget(WidgetSetting ...$settings): DashboardWidget
    {
        return new DashboardWidget('test.feed', 'Test:Feed', 'feed', 'feed', 'rss', settings: array_values($settings));
    }
}
