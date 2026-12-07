<?php

declare(strict_types=1);

namespace Byfareska\Crud\Dashboard;

use InvalidArgumentException;

/**
 * What byfareska_crud.dashboard.widgets changes in the widgets of #[AsDashboardWidget], by their keys: their title,
 * accent, tone, whether they are on the default layout..., and the label, default, searchable... of their settings.
 * Applied by AttributeDashboardWidgets, so the DashboardWidgetExtensions get the widgets as configured; checked when
 * the container is built (CollectWidgetsPass).
 *
 * @phpstan-type SettingChanges array{label?: string, default?: string|int|float|bool|list<string>,
 *     searchable?: bool, placeholder?: string|null, personal?: bool|null, choices_from?: string|null,
 *     max_length?: int, min?: int|float|null, max?: int|float|null, step?: int|float|null}
 * @phpstan-type WidgetChanges array{title?: string, description?: string, icon?: string, accent?: string,
 *     category?: string, tone?: string|null, role?: string|null, default?: bool, priority?: int,
 *     boards?: list<string>|null, settings?: array<string, SettingChanges>}
 */
final readonly class WidgetOverrides
{
    /** The names of the configuration of a setting that are not those of the arguments of WidgetSetting. */
    private const array SETTING_ARGUMENTS = ['choices_from' => 'choicesFrom', 'max_length' => 'maxLength'];

    /**
     * @param array<string, WidgetChanges> $widgets by the key of the widget
     */
    public function __construct(
        private array $widgets = [],
    ) {
    }

    /**
     * The keys of the widgets it changes.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_map(strval(...), array_keys($this->widgets));
    }

    /**
     * The widget as configured; itself when its key is not configured.
     *
     * @throws InvalidArgumentException when a setting configured is not one of the widget, or its default is not a
     *     value the setting takes
     */
    public function apply(DashboardWidget $widget): DashboardWidget
    {
        $changes = $this->widgets[$widget->key] ?? null;
        if ($changes === null) {
            return $widget;
        }

        $settings = $changes['settings'] ?? [];
        unset($changes['settings']);
        $widget = $widget->with(...$changes);
        foreach ($settings as $name => $setting) {
            $widget = $this->withSetting($widget, (string) $name, $setting);
        }

        return $widget;
    }

    /**
     * @param SettingChanges $changes
     */
    private function withSetting(DashboardWidget $widget, string $name, array $changes): DashboardWidget
    {
        $arguments = [];
        foreach ($changes as $option => $value) {
            $arguments[self::SETTING_ARGUMENTS[$option] ?? $option] = $option === 'default'
                ? $this->value($value)
                : $value;
        }
        try {
            $widget = $widget->withSetting($name, ...$arguments);
        } catch (InvalidArgumentException $exception) {
            throw new InvalidArgumentException(sprintf(
                'byfareska_crud.dashboard.widgets.%s.settings: %s',
                $widget->key,
                $exception->getMessage(),
            ), previous: $exception);
        }

        $setting = $widget->setting($name);
        if (isset($arguments['default']) && $setting instanceof WidgetSetting) {
            $this->assertTakes($widget, $setting);
        }

        return $widget;
    }

    /**
     * A value of the configuration as a value of a setting: a number or a toggle as its text.
     *
     * @return string|list<string>
     */
    private function value(mixed $value): string|array
    {
        return match (true) {
            is_array($value) => array_values(array_map(strval(...), array_filter($value, is_scalar(...)))),
            is_bool($value) => $value ? '1' : '',
            is_scalar($value) => (string) $value,
            default => '',
        };
    }

    /**
     * Whether the setting takes its default: one of its choices (or none, ""), a text not too long, a number within its
     * bounds, a day, a colour. Of choices a service gives (choicesFrom), known only when a request is answered, only
     * whether it is one value or a list.
     */
    private function assertTakes(DashboardWidget $widget, WidgetSetting $setting): void
    {
        $default = $setting->default;
        $multiple = $setting->type === WidgetSettingType::Multiple;
        if ($setting->choicesFrom !== null && ($multiple || $setting->type === WidgetSettingType::Choice)) {
            $takes = is_array($default) === $multiple;
        } else {
            // What it keeps of a value it does not take is its default: asked with none.
            $none = $multiple ? [] : '';
            $takes = $default === $none || $setting->with(default: $none)->accept($default) === $default;
        }
        if (!$takes) {
            throw new InvalidArgumentException(sprintf(
                'byfareska_crud.dashboard.widgets.%s.settings.%s.default: %s is not a value the setting (%s) takes.',
                $widget->key,
                $setting->name,
                json_encode($setting->default, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                $setting->type->name,
            ));
        }
    }
}
