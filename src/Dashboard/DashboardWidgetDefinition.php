<?php

declare(strict_types=1);

namespace Byfareska\Crud\Dashboard;

use Symfony\Contracts\Service\Attribute\Required;

/**
 * What the component of a widget declared with #[AsDashboardWidget] knows of its own definition, as configured
 * (byfareska_crud.dashboard.widgets) and extended (DashboardWidgetExtension), for its template to give Ui:Widget:
 *
 *     <twig:Ui:Widget :title="..." :icon="this.widget.icon" :accent="this.accent" :tone="this.tone"
 *         :appearance="this.appearance">
 *
 * The definition is that of the first #[AsDashboardWidget] of the class; when it is disabled, or the component is not
 * a service, it is the attribute as declared. Use it with DashboardWidgetProps.
 */
trait DashboardWidgetDefinition
{
    private ?DashboardWidgets $dashboardWidgets = null;

    #[Required]
    public function setDashboardWidgets(DashboardWidgets $widgets): void
    {
        $this->dashboardWidgets = $widgets;
    }

    public function getWidget(): DashboardWidget
    {
        $attribute = AttributeDashboardWidgets::attributeOf(static::class);

        return $this->dashboardWidgets?->definition($attribute->key) ?? $attribute->widget($attribute->component ?? '');
    }

    /** Its colour: a CSS colour (Ui:Widget `accent`). */
    public function getAccent(): string
    {
        return $this->getWidget()->accent;
    }

    /** The hint of a colour for a theme (Ui:Widget `tone`): DashboardWidget::$tone. */
    public function getTone(): ?string
    {
        return $this->getWidget()->tone;
    }

    /**
     * How its user chose the card to be drawn (Ui:Widget `appearance`): the value of its setting
     * DashboardWidget::APPEARANCE, when a theme gives it one; null without.
     */
    public function getAppearance(): ?string
    {
        $appearance = $this->settings[DashboardWidget::APPEARANCE] ?? null;

        return is_string($appearance) && $appearance !== '' ? $appearance : null;
    }
}
