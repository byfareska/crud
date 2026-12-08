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
 * The widths of the drawers and of the menu, the same in every theme: a drawer as wide as it is given ("width", the
 * theme's token "drawer"), and the panels named in byfareska_crud.resizable - or given "resize" / "resizable" - with an
 * edge dragged or moved with the keyboard (Ui:ResizeHandle, a separator), their widths put back before the first paint.
 * Nothing of it while nothing asks for it: the pages are drawn as before.
 */
final class PanelWidthsTest extends PanelTestCase
{
    private const array RESIZABLE = ['resizable' => ['sidebar', 'preview', 'notes', 'sidebar']];

    private const string HANDLE = '.crud-resize-handle[role="separator"][tabindex="0"][aria-orientation="vertical"]'
        . '[data-controller="resize"]';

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
    public function testByDefaultNothingIsResizableAndTheDrawerIsAsWideAsBefore(string $theme): void
    {
        $this->theme = $theme;
        $this->boot();
        $this->seed();

        $page = $this->page('/customers?preview=1');

        self::assertSame([], $this->elements($page, '.crud-resize-handle, [data-controller~="resize"], #side-menu'));
        self::assertStringNotContainsString('panel-widths', $page);
        self::assertStringNotContainsString('--crud-width-', $page);
        $drawer = $this->one($page, '.crud-preview');
        match ($theme) {
            Themes::BOOTSTRAP5 => self::assertSame(
                ['offcanvas offcanvas-end crud-preview', '--bs-offcanvas-width: min(32rem, 100vw)'],
                [$drawer->getAttribute('class'), $drawer->getAttribute('style')],
            ),
            Themes::TAILWIND => self::assertSame(
                ['fixed inset-y-0 m-0 h-dvh max-h-none w-full max-w-md end-0 start-auto flex-col bg-white p-0 '
                    . 'text-gray-900 shadow-xl open:flex backdrop:bg-gray-950/50 dark:bg-gray-900 dark:text-gray-100 '
                    . 'crud-preview', null],
                [$drawer->getAttribute('class'), $drawer->getAttribute('style')],
            ),
            default => self::assertSame(
                ['modal-box flex h-dvh max-h-none w-full max-w-md flex-col rounded-none p-0', null, null],
                [
                    $this->one($page, '.crud-preview > .modal-box')->getAttribute('class'),
                    $this->one($page, '.crud-preview > .modal-box')->getAttribute('style'),
                    $this->one($page, '.crud-preview > .modal-box')->getAttribute('id'),
                ],
            ),
        };
        if ($theme === Themes::BOOTSTRAP5) {
            self::assertCount(1, $this->elements($page, 'nav.col-md-auto[style="width: 15rem"]:not([id])'));
            self::assertCount(1, $this->elements($page, 'header .navbar-brand[style="width: 15rem"]'));
        } else {
            self::assertCount(1, $this->elements($page, 'aside.w-64:not([style]):not([id])'));
        }
    }

    #[DataProvider('themes')]
    public function testThePanelsOfTheConfigurationHaveAnEdgeToDrag(string $theme): void
    {
        $this->theme = $theme;
        $this->boot('pl', self::RESIZABLE);
        $this->seed();

        $page = $this->page('/customers?preview=1');

        // The menu: its width in the custom property, between its limits; its edge a separator that says what it is.
        $menu = $this->one($page, '#side-menu');
        self::assertStringContainsString(
            'clamp(12rem, var(--crud-width-sidebar, ',
            (string) $menu->getAttribute('style'),
        );
        $edge = $this->one($page, self::HANDLE . '[data-resize-name-value="sidebar"]');
        self::assertSame('side-menu', $edge->getAttribute('aria-controls'));
        self::assertSame('end', $edge->getAttribute('data-resize-edge-value'));
        self::assertSame('end', $edge->getAttribute('data-edge'));
        self::assertSame('Zmień szerokość', $edge->getAttribute('aria-label'));
        foreach (['pointerdown->resize#start', 'keydown->resize#key', 'dblclick->resize#reset'] as $action) {
            self::assertStringContainsString($action, (string) $edge->getAttribute('data-action'));
        }
        self::assertStringContainsString('focus->resize#announce', (string) $edge->getAttribute('data-action'));
        if ($theme === Themes::BOOTSTRAP5) {
            // In the menu, shown from "md" up; the name of the panel above it as wide.
            self::assertSame('nav', strtolower((string) $edge->parentElement?->tagName));
            self::assertStringContainsString('d-none d-md-block', (string) $edge->getAttribute('class'));
            self::assertStringContainsString('position-relative', (string) $menu->getAttribute('class'));
            self::assertCount(
                1,
                $this->elements(
                    $page,
                    'header .navbar-brand[style="width: clamp(12rem, var(--crud-width-sidebar, 15rem), 30rem)"]',
                ),
            );
        } else {
            // Beside the menu, which scrolls: the next of the row.
            self::assertSame('sidebar', $menu->nextElementSibling?->getAttribute('data-resize-name-value'));
            self::assertStringContainsString(
                'crud-resize-handle-beside hidden lg:block',
                (string) $edge->getAttribute('class'),
            );
        }

        // The preview drawer: its edge facing the page, controlling what has the width.
        $preview = $this->one($page, '.crud-preview ' . self::HANDLE . '[data-resize-name-value="preview"]');
        self::assertSame('start', $preview->getAttribute('data-resize-edge-value'));
        $controlled = $this->one($page, '#' . $preview->getAttribute('aria-controls'));
        self::assertStringContainsString('var(--crud-width-preview, ', (string) $controlled->getAttribute('style'));

        // Put back before the first paint: the names of the configuration, once each.
        self::assertStringContainsString("localStorage.getItem('panel-widths')", $page);
        self::assertStringContainsString('["sidebar","preview","notes"].forEach', $page);
    }

    #[DataProvider('themes')]
    public function testADrawerIsAsWideAsItIsGivenAndResizableByName(string $theme): void
    {
        $this->theme = $theme;
        $this->boot();
        $this->seed();

        $wide = $this->render(
            "{{ component('Crud:List', {resource: 'customer', inUrl: false, 'preview:width': '40rem'}) }}",
        );
        self::assertSame([], $this->elements($wide, '.crud-resize-handle'));
        self::assertSame(
            match ($theme) {
                Themes::BOOTSTRAP5 => '--bs-offcanvas-width: min(40rem, 100vw)',
                default => 'max-width: 40rem',
            },
            $this->sized($wide)->getAttribute('style'),
        );

        // A name of its own, without the configuration: its edge, its width from 20rem up, "width" at first.
        $resized = $this->render(
            "{{ component('Crud:List', {resource: 'customer', inUrl: false, 'preview:width': '40rem', "
            . "'preview:resize': 'customers'}) }}",
        );
        $edge = $this->one($resized, '.crud-preview ' . self::HANDLE . '[data-resize-name-value="customers"]');
        self::assertSame($this->sized($resized)->getAttribute('id'), $edge->getAttribute('aria-controls'));
        self::assertSame(
            match ($theme) {
                Themes::BOOTSTRAP5 => '--bs-offcanvas-width: '
                    . 'min(max(20rem, var(--crud-width-customers, 40rem)), 100vw)',
                default => 'max-width: max(20rem, var(--crud-width-customers, 40rem))',
            },
            $this->sized($resized)->getAttribute('style'),
        );

        // A drawer at the top or the bottom (Bootstrap) has no edge to drag sideways.
        if ($theme === Themes::BOOTSTRAP5) {
            $top = $this->render(
                "<twig:Ui:Offcanvas id=\"tall\" title=\"Tall\" placement=\"top\" resize=\"tall\">x</twig:Ui:Offcanvas>",
            );
            self::assertSame([], $this->elements($top, '.crud-resize-handle'));
            self::assertSame(
                '--bs-offcanvas-width: min(32rem, 100vw)',
                $this->one($top, '#tall')->getAttribute('style'),
            );
        }
    }

    #[DataProvider('themes')]
    public function testTheMenuIsResizableByItsProp(string $theme): void
    {
        $this->theme = $theme;
        $this->boot();
        $this->seed();

        $menu = $this->render('<twig:Panel:Sidebar :resizable="true" />');
        self::assertCount(1, $this->elements($menu, self::HANDLE . '[aria-controls="side-menu"]'));
        self::assertCount(1, $this->elements($menu, '#side-menu'));

        $this->boot('pl', self::RESIZABLE);
        $this->seed();
        $fixed = $this->render('<twig:Panel:Sidebar :resizable="false" />');
        self::assertSame([], $this->elements($fixed, '.crud-resize-handle, #side-menu'));
        self::assertCount(1, $this->elements($this->render('<twig:Panel:Sidebar />'), '.crud-resize-handle'));
    }

    public function testAThemeOfTheApplicationSizesTheDrawersByToken(): void
    {
        $this->theme = 'roomy';
        $this->boot('pl', ['themes' => ['roomy' => [
            'path' => __DIR__ . '/App/themes/branded',
            'parent' => Themes::TAILWIND,
            'classes' => ['drawer' => 'w-full max-w-3xl'],
        ]]]);
        $this->seed();

        $drawer = $this->one($this->page('/customers?preview=1'), '.crud-preview');
        self::assertStringStartsWith(
            'fixed inset-y-0 m-0 h-dvh max-h-none w-full max-w-3xl end-0',
            (string) $drawer->getAttribute('class'),
        );
    }

    /** What has the width of the preview drawer: the drawer, or its box (daisyUI). */
    private function sized(string $html): Element
    {
        return $this->one($html, $this->theme === Themes::DAISYUI ? '.crud-preview > .modal-box' : '.crud-preview');
    }

    /** A page drawn with the theme of the test (chosen after the kernel reset its services). */
    private function page(string $uri): string
    {
        $kernel = $this->container()->get('kernel');
        self::assertInstanceOf(KernelInterface::class, $kernel);
        $kernel->boot();
        $this->useTheme();

        return $this->request($uri);
    }

    /** A template drawn with the theme of the test. */
    private function render(string $template): string
    {
        $this->useTheme();
        $twig = $this->container()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        return $twig->createTemplate($template)->render();
    }

    private function useTheme(): void
    {
        $themes = $this->container()->get(Themes::class);
        self::assertInstanceOf(Themes::class, $themes);
        $themes->use($this->theme);
    }

    /** The one element a CSS selector finds. */
    private function one(string $html, string $selector): Element
    {
        $found = $this->elements($html, $selector);
        self::assertCount(1, $found, $selector);

        return $found[0];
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
