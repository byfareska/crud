<?php

declare(strict_types=1);

/*
 * The classes of the tailwind theme, by token: what crud_class() gives its templates. A theme of the application
 * extending it changes some of them in byfareska_crud.themes.<name>.classes (docs/panels.md, "Class tokens").
 * Written out whole: Tailwind finds only the classes it sees (this file is in the theme's @source).
 */
return [
    // A button of the bar of a record, filled: its tone is added.
    'button' => 'inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold shadow-xs '
        . 'disabled:opacity-50',
    // The same, outlined: its tone is added.
    'button.outline' => 'inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-2 text-sm font-semibold '
        . 'shadow-xs ring-1 ring-inset disabled:opacity-50 dark:bg-white/10',
    // Saving.
    'button.primary' => 'inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold '
        . 'text-white shadow-xs hover:bg-indigo-500 disabled:opacity-50 dark:bg-indigo-500 dark:hover:bg-indigo-400',
    // The other ways to save (save and add another...).
    'button.primary_outline' => 'inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-2 text-sm '
        . 'font-semibold text-indigo-700 shadow-xs ring-1 ring-indigo-300 ring-inset hover:bg-indigo-50 '
        . 'disabled:opacity-50 dark:bg-white/10 dark:text-indigo-300 dark:ring-indigo-400/40 dark:hover:bg-white/20',
    // The way back, the pages of a resource, closing.
    'button.secondary' => 'inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-2 text-sm font-semibold '
        . 'text-gray-900 shadow-xs ring-1 ring-gray-300 ring-inset hover:bg-gray-50 disabled:opacity-50 '
        . 'dark:bg-white/10 dark:text-white dark:ring-white/10 dark:hover:bg-white/20',
    // Adding.
    'button.success' => 'inline-flex items-center gap-1.5 rounded-lg bg-green-600 px-3 py-2 text-sm font-semibold '
        . 'text-white shadow-xs hover:bg-green-500 disabled:opacity-50 dark:bg-green-500 dark:hover:bg-green-400',
    // A button of only an icon (the actions of a row): its tone is added.
    'button.icon' => 'inline-flex items-center justify-center rounded-lg p-1.5 ring-1 ring-inset disabled:opacity-50',
    // An item of a menu.
    'button.menu_item' => 'flex w-full items-center gap-2 px-3 py-2 text-start text-sm hover:bg-gray-100 '
        . 'dark:hover:bg-white/10',
    // The cross closing a drawer.
    'button.close' => 'rounded-lg p-1.5 text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/10',
    // The size of a drawer (Ui:Offcanvas, the preview of a list); a "width" given to it wins.
    'drawer' => 'w-full max-w-md',
    // A count next to a label (the active filters).
    'badge' => 'rounded-full bg-indigo-600 px-1.5 text-xs text-white',
    // The panel of a list, a form, the details of a record; its padding.
    'card' => 'rounded-xl border border-gray-200 bg-white shadow-xs dark:border-white/10 dark:bg-gray-900',
    'card.body' => 'p-6',
    // The head of a list: the count, the search, the filters.
    'toolbar' => 'flex flex-wrap items-center gap-2 border-b border-gray-200 px-4 py-3 dark:border-white/10',
    // A button of it (clearing the filters).
    'toolbar.button' => 'inline-flex items-center gap-1.5 rounded-lg bg-white px-2.5 py-1.5 text-sm font-semibold '
        . 'text-gray-900 shadow-xs ring-1 ring-gray-300 ring-inset hover:bg-gray-50 disabled:opacity-50 '
        . 'dark:bg-white/10 dark:text-white dark:ring-white/10 dark:hover:bg-white/20',
    // The button of the panel of the filters, and what it gets when the panel is open or closed.
    'toolbar.toggle' => 'inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-semibold shadow-xs '
        . 'ring-1 ring-inset disabled:opacity-50',
    'toolbar.toggle.open' => 'bg-gray-100 text-gray-900 ring-gray-300 dark:bg-white/20 dark:text-white '
        . 'dark:ring-white/20',
    'toolbar.toggle.closed' => 'bg-white text-gray-900 ring-gray-300 hover:bg-gray-50 dark:bg-white/10 '
        . 'dark:text-white dark:ring-white/10 dark:hover:bg-white/20',
    // Around a search field.
    'search' => 'relative w-64',
    // The heading of a column one may sort by, and of the one sorted by.
    'sort' => 'inline-flex items-center gap-1 font-semibold whitespace-nowrap hover:text-indigo-600 '
        . 'dark:hover:text-indigo-400',
    'sort.active' => 'inline-flex items-center gap-1 font-semibold whitespace-nowrap text-indigo-600 '
        . 'dark:text-indigo-400',
    // What is about to change while a request is under way (the rows, the library), and the preview of a record.
    'loading' => 'opacity-50',
    'loading.preview' => 'opacity-50',
    // The pager, a page of it, and what marks the current one.
    'pagination' => 'isolate inline-flex -space-x-px',
    'pagination.link' => 'inline-flex h-8 min-w-8 items-center justify-center px-2 text-sm ring-1 ring-gray-300 '
        . 'ring-inset dark:ring-white/10 hover:bg-gray-50 disabled:pointer-events-none disabled:opacity-40 '
        . 'dark:hover:bg-white/5',
    'pagination.current' => 'z-10 bg-indigo-600 font-semibold text-white ring-indigo-600 hover:bg-indigo-600',
    // The hint of a keyboard shortcut (Ui:Shortcut), on a button; from "md" up (a keyboard).
    'shortcut' => 'ms-1.5 hidden rounded border border-current px-1 font-mono text-xs leading-4 font-normal '
        . 'opacity-60 md:inline-block',
];
