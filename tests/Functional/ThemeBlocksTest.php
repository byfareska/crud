<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional;

use Byfareska\Crud\Theme\Themes;
use Dom\Element;
use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\KernelInterface;
use Twig\Environment;

/**
 * What a theme of the application changes of the pages without copying a template, the same in every theme: the
 * attributes of the list, the form and the title rows from the variables of a page (list_attributes, form_attributes,
 * head_attributes), the finer blocks of the list and its preview, the shell of the layout and its overlays, the blocks
 * of the top bar and the scheme before any choice - "tuned_<parent>" of the TestKernel (App/themes/tuned).
 */
final class ThemeBlocksTest extends PanelTestCase
{
    /** The button of the menu of the panel, in the top bar of every theme. */
    private const string MENU_TOGGLE = 'header [aria-controls="side-nav"], header [commandfor="side-nav"]';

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
    public function testThePageOfAListPassesAttributesToTheListAndItsHead(string $parent): void
    {
        $this->theme = 'tuned_' . $parent;
        $this->boot();
        $this->seed();

        $page = $this->page('/customers');

        self::assertCount(1, $this->elements($page, '.crud-list[data-row-keys="on"] > section[data-zone="rows"]'));
        // The props of the page stay.
        self::assertCount(1, $this->elements($page, '.crud-list td[data-field="name"]'));
        $head = $this->elements($page, '.crud-page-head[data-focus-zone="list-head"]')[0] ?? null;
        self::assertInstanceOf(Element::class, $head);
        // A prop of Ui:PageHead (bootstrap5: no breadcrumb at all), not an attribute.
        self::assertFalse($head->hasAttribute('breadcrumbs'));
        self::assertCount(0, $this->elements($page, '.crud-page-head nav'));
        // list_actions: one more button before those of the bundle ("new").
        self::assertSame(['Export'], self::texts($page, '.crud-page-head a.tuned-export'));
        self::assertCount(1, $this->elements($page, '.crud-page-head a[href="/customers/new"]'));
    }

    #[DataProvider('themes')]
    public function testThePagesOfARecordPassAttributesToTheFormAndTheHeads(string $parent): void
    {
        $this->theme = 'tuned_' . $parent;
        $this->boot();
        $this->seed();

        $form = $this->page('/customers/new');
        self::assertCount(1, $this->elements($form, '.crud-form > section[data-zone="fields"] form'));
        // head_attributes of the page, as head:* of the component.
        self::assertCount(1, $this->elements($form, '.crud-form > .crud-page-head[data-focus-zone="form-head"]'));
        self::assertCount(0, $this->elements($form, '.crud-page-head nav, .crud-form[data-focus-zone]'));

        $details = $this->page('/customers/1');
        self::assertCount(1, $this->elements($details, '.crud-page-head[data-focus-zone="record-head"]'));
    }

    #[DataProvider('themes')]
    public function testAThemeChangesTheFinerBlocksOfTheList(string $parent): void
    {
        $this->theme = 'tuned_' . $parent;
        $this->boot();
        $this->seed();

        // A list searched (by the name and the number: HiddenByAddress).
        $searched = $this->page('/customers?hidden=status');
        self::assertCount(1, $this->elements($searched, '.crud-list .tuned-search input[data-model*="filters."]'));

        $list = $this->page('/customers?preview=1');

        self::assertCount(1, $this->elements($list, 'th[data-field="name"] > button.tuned-sort'));
        $link = $this->elements($list, 'td[data-field="name"] > a.tuned-link[data-row-key="enter"]')[0] ?? null;
        self::assertInstanceOf(Element::class, $link);
        self::assertSame('preview', $link->getAttribute('data-link'));
        self::assertSame('Ewa Lisowska', trim((string) $link->textContent));
        // Only the first cell leads to the record.
        self::assertCount(1, $this->elements($list, 'a.tuned-link'));
        // Without a filter: in view, disabled (clear_filters_idle).
        $clear = $this->elements($list, 'button[data-live-action-param="clearFilters"]')[0] ?? null;
        self::assertInstanceOf(Element::class, $clear);
        self::assertTrue($clear->hasAttribute('disabled'));
        self::assertFalse($clear->hasAttribute('hidden'));
        self::assertSame('true', $clear->getAttribute('aria-hidden'));

        // The preview: the main action (edit) a button, the others in the menu, the way out of the theme's.
        self::assertCount(1, $this->elements($list, '.crud-preview button.tuned-close'));
        $menu = '.crud-preview [data-bs-toggle="dropdown"] + ul, .crud-preview details[data-dropdown] ul';
        self::assertCount(1, $this->elements($list, $menu));
        self::assertNotSame([], $this->elements($list, str_replace(' ul', ' ul li', $menu)));
        self::assertCount(1, $this->elements($list, '.crud-preview a[href="/customers/1/edit"]'));
        self::assertCount(0, $this->elements($list, str_replace(' ul', ' ul a[href="/customers/1/edit"]', $menu)));
        self::assertCount(0, $this->elements($list, '.tuned-placeholder'));

        // A record still on its way: the theme's placeholder.
        self::assertCount(0, $this->elements($this->page('/customers'), '.crud-preview .crud-detail'));
        self::assertCount(1, $this->elements($this->page('/customers'), '.crud-preview .tuned-placeholder'));
    }

