<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional;

use Byfareska\Crud\Theme\Themes;
use Dom\Element;
use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * The keyboard layer (byfareska_crud.keyboard) in every theme: off, the pages are drawn as without it; enabled, the
 * buttons of the pages have their shortcuts (hotkey controller, aria-keyshortcuts, the hint Ui:Shortcut), the actions
 * their keys, the tabs their digits, the rows of a list their keys and the parts of a page are zones.
 */
final class KeyboardTest extends PanelTestCase
{
    private const array ON = ['keyboard' => ['enabled' => true, 'zones' => true]];

    private string $theme = Themes::DAISYUI;

    /**
     * @return iterable<string, array{string}>
     */
    public static function themes(): iterable
    {
        yield 'daisyui' => [Themes::DAISYUI];
        yield 'bootstrap5' => [Themes::BOOTSTRAP5];
        yield 'tailwind' => [Themes::TAILWIND];
    }

    #[DataProvider('themes')]
    public function testOffNothingOfItIsDrawn(string $theme): void
    {
        $this->theme = $theme;
        $this->boot();
        $this->seed();

        foreach (['/', '/customers?hidden=status', '/customers/new', '/customers/1', '/contracts/1/edit'] as $uri) {
            $page = $this->page($uri);
            $keyboard = '[data-controller~="hotkey"], [data-controller~="row-keys"], [data-controller~="focus-zones"], '
                . '[aria-keyshortcuts], .crud-shortcut, [data-row-key], [data-focus-zone], [data-tabs-digits-value], '
                . 'tr[tabindex]';
            self::assertSame([], $this->elements($page, $keyboard), $uri);
        }
        // The arrows of the pager are marked all the same.
        self::assertCount(1, $this->elements($this->page('/customers'), '[data-crud-part="page-next"]'));
    }

    #[DataProvider('themes')]
    public function testTheButtonsOfThePagesHaveTheirShortcuts(string $theme): void
    {
        $this->theme = $theme;
        $this->boot('pl', self::ON);
        $this->seed();

        $list = $this->page('/customers');
        $this->hotkey($list, 'a[href="/customers/new"]', 'n', 'N');
        self::assertSame(['N'], self::texts($list, 'a[href="/customers/new"] .crud-shortcut'));
        // The list searched (HiddenByAddress): its search field is focused by its key.
        $searched = $this->page('/customers?hidden=status');
        $this->hotkey($searched, 'input[data-model*="filters."]', '/ mod+/', '/ Control+/ Meta+/');
        self::assertContains('/', self::texts($searched, '.crud-list .crud-shortcut'));
        $this->hotkey($list, 'button[data-live-action-param="clearFilters"]', 'escape', 'Escape');
        $this->hotkey($list, '[data-crud-part="page-previous"]', 'arrowleft', 'ArrowLeft');
        $next = $this->hotkey($list, '[data-crud-part="page-next"]', 'arrowright', 'ArrowRight');
        // Its tooltip says it: on the button, or on its item (bootstrap5).
        $tip = $next->getAttribute('title') ?? $next->parentElement?->getAttribute('title');
        self::assertStringEndsWith(' (→)', (string) $tip);
        // The command palette opens on its own key; its triggers say it, the wide one shows it.
        $palette = $this->hotkey($list, '#command-palette', 'mod+k', 'Control+K Meta+K');
        self::assertContains('command-palette', explode(' ', (string) $palette->getAttribute('data-controller')));
        self::assertNotSame([], $this->elements($list, 'header [aria-keyshortcuts="Control+K Meta+K"]'));
        self::assertSame(['⌘Ctrl K'], self::texts($list, 'header .crud-shortcut'));

        $form = $this->page('/customers/new');
        $this->hotkey($form, 'button[type="submit"]', 'mod+s', 'Control+S Meta+S');
        self::assertSame(
            ['⌘'],
            self::texts($form, 'button[type="submit"] kbd.crud-shortcut[aria-hidden="true"] .crud-shortcut-apple'),
        );
        $this->hotkey($form, '.crud-page-head a[href="/customers"]:not(.breadcrumb a)', 'escape', 'Escape');

        $details = $this->page('/customers/1');
        $this->hotkey($details, '.crud-page-head a[href="/customers"]:not(.breadcrumb a)', 'escape', 'Escape');
        $this->hotkey($details, '.crud-page-head a[href="/customers/1/edit"]', 'e', 'E');

        $dashboard = $this->page('/');
        $this->hotkey($dashboard, '[data-dashboard-grid-target="addButton"]', 'n', 'N');
        $this->hotkey($dashboard, '[data-dashboard-grid-target="editButton"]', 'e', 'E');
        $this->hotkey($dashboard, '[data-dashboard-grid-target="doneButton"]', 'escape', 'Escape');
    }

