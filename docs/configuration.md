# Configuration

You don't need any configuration: a route import and `#[AsCrud]` are enough. This page lists every option with its
default.

```yaml
# config/packages/byfareska_crud.yaml
byfareska_crud:
    name: ~                  # the brand in the menu and the page titles
    assets: auto             # auto | builtin | importmap | reprise | encore | none (see assets.md)
    entries: [app]           # your entries; naming them makes "auto" load them with Reprise, Encore or AssetMapper
                             # (in that order) instead of the panel's own assets. "{theme}" = the page's theme
    theme: daisyui           # daisyui | tailwind | bootstrap5 | one of "themes"; '%env(CRUD_THEME)%' works
    themes: {}               # the application's own themes (see panels.md):
                             # acme: { path: ..., parent: daisyui, classes: { button.primary: 'btn btn-accent' } }
                             # classes: its classes by token over its parent's (panels.md#class-tokens)
    # color_themes: [light, dark, nord]   # the daisyUI colour themes offered in the top bar; default: all 35
    # dark_color_themes: [dark]           # which of them are dark (charts, native controls)
    layout: '@CrudTheme/panel/layout.html.twig'   # what the pages extend
    icon_template: '@CrudTheme/crud/icon.html.twig'  # the Twig template of every icon: another set (see panels.md#icons)
    paths: { new: new, edit: edit, page: page }   # /products/new, /products/7/edit, /products/page/3
    frame_options: SAMEORIGIN   # X-Frame-Options of the panels' responses: SAMEORIGIN | DENY | false (see panels.md)

    preview: true            # a click on a row opens the preview drawer; AsCrud "preview" per resource
    resizable: []            # panels whose edge is dragged: [sidebar, preview] and names of yours (see below)
    per_page: [15, 30, 50, 100]
    default_per_page: ~      # null = the first of per_page
    form:
        save: edit           # where "save" leads: edit | return | show | new | a CrudSaveButton
        save_buttons: []     # more buttons, e.g. [return] = "save and back to the list"

    scopes:                  # the panels; one is created for every scope a resource names
        panel: { icon: house-door }
        admin: { icon: shield-lock, role: ROLE_ADMIN, dashboard: true }
        # docs: { theme: tailwind, entries: [docs] }               # a theme and entries of its own
        # shop: { paths: { new: nowy, edit: edycja, page: strona } } # address words in its language
    default_scope: ~         # the panel of what is made outside of a panel - a worker, a command, an e-mail
                             # (see panels.md#outside-of-a-panel); ~ = the first of "scopes"

    value_themes: []         # templates with value blocks for every resource
    form_themes: []          # form themes after the panel theme's own (their blocks win)

    command_palette:
        search: Byfareska\Crud\CommandPalette\TextPaletteSearch
        suggested: []        # entries shown before anything is typed
        locales: []          # for byfareska:crud:command-palette:index; empty = framework.enabled_locales
        limit: 14
        records_per_source: 5

    dashboard:
        storage: ~           # doctrine | cache | a DashboardLayouts service id; default doctrine with ORM
        share_role: ROLE_ADMIN
        disabled_widgets: [] # e.g. [panel.note]; the bundle's own: panel.clock, panel.note, panel.quick_actions
        columns: 12
        widgets: {}          # by key, what changes in a widget: { panel.clock: { tone: ~ } }; see dashboards.md

    account:
        avatar: avatar       # the property of the user holding their picture: an address or a file; ~ = initials
                             # (see panels.md#the-signed-in-user)
    timezone: ~              # the zone the panel shows times in, also with nobody signed in (a worker, an e-mail);
                             # ~ = twig.date.timezone (see dashboards.md#time-zone)
    wall_clock: shift        # shift | zone_aware: how dates reach a translation that formats them (texts.md#dates)

    chart:
        day_bucket: ~        # postgresql | mysql | sqlite | a service id; default from the Doctrine platform
        stored_timezone: UTC # the zone date columns are stored in; ~ for PostgreSQL timestamptz

    keyboard:                # off until enabled, see below and panels.md#keyboard
        enabled: false
        shortcuts: {}        # over the bundle's, by name: { save: mod+enter, palette: ~ }; ~ leaves one out
        actions: {}          # keys of the actions of a record, over { details: d, edit: e, delete: delete }
        tab_digits: true     # 1-9 open the tabs of a form or of the details
        rows: true           # the rows of a list take the focus and the keys of their actions
        zones: false         # Ctrl + ← / → between the menu, the head of the page, the list and the tabs

    # files: ...             # off until configured, see files.md
    # rich_text: ...         # see files.md
```

## Keyboard (`keyboard`)

With `enabled: true` the buttons of the pages have shortcuts, shown on them (a hint, `Ui:Shortcut`) and said to
assistive technologies (`aria-keyshortcuts`):

| Shortcut | Default | |
| --- | --- | --- |
| `save` | `mod+s` | save, in the add and edit forms |
| `back` | `escape` | the way back, in a form and on the pages of a record |
| `new` | `n` | "new", on the list |
| `search` | `/ mod+/` | the search field of the list (the focus goes there) |
| `clear_filters` | `escape` | "clear filters", on the list |
| `palette` | `mod+k` | opens and closes the command palette |
| `page_previous`, `page_next` | `arrowleft`, `arrowright` | the pages of a list (said in the tooltips of the arrows) |
| `dashboard_add`, `dashboard_edit`, `dashboard_done` | `n`, `e`, `escape` | the buttons of a dashboard |

