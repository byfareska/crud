<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional;

use Byfareska\Crud\Theme\Themes;
use Dom\Element;
use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * The widgets of the bundle on a dashboard, the same in every theme: drawn by their definition - its accent (a CSS
 * variable a stylesheet may set first), tone and the defaults of its settings, as byfareska_crud.dashboard.widgets
 * changes them - and the blocks of a widget on the grid and of the empty dashboard a theme changes.
 */
final class DashboardWidgetsThemeTest extends PanelTestCase
{
    private string $theme = Themes::BOOTSTRAP5;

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
    public function testTheWidgetsOfTheBundleAreDrawnAsDeclared(string $theme): void
    {
        $this->theme = $theme;
        $this->boot();
        $this->seed();

        $page = $this->page('/');

        $clock = $this->card($page, 'panel.clock');
        self::assertContains($clock->getAttribute('data-tone'), ['day', 'night']);
        self::assertSame('color: var(--crud-widget-accent, #f97316)', $this->icon($clock));
        self::assertSame(['UTC'], $this->zones($page));
        $actions = $this->card($page, 'panel.quick_actions');
        self::assertSame('graphite', $actions->getAttribute('data-tone'));
        self::assertSame('color: var(--crud-widget-accent, #3b82f6)', $this->icon($actions));
        self::assertFalse($actions->hasAttribute('data-appearance'));
        // On the default layout: the clock and the quick actions, each with its buttons in edit mode.
        self::assertCount(2, $this->elements($page, '.grid-stack-item[data-widget] [data-dashboard-remove]'));
    }

    #[DataProvider('themes')]
    public function testTheConfigurationChangesTheWidgetsOfTheBundle(string $theme): void
    {
        $this->theme = $theme;
        $this->boot(crud: ['dashboard' => ['widgets' => [
            'panel.clock' => [
                'accent' => 'var(--app-orange)',
                'tone' => null,
                'settings' => ['zone' => ['default' => 'Europe/Warsaw']],
            ],
            'panel.note' => ['default' => true, 'tone' => 'sky', 'accent' => '#facc15'],
        ]]]);
        $this->seed();

        $page = $this->page('/');

        $clock = $this->card($page, 'panel.clock');
        self::assertFalse($clock->hasAttribute('data-tone'));
        self::assertSame('color: var(--crud-widget-accent, var(--app-orange))', $this->icon($clock));
        self::assertSame(['UTC', 'Europe/Warsaw'], $this->zones($page), 'The second city by default.');
        $note = $this->card($page, 'panel.note');
        self::assertSame('sky', $note->getAttribute('data-tone'));
        self::assertSame('color: var(--crud-widget-accent, #facc15)', $this->icon($note));
    }

    #[DataProvider('themes')]
    public function testAThemeChangesTheButtonsOfAWidgetAndTheEmptyDashboard(string $parent): void
    {
        $this->theme = 'tuned_' . $parent;
        $this->boot();
        $this->seed();

        $page = $this->page('/');
        self::assertCount(2, $this->elements($page, '[data-widget] .tuned-controls [data-dashboard-remove]'));
        self::assertCount(0, $this->elements($page, '.grid-stack-item [data-dashboard-edit]:not(.tuned-controls)'));
        self::assertSame([], self::texts($page, '.tuned-empty'));

        $this->boot(crud: ['dashboard' => [
            'disabled_widgets' => ['panel.clock', 'panel.note', 'panel.quick_actions'],
        ]]);
        $empty = $this->page('/');
        self::assertSame(['Nothing yet'], self::texts($empty, '.tuned-empty'));
        self::assertCount(0, $this->elements($empty, '.crud-empty'));
    }

    /** The card (Ui:Widget) of the widget of that key on the grid. */
    private function card(string $html, string $key): Element
    {
        $cards = $this->elements($html, sprintf('.grid-stack-item[data-widget="%s"] .crud-widget', $key));
        self::assertCount(1, $cards, $key);

        return $cards[0];
    }

    /** The style of the icon in the head of a card. */
    private function icon(Element $card): ?string
    {
        return $card->querySelector('header [style]')?->getAttribute('style');
    }

    /**
     * The zones of the faces of the clock.
     *
     * @return list<string>
     */
    private function zones(string $html): array
    {
        return array_map(
            static fn (Element $face): string => (string) $face->getAttribute('data-zone'),
            $this->elements($html, '[data-clock-target="face"]'),
        );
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