    #[DataProvider('themes')]
    public function testTheRowsOfAListTheTabsAndTheZones(string $theme): void
    {
        $this->theme = $theme;
        $this->boot('pl', self::ON);
        $this->seed();

        $list = $this->page('/customers');
        $root = $this->elements($list, '.crud-list')[0] ?? null;
        self::assertInstanceOf(Element::class, $root);
        self::assertContains('row-keys', explode(' ', (string) $root->getAttribute('data-controller')));
        self::assertContains('live', explode(' ', (string) $root->getAttribute('data-controller')));
        self::assertStringContainsString('keydown->row-keys#press', (string) $root->getAttribute('data-action'));
        self::assertSame('tbody tr', $root->getAttribute('data-focus-zone-items'));
        self::assertCount(1, $this->elements($list, 'tbody tr[tabindex="-1"]'));
        self::assertCount(1, $this->elements($list, 'tbody tr [data-row-key="enter"]'));
        self::assertCount(1, $this->elements($list, 'tbody tr [data-row-key="e"][aria-keyshortcuts="E"]'));
        self::assertCount(1, $this->elements($list, 'tbody tr [data-row-key="delete"][aria-keyshortcuts="Delete"]'));
        self::assertCount(1, $this->elements($list, 'body[data-controller="focus-zones"]'));
        self::assertCount(1, $this->elements($list, '.crud-page-head[data-focus-zone]'));
        $menu = '[data-focus-zone="[aria-current=page], a[href]"][data-focus-zone-items="a[href]"]';
        self::assertCount(1, $this->elements($list, $menu));

        $form = $this->page('/contracts/1/edit');
        self::assertCount(
            1,
            $this->elements($form, '.crud-tabs[data-controller="tabs"][data-tabs-digits-value="true"]'),
        );
        self::assertCount(1, $this->elements($form, '.crud-tab-list[data-focus-zone]'));
        self::assertSame(['1', '2'], array_map(
            static fn (Element $tab): string => (string) $tab->getAttribute('aria-keyshortcuts'),
            $this->elements($form, '[role="tab"]'),
        ));
        self::assertSame(['1', '2'], self::texts($form, '[role="tab"] .crud-shortcut'));
    }

    #[DataProvider('themes')]
    public function testTheConfigurationChangesAndLeavesOutKeysAndParts(string $theme): void
    {
        $this->theme = $theme;
        $this->boot('pl', ['keyboard' => [
            'enabled' => true,
            'shortcuts' => ['new' => 'alt+n', 'palette' => null],
            'actions' => ['edit' => 'mod+e', 'delete' => null],
            'tab_digits' => false,
            'rows' => false,
        ]]);
        $this->seed();

        $list = $this->page('/customers');
        $this->hotkey($list, 'a[href="/customers/new"]', 'alt+n', 'Alt+N');
        $palette = '#command-palette[data-controller~="hotkey"], header [aria-keyshortcuts]';
        self::assertSame([], $this->elements($list, $palette));
        $rows = '[data-controller~="row-keys"], tr[tabindex], [data-row-key], [data-focus-zone]';
        self::assertSame([], $this->elements($list, $rows));
        // What is not changed is the bundle's.
        $this->hotkey($list, 'button[data-live-action-param="clearFilters"]', 'escape', 'Escape');

        $details = $this->page('/customers/1');
        $this->hotkey($details, '.crud-page-head a[href="/customers/1/edit"]', 'mod+e', 'Control+E Meta+E');
        $tabs = '[data-tabs-digits-value], [role="tab"][aria-keyshortcuts]';
        self::assertSame([], $this->elements($this->page('/contracts/1/edit'), $tabs));
    }

    /** The element a selector finds once, with the hotkey of that shortcut. */
    private function hotkey(string $html, string $selector, string $keys, string $aria): Element
    {
        $found = $this->elements($html, $selector);
        self::assertCount(1, $found, $selector);
        $element = $found[0];
        self::assertContains('hotkey', explode(' ', (string) $element->getAttribute('data-controller')), $selector);
        self::assertSame($keys, $element->getAttribute('data-hotkey-key-value'), $selector);
        self::assertSame($aria, $element->getAttribute('aria-keyshortcuts'), $selector);

        return $element;
    }

    /** A page drawn with the theme of the test (chosen after the kernel reset its services). */
    private function page(string $uri): string
    {
        $kernel = $this->container()->get('kernel');
        self::assertInstanceOf(KernelInterface::class, $kernel);
        $kernel->boot();
        $themes = $this->container()->get(Themes::class);
        self::assertInstanceOf(Themes::class, $themes);
        $themes->use($this->theme);

        return $this->request($uri);
    }

    /**
     * The elements of a page a CSS selector finds.
     *
     * @return list<Element>
     */
    private function elements(string $html, string $selector): array
    {
        return array_values(iterator_to_array(
            HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelectorAll($selector),
        ));
    }
}
