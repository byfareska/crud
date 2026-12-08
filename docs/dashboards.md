# Dashboards

`/` of every panel is a dashboard: a grid of widgets that each user moves, resizes, adds and removes (gridstack). Set
`dashboard: false` on a panel to skip it.

## Boards

A panel can have more dashboards, each with its own path, layouts and widgets. They appear in the menu after the
first one:

```yaml
byfareska_crud:
    scopes:
        admin:
            boards:
                warehouse: { label: app.board.warehouse, icon: box-seam }   # /admin/warehouse; "path:" to change it
```

- `role:` restricts a board.
- `template:` gives it a page of its own; it may extend `@CrudTheme/panel/dashboard.html.twig`.
- Its name is that of no panel and of no board of another panel: its routes, layouts and widgets go by it.

## Widgets

A widget is a Twig (or live) component with `#[AsDashboardWidget]`:

```php
#[AsDashboardWidget(
    key: 'app.catalog',
    title: 'app.widget.catalog.title', description: 'app.widget.catalog.description',
    icon: 'box-seam', size: new WidgetSize(3, 2),
    role: 'ROLE_ADMIN', default: true, boards: ['admin'], lazy: false,
)]
#[AsTwigComponent('App:CatalogWidget', template: 'components/App/CatalogWidget.html.twig')]
final class CatalogWidget
{
    use DashboardWidgetProps; // placement, board, settings
}
```

| Argument | |
| --- | --- |
| `default: true` | on the layout everybody starts with |
| `boards` | the dashboards it may be on (panels and boards by name); without it, **every** dashboard of every panel |
| `size` | cells of the grid (`dashboard.columns`, 12 by default) |
| `settings` | a settings dialog (see below) |
| `lazy` | loaded after the page |

With several panels, give a widget that shows what only one of them is for `boards` (or a `role`): otherwise the
users of every panel can add it to their dashboards, and its live requests are answered under their prefix.

`dashboard.disabled_widgets` removes widgets by key, the bundle's own included (`panel.clock`, `panel.note`,
`panel.quick_actions`). A `DashboardWidgetSource` yields widgets known only at run time (one per record, say). A
`DashboardWidgetFilter` hides widgets for a request (per tenant, behind a feature flag).

### Changing a widget

`dashboard.widgets` changes what a widget of `#[AsDashboardWidget]` was declared with, the bundle's own included, by
its key. What it does not name stays as declared:

```yaml
byfareska_crud:
    dashboard:
        widgets:
            panel.clock:
                accent: 'var(--app-orange)'   # any CSS colour
                tone: ~                       # no tone
                settings:
                    zone: { default: Europe/Warsaw }   # the second city, until a user chooses one
            panel.note: { default: true, priority: 30, tone: sky }
```

| Of a widget | Of a setting (`settings.<name>`) |
| --- | --- |
| `title`, `description`, `icon`, `accent`, `category`, `tone`, `role`, `default`, `priority`, `boards` | `label`, `default`, `searchable`, `placeholder`, `personal`, `choices_from`, `max_length`, `min`, `max`, `step` |

The container refuses to build, and says why, when a key is no widget's, a setting is not one of the widget, or a
default is not a value of the setting (not one of its choices, a number out of its bounds...). Choices a service gives
(`choices_from`) are known only when a page is drawn: of those, only whether the default is one value or a list.

A **`DashboardWidgetExtension`** (autoconfigured) changes the widgets in code, those of every `DashboardWidgetSource`
too, and what depends on more than configuration: it gets each widget as declared and configured, and returns it
changed with `with()` and `withSetting()`. The extensions run in the priority of their tag, before the filters:

```php
final readonly class GlassyWidgets implements DashboardWidgetExtension
{
    public function extend(DashboardWidget $widget): DashboardWidget
    {
        // Every widget with a tone may be drawn as glass: the setting "appearance" (Ui:Widget's prop).
        return $widget->tone === null ? $widget : $widget->withSettings([...$widget->settings, new WidgetSetting(
            DashboardWidget::APPEARANCE,
            'app.widget.appearance',
            choices: ['bleed' => 'app.appearance.bleed', 'glass' => 'app.appearance.glass'],
            default: 'bleed',
        )]);
    }
}
```

`$widget->withSetting('zone', searchable: true)` changes one setting, `WidgetSetting::with()` one setting of your
own; whatever they don't name stays.

### How a widget is drawn

A widget's card is `Ui:Widget`: its `title`, `icon` and `accent`, and `tone` and `appearance`, hints for a theme. The
bundle's themes draw every card alike: they only write `data-tone` and `data-appearance` on it. The icon takes the
accent unless a stylesheet sets `--crud-widget-accent` on the card or around it; each widget on the grid has
`data-widget="<key>"`:

```css
.grid-stack-item[data-widget="panel.clock"] { --crud-widget-accent: var(--app-orange); }
.crud-widget[data-tone="yellow"] { --crud-widget-accent: #ca8a04; }
```

