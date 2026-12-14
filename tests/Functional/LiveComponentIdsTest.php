<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional;

use Byfareska\Crud\Dashboard\DashboardLayouts;
use Byfareska\Crud\Dashboard\WidgetPlacement;
use Byfareska\Crud\Tests\Functional\App\Entity\Meter;
use Byfareska\Crud\Theme\Themes;
use Dom\Element;
use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * The live components a page renders from one line of a template - the sections under the details of a record, on the
 * page or placed by its layout, and the widgets of a dashboard - have ids of their own, the same on every render, in
 * every theme. Under the details and on a dashboard, each is a component of its own, which LiveComponent numbers from 0
 * again, so they had one id; placed by the layout they are inside Crud:Details, and keep ids of their own with the key
 * too. A plain Twig section or widget is not given the key that tells them apart.
 */
final class LiveComponentIdsTest extends PanelTestCase
{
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
    public function testTheLiveSectionsUnderTheDetailsHaveIdsOfTheirOwn(string $theme): void
    {
        $this->theme = $theme;
        $id = $this->meter();

        $this->assertSections('/meters/' . $id, false);
    }

    #[DataProvider('themes')]
    public function testTheLiveSectionsPlacedByTheLayoutHaveIdsOfTheirOwn(string $theme): void
    {
        $this->theme = $theme;
        $id = $this->meter();

        $this->assertSections('/placed-meters/' . $id, true);
    }

    #[DataProvider('themes')]
    public function testTheLiveWidgetsOfADashboardHaveIdsOfTheirOwn(string $theme): void
    {
        $this->theme = $theme;
        $this->boot();
        $this->seed();
        $layouts = $this->container()->get(DashboardLayouts::class);
        self::assertInstanceOf(DashboardLayouts::class, $layouts);
        $layouts->save(null, 'panel', [
            new WidgetPlacement('first', 'panel.note', 0, 0, 3, 2),
            new WidgetPlacement('clock', 'panel.clock', 3, 0, 3, 2),
            new WidgetPlacement('second', 'panel.note', 6, 0, 3, 2),
        ]);

        $page = $this->page('/');
        $ids = $this->liveIds($page);

        $notes = $this->elements($page, '.grid-stack-item [data-live-name-value="Panel:NoteWidget"]');
        self::assertCount(2, $notes);
        self::assertNotSame($notes[0]->getAttribute('id'), $notes[1]->getAttribute('id'));
        // The clock is a plain Twig widget.
        self::assertCount(1, $this->elements($page, '.grid-stack-item[data-widget="panel.clock"]'));
        self::assertSame([], $this->elements($page, '[key]'), 'A key is no attribute.');
        self::assertSame(array_unique($ids), $ids, 'Every live component has an id of its own.');
        self::assertSame($ids, $this->liveIds($this->page('/')), 'The same ids on the next render.');
    }

    /**
     * The two live sections and the plain one of a meter (MeterSections) on its details page, under the details or
     * placed among them by the layout: the live ones with ids of their own, the same on the next render, and no "key"
     * as an attribute anywhere.
     */
    private function assertSections(string $uri, bool $placed): void
    {
        $page = $this->page($uri);
        $ids = $this->liveIds($page);

        $live = $this->elements($page, '[data-section="readings"], [data-section="faults"]');
        self::assertCount(2, $live);
        self::assertSame('App:MeterReadings', $live[0]->getAttribute('data-live-name-value'));
        self::assertSame('App:MeterFaults', $live[1]->getAttribute('data-live-name-value'));
        self::assertCount($placed ? 3 : 0, $this->elements($page, '.crud-details [data-section]'));
        self::assertNotSame($live[0]->getAttribute('id'), $live[1]->getAttribute('id'));
        self::assertSame(array_unique($ids), $ids, 'Every live component has an id of its own.');
        self::assertSame($ids, $this->liveIds($this->page($uri)), 'The same ids on the next render.');

        $plain = $this->elements($page, '[data-section="seal"]');
        self::assertCount(1, $plain);
        self::assertFalse($plain[0]->hasAttribute('data-controller'), 'Not a live component.');
        self::assertSame([], $this->elements($page, '[key]'), 'A key is no attribute.');
    }

    /** A meter, in a kernel drawing with the theme of the test: its id. */
    private function meter(): string
    {
        $this->boot();
        $this->seed();
        $meter = new Meter('M-0042');
        $entities = $this->entities();
        $entities->persist($meter);
        $entities->flush();
        $entities->clear();

        return (string) $meter->id;
    }

    /**
     * The ids of the live components of a page, in their order.
     *
     * @return list<string>
     */
    private function liveIds(string $html): array
    {
        $ids = [];
        foreach ($this->elements($html, '[data-controller~="live"]') as $component) {
            $id = $component->getAttribute('id');
            self::assertNotNull($id, (string) $component->getAttribute('data-live-name-value'));
            $ids[] = $id;
        }
        self::assertNotSame([], $ids);

        return $ids;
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
        $elements = [];
        foreach (HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelectorAll($selector) as $element) {
            $elements[] = $element;
        }

        return $elements;
    }
}
