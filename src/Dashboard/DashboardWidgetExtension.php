<?php

declare(strict_types=1);

namespace Byfareska\Crud\Dashboard;

/**
 * Changes the widgets the dashboards offer - those of every DashboardWidgetSource, the bundle's own among them: another
 * tone, accent, title or default of a setting, a setting more for the widgets of a theme. A service, autoconfigured;
 * it gets every widget as declared (with byfareska_crud.dashboard.widgets applied, and as the extensions before it by
 * the priority of their tag changed it) and returns it, changed with DashboardWidget::with() / withSetting():
 *
 *     final readonly class GlassyWidgets implements DashboardWidgetExtension
 *     {
 *         public function extend(DashboardWidget $widget): DashboardWidget
 *         {
 *             return $widget->tone === null ? $widget : $widget->withSettings([...$widget->settings, new WidgetSetting(
 *                 DashboardWidget::APPEARANCE,
 *                 'app.widget.appearance',
 *                 choices: ['bleed' => 'app.appearance.bleed', 'glass' => 'app.appearance.glass'],
 *                 default: 'bleed',
 *             )]);
 *         }
 *     }
 *
 * Asked once a request for every widget not disabled (byfareska_crud.dashboard.disabled_widgets), before the
 * DashboardWidgetFilters: to leave a widget out for a request, filter it. Its key stays the one stored layouts name.
 */
interface DashboardWidgetExtension
{
    public const string TAG = 'byfareska_crud.dashboard_widget_extension';

    /**
     * The widget as it is to be offered: $widget itself, or $widget->with(...).
     */
    public function extend(DashboardWidget $widget): DashboardWidget;
}