A shortcut is the `key` of the keyboard event in lower case (`e`, `/`, `escape`, `delete`, `arrowleft`, `f2`,
`space`), with `mod+` in front for Ctrl (⌘ on Apple devices), `alt+`, `shift+`; several ways to press it are
separated by a space (`/ mod+/`). One that is none (`ctrl+s`, `esc`) is refused when the container is built. A name of
your own is a shortcut for your own templates (`crud_hotkey('export')`).

`actions` are the keys of the actions of a record by the name of the action (`details: d`, `edit: e`,
`delete: delete`, `archive: a` for one of yours): on a row of a list and in its menu, and among the buttons of a
record (the details page, the form, the preview drawer). A button made in code may name its own (`ActionButton`
`key:`).

A key without Ctrl / ⌘ does nothing while something is typed into a field (Esc only leaves the field), and the keys
of the page do nothing while a dialog, a drawer or a menu is open over it. A key held down counts once.

The parts, each only while `enabled`:

- `tab_digits` (on): 1-9 open the first nine tabs of a form or of the details, their number shown on them; in a form
  the focus goes to the first field of the tab.
- `rows` (on): the rows of a list take the focus. ↑ / ↓ (Home / End) go from row to row, Enter opens the record (its
  preview, else its details or its form), the keys of `actions` do the actions of the row, ← / → turn the pages. The
  focus starts on the first row when nothing else has it, and comes back to its row after the preview is closed or a
  record is deleted.
- `zones` (off): Ctrl + ← / → move the focus between the parts of a page - the menu, the title row, the list, the tab
  bar - and ↑ / ↓ along the links of the menu. Off by default: macOS switches desktops on Ctrl + ← / →.

The controllers (`hotkey`, `row-keys`, `focus-zones`, and the digits of `tabs`) are registered with the others
(`registerControllers()`); a theme of yours draws the same with the Twig functions of
[panels.md](panels.md#keyboard).

## Resizable panels (`resizable`)

The panels named get an edge that is dragged to change their width, remembered in the browser and put back before the
first paint: `sidebar` (the menu, from 12rem to 30rem), `preview` (the preview drawer of a list, from 20rem to the
whole screen). The edge is a separator for the keyboard too: ← / → move it (Shift: further), Home / End to the
smallest and the largest width, Enter - or a double click - back to the theme's width.

```yaml
byfareska_crud:
    resizable: [sidebar, preview]
```

A name of your own (lower case letters, digits, `_`, `-`) is for a panel of your templates (`Ui:ResizeHandle`, the
`resize` of `Ui:Offcanvas`): naming it here puts its width back before the first paint as well. See
[panels.md](panels.md#widths-of-drawers-and-panels).

## Panels (`scopes`)

| Key | Default | |
| --- | --- | --- |
| `icon` | `house-door` | the panel switch and the menu |
| `label` | `panel.scope.<name>` | a translation key |
| `role` | none | who may see the panel at all: its menu, palette, dashboard and every resource in it |
| `dashboard` | `true` | whether `/` of the panel is a dashboard of widgets; `false` makes `/` redirect to the first resource in the menu |
| `boards` | `{}` | more dashboards, see [dashboards.md](dashboards.md); a name is that of no panel nor of a board of another panel |
| `home` | the dashboard | the route the panel switch and the brand lead to |
| `theme`, `entries`, `layout`, `paths` | the global ones | per panel |

A route import that names a panel with no configuration and no resources fails: a typo in the name would otherwise
create a panel without a role.

`default_scope` names the panel of what is made where no page of a panel is asked for - a worker, a command, an
e-mail, a page of the site: the link to a record of resources in several panels (`RecordUrls`), the signed URLs of
files (`files.signed_scope` over it) and the panel drawn there, its theme and its brand. A name that is no panel of
`scopes` nor of a resource is refused when the container is built. See
[panels.md](panels.md#outside-of-a-panel).

## Route import

```yaml
crud_admin:
    resource: admin                 # the panel
    type: byfareska_crud
    prefix: /admin                  # may have parameters: /{shop}/admin
    trailing_slash_on_root: false
```

Each import adds:

- `crud_dashboard_<panel>` at `/` (when the panel has a dashboard) and its JSON endpoints under `/_dashboard`, else
  `crud_home_<panel>` at `/`, a redirect to its first list; `crud_dashboard_<board>` for each of its `boards`;
- `crud_<resource>_list`, `_new`, `_show`, `_edit`, plus the routes of `#[AsCrudPage]`, for every resource of the
  panel;
- `crud_live_<panel>` at `/_crud/{component}/{action}`: the live components of the panel, under its prefix and only
  there, so the firewall and `access_control` of `^/admin` cover them;
- `crud_autocomplete_<panel>` at `/_crud/autocomplete/{alias}`, with `symfony/ux-autocomplete`: the searches of the
  relations of its forms and filters, under its prefix for the same reason;
- the file endpoints under `/_files`, when [files](files.md) are enabled.

Every route has the default `_scope`. Run `bin/console debug:router | grep crud_` to see them.

What the import says - `prefix`, `host`, `schemes`, `requirements`, `condition` - applies to every one of these
routes, so a panel restricted to a host or a scheme is restricted everywhere, live requests and files included.

The pages know what they show from the defaults of their routes alone (`crud`, `name`, `board`, `_scope`) and from
their own paths (`id`, `page`). A parameter of the `prefix` or the `host` takes precedence over a default, so it
must be named like none of `crud`, `id`, `page`, `name`, `board` nor start with `_` (`_locale` and `_format`
excepted): `/{shop}/admin` and `{tenant}.example.com`, not `/{name}/admin`. Otherwise the address would choose the
resource or the page while the firewall and `access_control` see another path, and the routes fail to load with an
error naming the parameter. Don't use `name_prefix` either: the bundle finds its routes by their names.
