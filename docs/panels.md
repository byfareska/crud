# Panels and themes

## Panels

A panel (a "scope") is a group of resources with its own route prefix, menu, dashboard, theme, role and command
palette. Every resource belongs to one panel (`scope:`, `panel` by default). Each panel is imported once:

```yaml
# config/routes/byfareska_crud.yaml
crud_panel:
    resource: panel
    type: byfareska_crud

crud_admin:
    resource: admin
    type: byfareska_crud
    prefix: /admin
    trailing_slash_on_root: false
```

```yaml
# config/packages/byfareska_crud.yaml
byfareska_crud:
    scopes:
        admin: { icon: shield-lock, role: ROLE_ADMIN }
```

`/` of a panel is its dashboard. With `dashboard: false` it redirects to the first resource in its menu. The brand
and the panel switch lead there.

The live components of a panel are served under its prefix (`/admin/_crud/...`), and only there: the list, the
form, the dashboard widgets, the palette of `admin` are refused (403) under the prefix of another panel and at
LiveComponent's own `/_components/...`. So a panel behind a firewall of its own is complete, and `access_control` on
its prefix covers its live requests as it covers its pages: an admin panel on `^/admin` and a partner portal on
`^/partner` can have different user classes.

- A live component of yours is bound to a panel when it implements `ScopedComponent` (or uses
  `DashboardWidgetProps`): it is then served only under the prefix of the panel `panelScope()` names. Any other is
  served wherever it is asked for, under any prefix and at `/_components/...`, so it checks access itself. Its
  `onUpdated` hooks and `#[PostHydrate]` methods run before the check: don't change anything there that needs the
  panel.
- A page of yours outside the prefix (`#[MapCrud]`) that draws a component of a panel sends its live requests under
  the panel's prefix. When the prefix has parameters (`/{shop}/admin`), give the route of the page the same
  parameters and the default `_scope: admin`, or its components can't be addressed.
- A panel whose routes aren't imported with `type: byfareska_crud` has no live route: its components are served at
  `/_components/...`, outside any prefix.

### Frames

Every response of a panel's routes (pages, live requests, files) is sent with `X-Frame-Options: SAMEORIGIN`, so a
page of another site can't show the panel in an invisible frame and have its buttons ("delete", "approve") clicked
unseen. `frame_options: DENY` forbids frames of your own site too; `frame_options: false` sends nothing. A response
that already has an `X-Frame-Options`, or a `Content-Security-Policy` with `frame-ancestors` (set by your listener or
by NelmioSecurityBundle), keeps its own. Your own pages outside the panel's routes - the sign-in page among them - get
nothing from the bundle.

### Requests from other sites

The forms of the panel have no CSRF token. A save, a delete, an action, a file upload or a change to a dashboard
needs the `X-Requested-With` header, which the panel's scripts send and a page of another origin can't send without
a CORS preflight. Don't let other origins send that header with credentials in your CORS configuration (e.g.
`nelmio_cors` on `^/`). On top of that, the panel's live route, its file upload and the dashboard's changes refuse
(403) a request whose `Sec-Fetch-Site` header says it comes from another origin: `cross-site`, `same-site` (another
subdomain) or `none`. Requests without the header (older browsers, other clients) depend on `X-Requested-With`
alone. The live route accepts only `GET` and `POST` (`HEAD` gets 405), needs `X-Requested-With` (400; LiveComponent
itself asks for it only since 2.36 / 3.1) and refuses child components whose tag isn't an element name. Components
served at `/_components/...` don't get these checks: there, use LiveComponent 2.36+ or 3.1+, which fix the CSRF, the
props checksum and the child tags.

### Parameters in the prefix

