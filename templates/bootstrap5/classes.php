<?php

declare(strict_types=1);

/*
 * The classes of the bootstrap5 theme, by token: what crud_class() gives its templates. A theme of the application
 * extending it changes some of them in byfareska_crud.themes.<name>.classes (docs/panels.md, "Class tokens").
 */
return [
    // A button of the bar of a record, filled: its tone is added (btn-danger).
    'button' => 'btn btn-sm',
    // The same, outlined: its tone is added (btn-outline-danger).
    'button.outline' => 'btn btn-sm',
    // Saving.
    'button.primary' => 'btn btn-sm btn-primary',
    // The other ways to save (save and add another...).
    'button.primary_outline' => 'btn btn-sm btn-outline-primary',
    // The way back, the pages of a resource, closing.
    'button.secondary' => 'btn btn-sm btn-outline-secondary',
    // Adding.
    'button.success' => 'btn btn-sm btn-success',
    // A button of only an icon (the actions of a row): its tone is added.
    'button.icon' => 'btn btn-sm',
    // An item of a menu.
    'button.menu_item' => 'dropdown-item',
    // The cross closing a drawer.
    'button.close' => 'btn-close',
    // The box of a drawer (Ui:Offcanvas, the preview of a list): none, its width is --bs-offcanvas-width ("width").
    'drawer' => '',
    // A count next to a label (the active filters).
    'badge' => 'badge rounded-pill text-bg-primary',
    // The panel of a list, a form, the details of a record; its padding.
    'card' => 'card border-0 shadow-sm',
    'card.body' => 'card-body',
    // The head of a list: the count, the search, the filters.
    'toolbar' => 'card-body border-bottom d-flex flex-wrap align-items-center gap-2',
    // A button of it (clearing the filters).
    'toolbar.button' => 'btn btn-sm btn-outline-secondary',
    // The button of the panel of the filters, and what it gets when the panel is open or closed.
    'toolbar.toggle' => 'btn btn-sm',
    'toolbar.toggle.open' => 'btn-secondary',
    'toolbar.toggle.closed' => 'btn-outline-secondary',
    // Around a search field.
    'search' => 'input-group input-group-sm',
    // The heading of a column one may sort by, and of the one sorted by.
    'sort' => 'btn btn-link p-0 border-0 align-baseline fw-semibold text-decoration-none text-nowrap link-secondary',
    'sort.active' => 'btn btn-link p-0 border-0 align-baseline fw-semibold text-decoration-none text-nowrap '
        . 'link-body-emphasis',
    // What is about to change while a request is under way (the rows, the library), and the preview of a record.
    'loading' => 'opacity-50',
    'loading.preview' => 'opacity-50',
    // The pager, a page of it, and what marks the current one (on its item).
    'pagination' => 'pagination pagination-sm mb-0',
    'pagination.link' => 'page-link',
    'pagination.current' => 'active',
    // The hint of a keyboard shortcut (Ui:Shortcut), on a button; from "md" up (a keyboard).
    'shortcut' => 'd-none d-md-inline-block ms-1 px-1 border rounded font-monospace small fw-normal lh-sm '
        . 'bg-transparent text-reset opacity-75',
];
