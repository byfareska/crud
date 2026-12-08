# Texts

Texts are ICU MessageFormat, in two translation domains:

| Domain | What | Where you write it |
| --- | --- | --- |
| `byfareska_crud` | the bundle's own texts: `ui.*`, `panel.*`, `file.*` and the `crud.*` of no resource (`crud.action.edit`, `crud.toast.updated`, `crud.error.taken`). Translated into 25 languages | only to override one: `translations/byfareska_crud+intl-icu.<locale>.yaml` |
| `messages` | your texts: those of your resources (`crud.<name>.*`), sections of the menu, labels you give in attributes and configuration, keys of your own | `translations/messages+intl-icu.<locale>.yaml`, as usual |

## Overriding a text of the bundle

Write its key in a file of the bundle's domain. Only the keys you write change; the rest stay the bundle's.

```yaml
# translations/byfareska_crud+intl-icu.en.yaml
ui:
    pagination:
        previous_tip: 'Previous page (PageUp)'
crud:
    toast:
        updated: 'Saved'
```

The name of the file matters: `<domain>+intl-icu.<locale>.yaml` holds ICU messages, as the bundle's do (plurals,
`{count, number}`); `byfareska_crud.<locale>.yaml`, without `+intl-icu`, overrides as well, but its texts are not
formatted by ICU. A key of the bundle written in `messages` overrides nothing.

The bundle's files are loaded before every other translation file, so any file of the same domain wins over them:
your application's, and one of a bundle registered before CrudBundle (a module of a modular application).

## Keys of a resource

These are yours, in `messages`:

| Key | Used for | Fallback when missing |
| --- | --- | --- |
| `crud.<name>.title` | the list, the menu, page titles | the name in plural, humanized: `product` → "Products" |
| `crud.<name>.new`, `.edit` | the add and edit pages | "New product", "Edit product" |
| `crud.<name>.field.<field>.name` | column headings, form labels, details | the field humanized: `createdAt` → "Created at" |
| `crud.<name>.field.<field>.help` | form help | none |
| `crud.<name>.layout.<group>.name` | tabs and fieldsets | the group humanized |
| `crud.<name>.palette.keywords` | command palette search | none |
| `crud.<name>.action.<action>` | buttons of record actions and pages | the action humanized |
| `crud.<name>.bulk.<action>` | bulk action buttons | the action humanized |
| `crud.<name>.toast.created`, `.updated`, `.deleted` | replace the bundle's toasts; get `{id}` and the saved plain values: `'Invoice {number} issued'` | the bundle's toast, `crud.toast.*` of `byfareska_crud` |

A missing translation is shown as readable text, never as the raw key. The fallbacks are a catalogue the bundle
builds from the names of your resources (`CrudDefaultTexts`), in `messages`. It is loaded before every translation
file, so any translation of yours wins. It exists in the default locale and in English, which other locales fall back
to.

`ResourceFieldNames` services add the fields a driver knows. The Doctrine driver adds every mapped field and relation,
so the labels of a guessed form are covered too. Help texts, toasts and palette keywords have no fallback.

A menu section (`section:`) may be either a translation key or plain text. A key with no translation is shown by
its last segment, humanized (`app.nav.catalog` → "Catalog"). Board and panel labels (`label:` in the configuration)
have no fallback: use plain text or translate them.

A resource can't be named like one of the bundle's text groups (`action`, `filter`, `toast`, …, see
`AsCrud::RESERVED_NAMES`), because its texts would collide with the bundle's.

## Keys either may give

Some labels come from the bundle or from you: those of actions and buttons, of widgets, their settings and
categories, sections and links of the menu, entries of the command palette, panels, confirmation questions
(`DeleteAction::$message`) and refusals (`CrudFailure::$translationKey`, `FileRefused`, `WidgetSettingRefused`).
They are translated in `byfareska_crud` when it has the key, else in `messages`: `panel.nav.section.main` is the
bundle's, `app.nav.catalog` yours.

In a template of a theme:

```twig
{{ 'ui.action.save'|trans({}, 'byfareska_crud') }}   {# a text of the bundle #}
{{ crud.key('title')|trans }}                         {# a text of a resource, in messages #}
{{ widget.title|crud_trans }}                         {# a key of either #}
```

In PHP, `CrudText::translate($translator, $key, $parameters)`, or `new CrudText($key)` where a
`TranslatableInterface` is taken (the label of a choice). `CrudText::DOMAIN` is the name of the bundle's domain.

## Dates

A date in a translation (`'{at, date, medium}, {at, time, short}'`) is formatted by ICU in the default zone of PHP,
whatever zone the date has. The values of type `date` and `day`, and the date `time_ago` gives a week and more later,
are handed to it through a `WallClock`, so that they show the time of the zone the panel shows times in
(`ChartTimezone`: `byfareska_crud.timezone`, else the zone of Twig, or yours - see
[dashboards.md](dashboards.md#time-zone)). In a template of yours:

```twig
{{ 'app.order.paid_at'|trans({at: order.paidAt|crud_wall_clock}) }}
{{ login.createdAt|time_ago }}
```

`byfareska_crud.wall_clock` chooses how:

| Value | |
| --- | --- |
| `shift` (default) | the time of the zone of the panel, as a moment of the default zone of PHP: ICU as PHP has it shows that time |
| `zone_aware` | the same moment, in the zone of the panel: for an application whose message formatter formats in the zone shown already (a decorator of `translator.formatter.default`). `shift` would move such a date twice |

Alias `WallClock` to a class of yours for another rule. A day (`'2026-10-19'`, no time) stays that day in both.

## Outside of a request

A worker, a command, an e-mail have no request, so no language of the one asking: the bundle's texts and those of the
resources are in `framework.default_locale` there - the toasts, the labels of a template of the bundle drawn into an
e-mail, the names of the columns of an export a job writes, the dates of `crud_wall_clock`. The bundle has no locale
of its own to set: run the work within the language of the one it is for, with Symfony's `LocaleSwitcher`, which sets
the translator, the locale of `intl` and the `_locale` of the router's context (a prefix `/{_locale}/admin` of a link
of `RecordUrls`) and puts them back after:

```php
public function __invoke(ExportOrders $message): void
{
    $this->localeSwitcher->runWithLocale($message->locale ?? $this->defaultLocale, function () use ($message): void {
        // the headings, the values and the e-mail in the language of the one who asked
    });
}
```

A bulk action sent to a queue carries what its job needs of the page it was chosen on: the `BulkSelection`'s
`parameters` (`PageParameters::within()`), `actor`, and `locale`, the language of the one who chose the records.
`byfareska:crud:command-palette:index` writes the entries of the palette in each language of `command_palette.locales`
by itself. The zone of the times is `byfareska_crud.timezone` there (see [dashboards.md](dashboards.md#time-zone)).

## Refusals

What is refused (a validation error, a guard, a database constraint) is shown by the `FailureMessage` service with a
translation key, `crud.error.*` of the bundle by default. Pass your own key, in `messages`, in
`new CrudFailure(409, translationKey: 'app.paid')`.