    #[DataProvider('themes')]
    public function testTheBundlesListPutsEveryActionOfThePreviewInItsBar(string $theme): void
    {
        $this->theme = $theme;
        $this->boot();
        $this->seed();

        $list = $this->page('/customers?preview=1');

        // No menu unless a theme moves actions there (previewMenu); the main one (edit) last.
        self::assertCount(0, $this->elements($list, '.crud-preview .dropup, .crud-preview details[data-dropdown]'));
        $links = $this->elements($list, '.crud-preview a[href^="/customers/1"]');
        $last = end($links);
        self::assertInstanceOf(Element::class, $last);
        self::assertSame('/customers/1/edit', $last->getAttribute('href'));
        // Without a filter "clear filters" is gone.
        self::assertCount(1, $this->elements($list, 'button[data-live-action-param="clearFilters"][hidden][disabled]'));
    }

    #[DataProvider('themes')]
    public function testAThemeChangesTheShellOfTheLayoutAndTheTopBar(string $parent): void
    {
        $this->theme = 'tuned_' . $parent;
        $this->boot();
        $this->seed();

        $page = $this->page('/customers');

        $shell = $this->elements($page, 'body > [data-controller="pwa"].tuned-shell')[0] ?? null;
        self::assertInstanceOf(Element::class, $shell);
        // The classes of the theme stay.
        self::assertStringContainsString('min-', (string) $shell->getAttribute('class'));
        self::assertCount(1, $this->elements($page, '.tuned-shell main .tuned-footer'));
        // The overlays are not in the shell; the theme's after the bundle's.
        self::assertCount(1, $this->elements($page, 'body > [id="panel-toast"] ~ #tuned-overlay'));
        self::assertCount(0, $this->elements($page, '.tuned-shell #panel-toast'));

        self::assertSame(['Tuned'], self::texts($page, 'header .tuned-brand'));
        self::assertCount(1, $this->elements($page, 'header button.tuned-palette'));
        self::assertCount(1, $this->elements($page, 'header button.tuned-menu'));
        self::assertCount(0, $this->elements($page, self::MENU_TOGGLE));

        // Dark before any choice; more of the theme's own in the same script.
        self::assertMatchesRegularExpression('~theme = (theme \\|\\| )?"dark";~', $page);
        self::assertStringNotContainsString('prefers-color-scheme', $page);
        self::assertMatchesRegularExpression(
            "~data-color-scheme[^<]*\\.setAttribute\\('data-tuned', theme\\);\\s*}\\)\\(\\);~",
            $page,
        );
    }

    #[DataProvider('themes')]
    public function testTheBundlesLayoutFollowsTheSystemBeforeAnyChoice(string $theme): void
    {
        $this->theme = $theme;
        $this->boot();
        $this->seed();

        $page = $this->page('/customers');

        self::assertStringContainsString(
            "window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'",
            $page,
        );
        self::assertCount(1, $this->elements($page, 'body > [id="panel-toast"]'));
        self::assertCount(1, $this->elements($page, self::MENU_TOGGLE));
    }

    public function testTheListTakesTheAttributesOfItsHeadAndTheFormThoseOfItsHead(): void
    {
        $this->boot();
        $this->seed();
        $twig = $this->container()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        $form = $twig->createTemplate(
            "{{ component('Crud:Form', {resource: 'customer', 'head:class': 'my-head', 'head:data-zone': 'head'}) }}",
        )->render();

        self::assertCount(1, $this->elements($form, '.crud-form > .crud-page-head.my-head[data-zone="head"]'));
        // Not on the root.
        self::assertCount(0, $this->elements($form, '.crud-form.my-head, .crud-form[data-zone]'));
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
