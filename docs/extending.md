# Extending

The bundle is built from services behind interfaces. You can replace any of them by aliasing the interface to a
class of yours, or change part of one with `#[AsDecorator(...)]`.

## Services to replace or decorate

| Interface | Decides |
| --- | --- |
| `CrudReturn` | where a record's pages lead: "back", after save, after delete - given the list the record was opened from (`?ListState $list`, see [resources.md](resources.md#back-to-the-list-as-it-was-left)) |
| `CrudAccess` | whether a resource, an operation or a page is available to the user (one extra rule everywhere: a licence, a tenant) |
| `RecordDeletion` | how a record is deleted (around it: an archive, a soft delete) |
| `FailureMessage` | the text of a refusal |
| `PageSizes` | page sizes and the default (e.g. the user's last choice) |
| `RecordTransaction` | what a save or delete runs in |
| `CrudRecords` | how a record is read for pages, the preview and guards |
| `CrudPages` | what happens when any page of a resource opens |
| `ListDefaults` | the filters and order a list starts with |
| `DoctrineEntityFactory`, `DoctrinePersister` | how the Doctrine driver creates, saves and deletes entities |
| `DoctrineSearch`, `DoctrineTextMatch`, `DoctrineFilterGuesser`, `DoctrineIdCodec`, `DoctrineExceptionMapper` | see [doctrine.md](doctrine.md) |
| `RelationChoiceLabel` | how a related entity is named |
| `RelationFormField`, `RelationFilterField` | whether relations of guessed forms and of filters are choices or fields to search in (automatic with `symfony/ux-autocomplete`) |
| `Actor`, `UserIdMapper`, `PanelAccount`, `IdMapper` | see [panels.md](panels.md) |
| `ThemeSelector` | which theme a page uses |
| `PaletteSearch`, `PaletteRanker` | see [command-palette.md](command-palette.md) |
| `DashboardLayouts`, `DashboardPolicy`, `DashboardKey`, `DashboardContext` | see [dashboards.md](dashboards.md) |
| `ChartTimezone` | the zone the panel shows times in: `byfareska_crud.timezone`, else Twig's (see [dashboards.md](dashboards.md#time-zone)) |
| `DayBucket` | see [dashboards.md](dashboards.md#charts) |
| `SignedScopeResolver` | the panel whose URLs a signed file gets outside of a panel (see [files.md](files.md#outside-of-a-panel)) |
| `RecordScopeResolver` | the panel of a link to a record in resources of several panels, outside of a panel (see [panels.md](panels.md#outside-of-a-panel)) |
| `WallClock` | how a date reaches a translation that formats it, in the zone of the panel (see [texts.md](texts.md#dates)) |

## Resources declared in code

Attribute arguments must be constants. Anything that depends on more goes through autoconfigured services:

| Service | |
| --- | --- |
| `CrudResourceProvider` | `resources()` yields `AsCrud` objects (one per report in a config file, those of enabled modules). Routes are built from them and cached: the class is watched in debug, but what it reads needs `cache:clear` |
| `CrudAdditionsProvider` | `pages()`, `formSections()`, `detailsSections()` |
| `CrudDefinitionExtension` | changes a resource for the current request |
| `DashboardWidgetExtension` | changes the widgets of the dashboards, the bundle's included (see [dashboards.md](dashboards.md#changing-a-widget)) |

```php
final readonly class TaskNumberForAdmins implements CrudDefinitionExtension
{
    public function __construct(private Actor $actor) {}

    public function resource(): string { return 'task'; }   // or CrudDefinitionExtension::EVERY

    public function extend(AsCrud $crud): AsCrud
    {
        return $this->actor->isGranted('ROLE_ADMIN')
            ? $crud->with(columns: [$crud->column('id'), ...$crud->columns])
            : $crud;
    }
}
```

- `with()` accepts the attribute's arguments except those routes are built from (`name`, `path`, `scope`, `own`,
  `listedIn`) and `role`; see `AsCrud::CHANGEABLE`.
- To keep a property from someone, hide it: `$crud->hiding('margin')` takes it out of the list, the details, the
  guessed form, search, sorting, filters and the palette, and keeps hidden what was hidden. Removing its column only
  changes the list. `$crud->showing('margin')` shows a declared hidden property to those who may see it.
  `with(hidden: [...])` replaces the whole list: what it leaves out is shown again. See
  [resources.md](resources.md#hidden-properties).
- `$crud->refusing(CrudOperation::Delete)` takes an operation away for the request. A later extension can't give it
  back.
- The source can change only within the same class, entity, driver and operations:
  `$crud->with(source: $crud->source->with(filters: [...]))`.

`CrudRegistry::get()` and `all()` return resources as they are in the current request; `declared()` returns them as
declared.

## Live components of your own

`#[AsCrud(listComponent: 'App:ProductList')]` and `formComponent:` let you draw a resource's list or form with your own
live component, extending `CrudList` / `CrudForm` and using its template:

```php
#[AsLiveComponent('App:ProductList', template: CrudList::TEMPLATE)]
final class ProductList extends CrudList
{
    #[LiveAction]
    public function toggleActive(#[LiveArg] string $id, RecordChanges $changes, ProductRepository $products): void
    {
        $crud = $this->getDefinition();   // checks who may see the list
        if (!$this->isInList($id)) {      // a list with fixedFilters: one of its records
            return;
        }
        // In a transaction, the record read in its scopes (404), its guards asked: never $products->find($id) alone.
        $changes->change($crud, $id, 'toggle', fn (RecordView $record) => $products->find($id)?->toggle());
    }
}
```

Its template may extend the theme's and change one block (see [panels.md](panels.md#themes)): a part of the list
(`list_search`, `list_sort_button`, `list_primary_link`, `list_preview_footer`...) without the rest of it. The panel
around its rows and its preview drawer take the attributes `card:*` and `preview:*` of the component (the title row of
a form `head:*`), its look the class tokens of the theme (`crud_class()`, [panels.md](panels.md#class-tokens)), its
keys the shortcuts of `byfareska_crud.keyboard` (`crud_hotkey()`, `crud_shortcut()`,
[panels.md](panels.md#keyboard)). The pages give the component more attributes of a theme's choice -
`list_attributes`, `form_attributes` and `head_attributes`, set in a template extending `crud/list.html.twig` or
`crud/form.html.twig`.

The `id` of a live action is whatever the browser sends: unlike the props, live action arguments aren't signed. Look
the record up through `RecordChanges` (or `CrudRecords::read()`), which keep to the scopes of the resource and ask its
guards, not by the id alone.

Don't override the constructor, because the bundle adds what it needs to it. Take services as arguments of live
actions, or through a `#[Required]` setter for what the template reads.

A component of your own that is drawn on a panel page should know its panel: implement `ScopedComponent`, or use
`DashboardWidgetProps` in a widget.