The bundle's widgets take their accent, tone and appearance from their definition, as configured and extended. A
component of yours does the same with `DashboardWidgetDefinition`, beside `DashboardWidgetProps`: `this.widget`
(the definition of its first `#[AsDashboardWidget]`), `this.accent`, `this.tone`, and `this.appearance`, the value
of its setting `appearance`:

```twig
<twig:Ui:Widget :title="'app.widget.catalog.title'|trans" :icon="this.widget.icon" :accent="this.accent"
    :tone="this.tone" :appearance="this.appearance">…</twig:Ui:Widget>
```

The clock's tone is `day` or `night` by the hour of the user as long as it is the declared `day`.

### Settings

```php
settings: [new WidgetSetting('zone', 'app.widget.setting.zone', choicesFrom: 'panel.timezones', searchable: true)],
```

| Setting type | Value |
| --- | --- |
| choice, choices | from `choices:`, or from a `WidgetChoices` service tagged `#[AsTaggedItem('…')]` |
| text | `maxLength:` |
| `Number` | `min:`, `max:`, `step:` |
| `Toggle` | `"1"` or `""` |
| `Date` | `Y-m-d` |
| `Color` | `#rrggbb` |

Whatever the browser sends, the widget receives a value of the right type or the default.

- `validator: FeedUrl::class` checks a value further with a `WidgetSettingValidator` service.
- `searchable: true` makes a choice a field to type in, its choices filtered (with `symfony/ux-autocomplete`; a plain
  list without). The zone of the bundle's clock is one; `dashboard.widgets` makes a choice of another widget one.
- `BoardWidgetChoices` provides choices that depend on the board.
- `personal: true` keeps a setting out of shared layouts (the text of a note, for example).

### Context

`DashboardContext` is what the whole dashboard is looked at for: `?context[period]=q3`, set by a GET form in the
`dashboard_filters` block. Widgets that load after the page receive it too.

## Charts

`ChartFactory` builds Chart.js charts in the page's colours:

- `line()`, `bar()`, …;
- `custom($type, $labels, $datasets, $options)` for any other type;
- `named('sales')` names a chart so that a `ChartExtension` can find it.

`TimeSeries` / `DailySeries` count rows per hour, day, week, month, quarter or year:

- `bucket($column, $granularity)` gives the SQL of the period;
- `since()`, `periods()`, `fill()` and `labels()` build the series.

The SQL comes from a `DayBucket` for the database platform (PostgreSQL, MySQL/MariaDB and SQLite are built in).
Another database needs one `PlatformDayBucket` class. Dates are stored in `chart.stored_timezone` and shown in the
`ChartTimezone` zone.

### Time zone

The periods of the charts and the dates of the translations ([texts.md](texts.md#dates)) are in the zone of
`ChartTimezone`: by default `byfareska_crud.timezone`, else the zone of Twig (`twig.date.timezone`, the zone of PHP
until set) - the same for everybody, and where nobody is signed in: a worker, a command, an e-mail.

```yaml
byfareska_crud:
    timezone: Europe/Warsaw   # '%env(APP_TIMEZONE)%' works
```

For the zone of the one signed in (their profile), alias `ChartTimezone` to a class of yours and fall back to the
bundle's `ConfiguredChartTimezone` when there is nobody:

```php
#[AsAlias(ChartTimezone::class)]
final readonly class UserTimezone implements ChartTimezone
{
    public function __construct(private Security $security, private ConfiguredChartTimezone $default) {}

    public function zone(): DateTimeZone
    {
        $user = $this->security->getUser();

        return $user instanceof User && $user->timezone !== null
            ? new DateTimeZone($user->timezone)
            : $this->default->zone();
    }
}
```

A message handled by a worker on behalf of somebody (an export they asked for) has nobody signed in: to show their
zone there, the class of yours reads it from what the message carried (a service the handler sets), not from
`Security`.

JavaScript functions can't be written in JSON. Name them on the server and register them in the browser:

```php
'ticks' => ['callback' => 'formatter(currency)']
```

```js
registerChartFormatter('currency', () => (value) => ...);
```

## Layouts

| Storage | |
| --- | --- |
| `doctrine` (default with ORM) | the table `crud_dashboard_layout`; add it with `doctrine:migrations:diff`. Until the table exists, everybody sees the default layout and saving is refused with a message |
| `cache` | `cache.app` |
| a service id | your own `DashboardLayouts` |

- **`DashboardPolicy`** decides who may do what. The default, `RoleDashboardPolicy`, lets every signed-in user arrange
  their own layout and `share_role` store it for everybody. Alias it for team defaults (`fallbackOwners()`) or for
  dashboards nobody may rearrange (`mayEdit()`).
- **`DashboardKey`** keeps layouts apart: by panel and URL parameters (`admin?shop=5`) by default; alias it for
  tenants or teams.
- **A widget hidden for a while keeps its place.** When a layout is saved without a widget that a filter, role or flag
  hid, that widget's position and settings are kept.
- **Events:** `DashboardLayoutSaved` and `DashboardLayoutShared` are dispatched.

The grid accepts `data-dashboard-grid-*-value` attributes (`columns`, `cell-height`, `mobile-breakpoint`,
`save-delay`). A listener of `dashboard-grid:options` can change any other gridstack option.