`prefix: /{shop}/admin` gives one panel per shop (name the parameter like none of the bundle's, see
[configuration](configuration.md#route-import)). The bundle passes the parameters on (`PageParameters`) to every
URL generated on the page and in live requests: row links, "back", the page after a save. Whether the signed-in
user may see that shop is for your application to check, with a `DoctrineScope`, a guard or a `ScopeExtension` - or
with `access_control`, a voter or a listener on the route attribute `shop`: in a live request (`/acme/admin/_crud/...`)
the parameters of the prefix are those of the address asked for, never those of the page the browser says it comes
from (`X-Live-Url`), which only adds the parameters of the page's own path (`/categories/{category}/products`).

A `ScopeExtension` changes a panel for the request, for example `$scope->with(brand: $shop->name)`, a theme per
tenant or a role behind a feature flag. It can't change the panel's name or whether it has a dashboard.

### Outside of a panel

A notification, an e-mail, a message handled by a worker, a command: no page of a panel is asked for. A link to a
record there is made by `RecordUrls`, or `crud_record_url()` in a template:

```php
$this->recordUrls->url('order', $order->id);              // https://shop.example.com/admin/orders/7
$this->recordUrls->url('order', $order->id, 'edit');      // "show", "edit", "list", "new", a page of #[AsCrudPage]
$this->recordUrls->url(['order', 'my_order'], $order->id); // a record in two panels: see below
```

```twig
<a href="{{ crud_record_url('order', order.id) }}">{{ order.number }}</a>
```

A resource is in one panel, and the routes of its pages (`crud_order_show`) are under that panel's prefix and on its
host: the link to one resource needs no choice. When the same records are resources of several panels - the orders
in `admin` for the staff, in the customers' `portal` as `my_order` - name them all: on a page of one of those panels
its own is taken, elsewhere the one of `byfareska_crud.default_scope`, else the first. To choose by anything else -
the panel of the one the e-mail goes to, by their roles - alias `RecordScopeResolver` (`scopeOf(list<AsCrud>):
?string`) to a class of yours.

The URLs are absolute (`absolute: false` for a path). Outside of a request their scheme and host come from the
router's context: set `framework.router.default_uri` (`https://shop.example.com/`), or they point to
`http://localhost/` - unless the route import of the panel has a `host` of its own. The parameters of the prefix
(`/{shop}/portal`) are those `PageParameters` holds - a job runs within those it carried, `PageParameters::within()`
- or given in `parameters`. The language is the translator's: run the work within the one of the
recipient, `LocaleSwitcher::runWithLocale()` (see [texts.md](texts.md#outside-of-a-request)).

`default_scope` is also the panel `Scopes::current()` gives there - the theme and the brand of a template of the
bundle drawn into an e-mail - and the one of the signed URLs of files ([files.md](files.md#outside-of-a-panel)).

## The menu

The menu is made of:

- resources with a `section`;
- the dashboards;
- items added by `NavigationSource` services (`NavigationItem`: a route or `url:`, `target`, `badge`, `parent` for
  nesting, `attributes`).

A `NavigationExtension` changes the whole menu for the request: hide items, reorder them, add badges.

A component with `#[AsTopbarWidget(priority: 10)]` goes into the top bar. A `TopbarWidgetSource` adds widgets known
only at run time.

## The signed-in user

| Service | Default | Alias it to |
| --- | --- | --- |
| `Actor` | reads Symfony Security; without it nobody is signed in and no role is granted | a different source of roles |
| `UserIdMapper` | `getId()` of the user, else its identifier | `'customer:' . $user->getId()` when two user classes share ids |
| `PanelAccount` | name, picture, identifier, the firewall's logout (with its CSRF token), the way back from `switch_user` | single sign-on logouts, a name or a picture read elsewhere |
| `IdMapper` | ids as in JSON | ids of a kind of your own |

A `role` that nobody can check (no SecurityBundle) means nobody, not everybody.

The menu calls the user by `name()`: `__toString()` of the user, else their identifier. Their picture is
`avatarUrl()`: the property of the user `account.avatar` names (`avatar` by default: `getAvatar()`, `$avatar`...),
either an address (`/images/ann.png`, `https://...`) or a reference to a file of [files](files.md)
(`public://ab/cd/x7k2.jpg`), shown at the URL of its `thumbnail`. Without one the menu shows their initials.

```yaml
byfareska_crud:
    account:
        avatar: profile.photo    # a path of PropertyAccess; ~ = no picture
```

For a name or a picture from elsewhere (a profile service, Gravatar), decorate the account and change only that:

```php
#[AsDecorator(PanelAccount::class)]
final readonly class ProfileAccount implements PanelAccount
{
    public function __construct(#[AutowireDecorated] private PanelAccount $inner, private Profiles $profiles) {}

    public function avatarUrl(): ?string
    {
        return $this->profiles->photoOf($this->inner->identifier());
    }

    public function name(): ?string { return $this->inner->name(); }
    // user(), identifier(), logoutUrl(), impersonationExitUrl(): $this->inner's
}
```

The user menu signs out with a POST to `logoutUrl()` without its query: every parameter of the query (the CSRF token
of the firewall's `logout`) is a hidden field, where a double-submit CSRF script finds it. A theme of your own does
the same with `crud_form_target(url)`:

```twig
{% set logout = crud_form_target(panel_account().logoutUrl) %}
<form method="post" action="{{ logout.action }}">
    {% for field in logout.fields %}<input type="hidden" name="{{ field.name }}" value="{{ field.value }}">{% endfor %}
    <button type="submit">{{ 'panel.user_menu.logout'|trans({}, 'byfareska_crud') }}</button>
</form>
```

## Themes

| Theme | |
| --- | --- |
| `daisyui` (default) | Tailwind CSS 4 + daisyUI 5. `<dialog class="modal">`, `<details>` menus, a colour theme picker |
| `tailwind` | Tailwind CSS 4. Native `<dialog>` and `<details>`, dark mode via `dark:` |
| `bootstrap5` | Bootstrap 5.3. Modal, offcanvas, dropdown; light and dark via `data-bs-theme` |

Templates are requested as `@CrudTheme/...` and resolved in the current theme, then its parent. A theme of your own is
a directory containing **only the templates it changes**:

```yaml
byfareska_crud:
    theme: acme
    themes:
        acme: { path: '%kernel.project_dir%/templates/crud_theme', parent: daisyui }
```

```twig
{# templates/crud_theme/components/Crud/List.html.twig #}
{% extends '@CrudTheme.daisyui/components/Crud/List.html.twig' %}
{% block list_footer %}{{ parent() }}<p class="text-sm">…</p>{% endblock %}
```

`@CrudTheme.<name>/...` always refers to that theme. `crud_theme()` tells a template which theme is in use, and
`Themes::use()` switches it for the rest of the request. To choose the theme differently (per user, say), alias
`ThemeSelector`.

| Template | Blocks |
| --- | --- |
| `components/Crud/List.html.twig` | `list_toolbar` (`list_search`: one search field, `list_clear_filters`), `list_filters`, `list_above_rows`, `list_bulk_bar`, `list_table` (`list_columns`, `list_sort_button`, `list_row`, `list_cell`, `list_primary_link`: the way to the record from its first cell, `list_row_actions`, `list_empty`), `list_footer`, `list_preview` (`list_preview_placeholder`, `list_preview_footer`, `list_preview_close`) |
| `components/Crud/Form.html.twig` | `form_head`, `form_actions`, `form_fillers`, `form_fields` |
| `crud/list.html.twig` | `list_actions`: the buttons next to the title (what the resource adds, its pages, "new") |
| `crud/record.html.twig` | `record_actions`, `record_content` |
| `crud/show.html.twig` | `record_actions`, `record_content` (`show_card`: the panel of the details, given `record_layout`) |
| `components/Panel/Sidebar.html.twig` | `sidebar_brand`, `sidebar_sections`, `sidebar_footer` |
| `components/Panel/Topbar.html.twig` | `brand` (empty in tailwind and daisyui), `start`, `palette_trigger` (bootstrap5 also `palette_trigger_small`), `actions`, `menu_toggle` |
| `panel/dashboard.html.twig` | `dashboard_head`, `dashboard_filters`, `dashboard_actions`, `dashboard_grid` (`dashboard_item`: a widget on the grid, given `placement` and `title`; `dashboard_item_controls`: its buttons in edit mode), `dashboard_empty` |
| `panel/layout.html.twig` | `page_title`, `shell` (`shell_topbar`, `shell_sidebar`, `shell_main`: `main_class`, `content`, `footer`), `panel_overlays`, `topbar_start`, `topbar_actions`, `user_menu_items` |
| `panel/base.html.twig` | `theme_script`, `assets`, `body_class`; values: `theme_default`, `theme_script_extra`, `theme_storage_key`, `theme_script_attributes`, `theme_dark_schemes` |

Some say what they are only through variables a template extending the page sets at its top, as `heading` of
`crud/record.html.twig`:

| Variable | Of | |
| --- | --- | --- |
| `list_attributes` | `crud/list.html.twig` | more attributes of the list component: its props, `card:*`, `preview:*`, a controller |
| `form_attributes` | `crud/form.html.twig` | the same of the form component (`card:*`) |
| `head_attributes` | `crud/list.html.twig`, `crud/form.html.twig`, `crud/record.html.twig` and the pages extending it | attributes of the title row (Ui:PageHead), or a prop of it: `breadcrumbs: false` (bootstrap5) draws no breadcrumb |
| `shell_attributes` | `panel/layout.html.twig` | attributes of the wrapper of the page (`class` is added to the theme's), for a controller of the whole page |
| `clear_filters_idle` | `components/Crud/List.html.twig` | the attributes of "clear filters" while no filter is in use: `{hidden: true, disabled: true}`; `{disabled: true}` keeps it in view |
| `previewBar`, `previewMenu` | `list_preview_footer` | the actions of the preview as buttons (all of them, the main one last) and in a menu (none); set them before `parent()` |

```twig
{# templates/crud_theme/crud/list.html.twig #}
{% extends '@CrudTheme.bootstrap5/crud/list.html.twig' %}
{% set list_attributes = {'data-controller': 'row-keys', 'card:class': 'glass'} %}
{% set head_attributes = {'data-focus-zone': 'a, button', breadcrumbs: false} %}
{% block list_actions %}{{ parent() }}<a class="btn btn-sm" href="…">Export</a>{% endblock %}
```

```twig
{# templates/crud_theme/components/Crud/List.html.twig: in the preview only the details and the main one as buttons #}
{% extends '@CrudTheme.bootstrap5/components/Crud/List.html.twig' %}
{% block list_preview_footer %}
    {% set previewMenu = previewBar|filter(action => not (action.primary or action.name == 'details')) %}
    {% set previewBar = previewBar|filter(action => action.primary or action.name == 'details') %}
    {{ parent() }}
{% endblock %}
```

`theme_default` of `panel/base.html.twig` is the colour scheme before any choice: `system` (light or dark as the
system is), or one of them (`dark`); `theme_script_extra` is more script run before the first paint, after the scheme
is set (`theme` its name).

The bundle's components (`Ui:*`, `Crud:*`, `Panel:*`) are resolved before the application's templates, so a component
of yours with the same name (`templates/components/Ui/Modal.html.twig`) would never render. The container refuses
to build and names it.

A layout of your own extends `@CrudTheme/panel/layout.html.twig` and changes its `shell` (or a part of it): the
command palette, the toast, the confirm dialog, the media library and the session toasts stay in `panel_overlays`,
whatever the bundle adds there later. One extending `@CrudTheme/panel/base.html.twig` instead must include
`<twig:Panel:CommandPaletteModal />`, `<twig:Ui:Toast id="panel-toast" data-turbo-permanent />` and
`<twig:Ui:ConfirmDialog />`, plus the session toasts (`app.flashes('toast')`).

Templates that use the `Ui:*` components (`Ui:Widget`, `Ui:PageHead`…) look right in every theme.

### Class tokens

The classes the bundle's templates share - a button, the panel of a list, what fades while it loads - are tokens of the
theme, `crud_class('button.primary')` in a template, `crud_class('button.secondary', 'ms-auto')` with classes of its
own. A theme of yours changes some of them and keeps the rest of its parent's, without overriding a template:

```yaml
byfareska_crud:
    themes:
        acme:
            path: '%kernel.project_dir%/templates/crud_theme'
            parent: bootstrap5
            classes:
                button.primary: 'btn btn-accent'
                button.secondary: 'btn btn-glass'
                card: 'panel glass'
                loading: ''               # nothing fades; style [data-crud-loading] instead
```

The bundle's are in `templates/<theme>/classes.php` (in the `@source` of the Tailwind themes); with Tailwind, add the
file holding yours to `@source` too. A token a theme names that its parents do not have is its own, for its own
templates. A token no theme has is an error.

| Token | Where |
| --- | --- |
| `button`, `button.outline` | a button of a record (`crud/actions.html.twig` `action_bar`), filled or outlined; its tone is added |
| `button.primary`, `button.primary_outline` | save, and the other ways to save (Crud:Form); "done" on the dashboard |
| `button.secondary` | the way back, the pages of a resource, closing the preview, the dashboard's menu |
| `button.success` | "new" |
| `button.icon` | a button of only an icon: the actions of a row (`action_row`, its tone added) and their menu |
| `button.menu_item` | an item of a menu (`action_menu`, the dashboard's) |
| `button.close` | the close button of a drawer (Ui:Offcanvas) |
| `drawer` | what sizes a drawer (Ui:Offcanvas, the preview of a list): `w-full max-w-md` in tailwind and daisyui, none in bootstrap5 (`--bs-offcanvas-width`); its `width` wins |
| `card`, `card.body` | the panel of a list, a form, the details of a record, and its padding |
| `toolbar`, `toolbar.button` | the head of a list, and its "clear filters" |
| `toolbar.toggle`, `toolbar.toggle.open`, `toolbar.toggle.closed` | the button of the filters, and what it gets while they are open or closed |
| `badge`, `search` | the count of the active filters, the search field |
| `sort`, `sort.active` | the heading of a column to sort by, and of the one sorted by |
| `loading`, `loading.preview` | what fades while the rows or the library load, and the preview of a record |
| `pagination`, `pagination.link`, `pagination.current` | the pager (Ui:Pagination) |
| `shortcut` | the hint of a keyboard shortcut (Ui:Shortcut), shown from `md` up |

`crud_loading()` writes the `data-loading` of what is about to change: the classes of `loading` (or of the token it is
given) and the attribute `data-crud-loading`, while a request is under way - `crud_loading('delay|action(save)')`.

### Hooks

What a stylesheet, a test or a theme of yours finds the parts of the panel by, the same in every theme:

| | |
| --- | --- |
| `crud-list`, `crud-form`, `crud-details`, `crud-show`, `crud-preview` | the list, the form, the details, their panel on the details page, the preview drawer |
| `crud-detail` | a value of the details, `<dl class="crud-detail" data-field="<field>">` |
| `crud-filler`, `crud-tabs`, `crud-tab-list`, `crud-page-head`, `crud-widget`, `crud-empty` | a filler of a form, the tabs and their bar, the head of a page (Ui:PageHead), a widget (Ui:Widget), Ui:EmptyState |
| `data-field="<field>"` | a cell and the heading of its column in a list, a value of the details |
| `data-crud-part="actions"` | the column of the actions of a list |
| `data-crud-part="page-previous"`, `"page-next"` | the arrows of the pager (Ui:Pagination) |
| `crud-shortcut` | the hint of a keyboard shortcut (Ui:Shortcut); `crud-shortcut-apple` / `crud-shortcut-other` its ⌘ and Ctrl |
| `data-crud-loading` | what is about to change, while a request is under way |
| `data-crud-return`, `data-crud-return-of` | on the root of a list kept in the address: its state as `?return=` carries it, and its resource - what the links of the page outside it read when followed (`return-link` controller, see [resources.md](resources.md#back-to-the-list-as-it-was-left)) |
| `data-widget="<key>"` | a widget on the grid of a dashboard |
| `crud-resize-handle`, `data-edge` | the edge of a resizable panel (Ui:ResizeHandle), and the side of the panel it lies on; `crud-resize-handle-beside` when it stands next to the panel |
| `--crud-width-<name>`, `data-crud-resizing` | on `<html>`: the width of a resizable panel, and the attribute while an edge is dragged |
| `data-tone`, `data-appearance`, `--crud-widget-accent` | the hints of a widget's card (Ui:Widget), and the colour of its icon when a stylesheet sets it (see [dashboards.md](dashboards.md#how-a-widget-is-drawn)) |

The attributes `card:*` of Crud:List and Crud:Form go to the panel around the rows or the fields, the attributes
`preview:*` of Crud:List to its preview drawer, `head:*` of Crud:Form to its title row (Ui:PageHead); the classes are
added to the theme's:

```twig
{{ component('Crud:List', {resource: 'product', 'card:class': 'my-card', 'preview:data-resize': 'preview'}) }}
```

A text of the bundle in a template of yours names its domain, `{{ 'ui.action.save'|trans({}, 'byfareska_crud') }}`; a
label that may be the bundle's or yours is `|crud_trans` (see [texts.md](texts.md#keys-either-may-give)).

### Keyboard

With `byfareska_crud.keyboard` enabled (see [configuration.md](configuration.md#keyboard-keyboard)) the templates of
every theme draw its shortcuts; disabled, they draw the same HTML as without it. A template of yours does the same
with:

| Function | |
| --- | --- |
| `crud_hotkey(shortcut, attributes)` | the attributes given, plus those of the `hotkey` controller: `data-controller` (added to), `data-hotkey-key-value`, `aria-keyshortcuts`; the key clicks the element, focuses a field, opens and closes a dialog |
| `crud_shortcut(shortcut, attributes)` | its hint, `Ui:Shortcut`, hidden from assistive technologies; nothing when it is off |
| `crud_keys(shortcut)` | the `KeyShortcut`, or null: `keys`, `aria()`, `key()`, `mod()`, `label()` (plain text, for a tooltip) |
| `crud_row_key(button)` | `data-row-key` and `aria-keyshortcuts` of an action of a row, while `rows` is on |
| `crud_focus_zone(entry, items)` | `data-focus-zone` (selectors where the focus goes into the part, the first that finds something) and `data-focus-zone-items` (what ↑ / ↓ walk), while `zones` is on |
| `crud_keyboard(part)` | whether the layer is on, or a part of it: `tab_digits`, `rows`, `zones` |

A shortcut is the name of one (`'save'`, or one of yours in `keyboard.shortcuts`) or an action of a record
(`ActionButton`: its own `key`, else that of its name in `keyboard.actions`).

```twig
<a href="{{ path('app_export') }}"{{ crud_attrs(crud_hotkey('export')) }}>Export{{ crud_shortcut('export') }}</a>
<twig:Ui:Shortcut key="K" />                 {# ⌘K / Ctrl K #}
<twig:Ui:Shortcut key="Esc" :mod="false" />
```

`Ui:Shortcut` shows ⌘ on Apple devices and Ctrl elsewhere: the script before the first paint
(`panel/base.html.twig`) sets `data-platform="apple"` on `<html>`, and the theme's stylesheet
(`assets/styles/panel.<theme>.css`) hides the other one. Where the bundle uses them:

| Template | |
| --- | --- |
| `components/Crud/Form.html.twig` | `save` on the save button, `back` on the way out |
| `crud/list.html.twig`, `crud/show.html.twig`, `crud/record.html.twig` | `new`, `back` |
| `components/Crud/List.html.twig` | `search` on the first search field, `clear_filters`; with `rows` the root has the `row-keys` controller, the rows `tabindex="-1"`, `list_primary_link` `data-row-key="enter"`; with `zones` the list is a zone |
| `crud/actions.html.twig` | `crud_row_key()` in `action_row` and `action_menu` (with the hint), `crud_hotkey()` in `action_bar` |
| `crud/layout.html.twig` | `layout_tabs`: `data-tabs-digits-value`, `aria-keyshortcuts` and the hint on the first nine tabs; the tab bar is a zone |
| `components/Ui/Pagination.html.twig` | `page_previous`, `page_next`, said in the tooltips |
| `panel/dashboard.html.twig` | `dashboard_add`, `dashboard_edit`, `dashboard_done` |
| `components/Panel/CommandPaletteModal.html.twig`, `components/Panel/Topbar.html.twig` | `palette` on the dialog, said by its triggers and shown on the wide one |
| `components/Panel/Sidebar.html.twig`, `components/Ui/PageHead.html.twig`, `panel/base.html.twig` | the zones of the menu and the title row; `<body>` has the `focus-zones` controller |

### Widths of drawers and panels

`Ui:Offcanvas` is as wide as its `width` (any CSS length: `40rem`, `min(60ch, 90vw)`), never wider than the screen,
else as the theme's token `drawer` makes it (bootstrap5 32rem, tailwind and daisyui 28rem). The preview of a list
takes it as `preview:width`, from a page of a theme of yours too:

```twig
{# templates/crud_theme/crud/list.html.twig #}
{% extends '@CrudTheme.daisyui/crud/list.html.twig' %}
{% set list_attributes = {'preview:width': '40rem'} %}
```

The menu and the preview drawer get an edge to drag with `byfareska_crud.resizable` (see
[configuration.md](configuration.md#resizable-panels-resizable)); one drawer or menu of a theme of yours with a prop:

| | |
| --- | --- |
| `Ui:Offcanvas` `resize: '<name>'` | its edge facing the page; from 20rem up, `width` at first (`preview:resize` of Crud:List) |
| `Panel:Sidebar` `resizable: true` / `false` | its edge, from `md` (bootstrap5) or `lg` up; null: as the configuration says |
| `Ui:ResizeHandle` `name`, `edge`, `controls` | the edge of a panel of yours: `edge` is `end` or `start`, `controls` the id of the panel (else its parent) |

The edge (`role="separator"`, the `resize` controller) writes the width to `--crud-width-<name>` on `<html>` and
remembers it in the browser (`localStorage` `panel-widths`); the panel's style keeps it inside its limits, and the
width remembered is the one it really took:

```twig
<section id="notes" style="position: relative; width: clamp(14rem, var(--crud-width-notes, 20rem), 40rem)">
    …
    <twig:Ui:ResizeHandle name="notes" controls="notes" />
</section>
```

Its look is `.crud-resize-handle` in the theme's stylesheet (`assets/styles/panel.<theme>.css`): a line in
`--crud-resize-color` on hover and focus, over the edge (inside it in a `<dialog>`).

### Drawers and dialogs

In bootstrap5 Esc closes an open drawer wherever the focus is, as a `<dialog>` of tailwind and daisyui does, while no
dialog or menu is open over it (`data-bs-keyboard="false"` keeps it open); a closing asks `overlay:hide` first, once.
The page under a dialog or a drawer does not scroll, and on iOS it does not jump when a drawer opens.

## Icons

Every icon of the panel is drawn by `crud_icon(name, class, attributes)`, toasts included. By default that is
Bootstrap Icons by name (`<i class="bi bi-box-seam">`). To use another set, point `icon_template` at a Twig template
of yours:

```yaml
byfareska_crud:
    icon_template: crud/icon.html.twig
```

It gets `name` (as written in `icon:` arguments and used by the bundle), `class` (sizes, colours) and `attributes`
(print them with `crud_attrs(attributes)`). Because it is Twig, it can map names, use `asset()` and AssetMapper,
`ux_icon()` of Symfony UX Icons, an SVG sprite, or anything else:

```twig
{# templates/crud/icon.html.twig - Font Awesome #}
{% set map = {'three-dots': 'ellipsis', 'x-lg': 'xmark', 'trash': 'trash-can', 'box-seam': 'box'} %}
<i class="fa-solid fa-{{ map[name] ?? name }}{{ class ? ' ' ~ class }}"{{ crud_attrs(attributes) }} aria-hidden="true"></i>
```

```twig
{# templates/crud/icon.html.twig - images of AssetMapper #}
<img src="{{ asset('icons/' ~ name ~ '.svg') }}" class="size-4{{ class ? ' ' ~ class }}" alt=""{{ crud_attrs(attributes) }} aria-hidden="true">
```

```twig
{# templates/crud/icon.html.twig - Symfony UX Icons #}
{{ ux_icon('bi:' ~ name, {class: 'size-4 ' ~ class}|merge(attributes)) }}
```

Names the bundle uses itself, to map when your set calls them differently: `arrow-counterclockwise`, `arrow-left`,
`arrow-return-left`, `box-arrow-right`, `calendar3`, `check-circle`, `check-lg`, `check2`, `chevron-down`,
`chevron-left`, `chevron-right`, `circle-half`, `clock`, `collection`, `copy`, `exclamation-triangle`, `eye`,
`file-earmark`, `file-earmark-text`, `funnel`, `gear`, `graph-up`, `grid-1x2`, `image`, `info-circle`,
`lightning-charge`, `list`, `magic`, `palette`, `pencil`, `people`, `plus-lg`, `search`, `sticky`, `three-dots`,
`trash`, `upload`, `window`, `x-circle`, `x-lg`. Panels, boards and resources use the names their `icon` gives.

A theme of your own can still replace `crud/icon.html.twig` for that theme alone; `icon_template` wins over it.

The built-in assets keep Bootstrap Icons' stylesheet. The browser downloads its font only for a page that shows one
of its icons, so a page drawn entirely with another set doesn't load it.

Form themes: the panel theme's own form theme comes before the application's `twig.form_themes`, and
`byfareska_crud.form_themes` come after it, so their blocks take precedence.
