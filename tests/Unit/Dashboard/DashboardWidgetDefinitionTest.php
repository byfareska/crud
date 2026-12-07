<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Dashboard;

use Byfareska\Crud\Component\Widget\ClockWidget;
use Byfareska\Crud\Dashboard\AttributeDashboardWidgets;
use Byfareska\Crud\Dashboard\DashboardWidget;
use Byfareska\Crud\Dashboard\DashboardWidgets;
use Byfareska\Crud\Security\Actor;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Translation\IdentityTranslator;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * What the component of a widget knows of its definition (DashboardWidgetDefinition): as configured and extended,
 * else as declared - the clock's accent, tone and appearance.
 */
final class DashboardWidgetDefinitionTest extends TestCase
{
    public function testAsDeclaredWithoutTheWidgetsOfTheDashboards(): void
    {
        $clock = $this->clock();

        self::assertSame('panel.clock', $clock->getWidget()->key);
        self::assertSame('#f97316', $clock->getAccent());
        self::assertContains($clock->getTone(), ['day', 'night'], 'The tone "day": day or night by the hour.');
        self::assertNull($clock->getAppearance());
    }

    public function testAsConfiguredAndExtended(): void
    {
        $clock = $this->clock(['panel.clock' => ['accent' => 'var(--app-orange)', 'tone' => null]]);
        self::assertSame(['var(--app-orange)', null], [$clock->getAccent(), $clock->getTone()]);

        self::assertSame('sky', $this->clock(['panel.clock' => ['tone' => 'sky']])->getTone(), 'Kept as it is.');
    }

    public function testAsDeclaredWhenItIsDisabled(): void
    {
        $clock = $this->clock(['panel.clock' => ['accent' => 'var(--app-orange)']], ['panel.clock']);

        self::assertSame('#f97316', $clock->getAccent());
    }

    public function testTheAppearanceIsTheValueOfItsSetting(): void
    {
        $clock = $this->clock();
        $clock->settings = [DashboardWidget::APPEARANCE => 'glass'];
        self::assertSame('glass', $clock->getAppearance());

        $clock->settings = [DashboardWidget::APPEARANCE => ''];
        self::assertNull($clock->getAppearance());
    }

    /**
     * @param array<string, array{accent?: string, tone?: string|null}>|null $overrides null: no DashboardWidgets
     * @param list<string> $disabled
     */
    private function clock(?array $overrides = null, array $disabled = []): ClockWidget
    {
        $clock = new ClockWidget(new Environment(new ArrayLoader()), new IdentityTranslator());
        if ($overrides !== null) {
            $actor = $this->createStub(Actor::class);
            $clock->setDashboardWidgets(new DashboardWidgets(
                [new AttributeDashboardWidgets([ClockWidget::class => 'Panel:ClockWidget'], $overrides)],
                $actor,
                new ServiceLocator([]),
                $disabled,
            ));
        }

        return $clock;
    }
}
