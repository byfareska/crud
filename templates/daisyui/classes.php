<?php

declare(strict_types=1);

/*
 * The classes of the daisyui theme, by token: what crud_class() gives its templates. A theme of the application
 * extending it changes some of them in byfareska_crud.themes.<name>.classes (docs/panels.md, "Class tokens").
 * Written out whole: Tailwind finds only the classes it sees (this file is in the theme's @source).
 */
return [
    // A button of the bar of a record, filled: its tone is added (btn-error).
    'button' => 'btn btn-sm',
    // The same, outlined: its tone is added (btn-outline btn-error).
    'button.outline' => 'btn btn-sm',
    // Saving.
    'button.primary' => 'btn btn-sm btn-primary',
    // The other ways to save (save and add another...).
    'button.primary_outline' => 'btn btn-sm btn-primary btn-outline',
    // The way back, the pages of a resource, closing.
    'button.secondary' => 'btn btn-sm',
    // Adding.
    'button.success' => 'btn btn-sm btn-success',
    // A button of only an icon (the actions of a row): its tone is added.
    'button.icon' => 'btn btn-sm btn-square btn-outline',
    // An item of a menu.
    'button.menu_item' => 'flex w-full items-center gap-2 text-start',
    // The cross closing a drawer.
    'button.close' => 'btn btn-ghost btn-sm btn-square',
    // The size of the box of a drawer (Ui:Offcanvas, the preview of a list); a "width" given to it wins.
    'drawer' => 'w-full max-w-md',
    // A count next to a label (the active filters).
    'badge' => 'badge badge-primary badge-sm',
    // The panel of a list, a form, the details of a record; its padding.
    'card' => 'card card-border bg-base-100 shadow-xs',
    'card.body' => 'p-6',
    // The head of a list: the count, the search, the filters.
    'toolbar' => 'flex flex-wrap items-center gap-2 border-b border-base-300 px-4 py-3',
    // A button of it (clearing the filters).
    'toolbar.button' => 'btn btn-sm btn-ghost',
    // The button of the panel of the filters, and what it gets when the panel is open or closed.
    'toolbar.toggle' => 'btn btn-sm',
    'toolbar.toggle.open' => 'btn-active',
    'toolbar.toggle.closed' => '',
    // Around a search field.
    'search' => 'input input-sm w-64',
    // The heading of a column one may sort by, and of the one sorted by.
    'sort' => 'inline-flex items-center gap-1 font-semibold whitespace-nowrap hover:text-primary',
    'sort.active' => 'inline-flex items-center gap-1 font-semibold whitespace-nowrap text-primary',
    // What is about to change while a request is under way (the rows, the library), and the preview of a record.
    'loading' => 'opacity-50',
    'loading.preview' => 'opacity-50',
    // The pager, a page of it, and what marks the current one.
    'pagination' => 'join',
    'pagination.link' => 'join-item btn btn-sm min-w-8 px-2',
    'pagination.current' => 'btn-active btn-primary',
    // The hint of a keyboard shortcut (Ui:Shortcut), on a button; from "md" up (a keyboard).
    'shortcut' => 'kbd kbd-xs ms-1.5 hidden md:inline-flex',
];
