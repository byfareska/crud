<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional;

use Byfareska\Crud\Tests\Functional\App\Entity\Ticket;
use Byfareska\Crud\Theme\Themes;
use Dom\Element;
use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * The preview drawer of a list is closed when its record goes away through an action of the list - deleted, deleted in
 * bulk, or out of the list after an action of its own - the same in every theme. The browser reads whether a drawer is
 * open only when it appears, so the answer tells it (crud-preview:close): rendered closed, the drawer would stay open,
 * showing placeholders over the list. What is done to another record leaves the drawer as it is.
 */
final class PreviewDrawerTest extends PanelTestCase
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
    public function testDeletingThePreviewedRecordClosesTheDrawer(string $theme): void
    {
        [$previewed, $other] = $this->tickets($theme);

        [$events, $open] = $this->act($previewed, 'delete', ['id' => $previewed]);

        self::assertContains('crud-preview:close', $events);
        self::assertContains('toast:show', $events);
        self::assertSame('false', $open);
        self::assertSame([$other], $this->ticketIds());
    }

    #[DataProvider('themes')]
    public function testDeletingAnotherRecordKeepsTheDrawerOpen(string $theme): void
    {
        [$previewed, $other] = $this->tickets($theme);

        [$events, $open] = $this->act($previewed, 'delete', ['id' => $other]);

        self::assertNotContains('crud-preview:close', $events);
        self::assertContains('toast:show', $events);
        self::assertSame('true', $open);
        self::assertSame([$previewed], $this->ticketIds());
    }

    #[DataProvider('themes')]
    public function testABulkActionThatTakesThePreviewedRecordClosesTheDrawer(string $theme): void
    {
        [$previewed, $other] = $this->tickets($theme);

        [$events, $open] = $this->act($previewed, 'bulk', ['name' => 'delete'], [$previewed]);
        self::assertContains('crud-preview:close', $events);
        self::assertContains('toast:show', $events);
        self::assertSame('false', $open);
        self::assertSame([$other], $this->ticketIds());
    }

    #[DataProvider('themes')]
    public function testABulkActionOnOtherRecordsKeepsTheDrawerOpen(string $theme): void
    {
        [$previewed, $other] = $this->tickets($theme);

        [$events, $open] = $this->act($previewed, 'bulk', ['name' => 'delete'], [$other]);
        self::assertNotContains('crud-preview:close', $events);
        self::assertContains('toast:show', $events);
        self::assertSame('true', $open);
        self::assertSame([$previewed], $this->ticketIds());
    }

    #[DataProvider('themes')]
    public function testAnActionAfterWhichThePreviewedRecordLeavesTheListClosesTheDrawer(string $theme): void
    {
        [$previewed, $other] = $this->tickets($theme);

        // Closed, the ticket is no longer of the panel (OpenTickets).
        [$events, $open] = $this->act($previewed, 'run', ['name' => 'close', 'id' => $previewed]);
        self::assertContains('crud-preview:close', $events);
        self::assertContains('toast:show', $events);
        self::assertSame('false', $open);
        self::assertSame([$previewed, $other], $this->ticketIds(), 'Closed, not deleted.');
    }

    #[DataProvider('themes')]
    public function testAnActionOnAnotherRecordKeepsTheDrawerOpen(string $theme): void
    {
        [$previewed, $other] = $this->tickets($theme);

        [$events, $open] = $this->act($previewed, 'run', ['name' => 'close', 'id' => $other]);
        self::assertNotContains('crud-preview:close', $events);
        self::assertContains('toast:show', $events);
        self::assertSame('true', $open);
    }

    /**
     * Two open tickets, in a kernel drawing with the theme of the test.
     *
     * @return array{string, string} the ids of the one to preview and of another
     */
    private function tickets(string $theme): array
    {
        $this->theme = $theme;
        $this->boot();
        $this->seed();
        $entities = $this->entities();
        $previewed = new Ticket('The meter shows nothing');
        $other = new Ticket('A second bill came');
        $entities->persist($previewed);
        $entities->persist($other);
        $entities->flush();
        $entities->clear();

        return [(string) $previewed->id, (string) $other->id];
    }

    /**
     * Opens the list with a record in its drawer, then does a live action of the list as LiveComponent's script sends
     * it, with the records chosen.
     *
     * @param array<string, string> $args
     * @param list<string> $selected
     *
     * @return array{list<string>, string|null} the events the answer has the browser dispatch, and whether its drawer
     *     is open
     */
    private function act(string $previewed, string $action, array $args, array $selected = []): array
    {
        $address = '/tickets?preview=' . $previewed;
        $this->useTheme();
        $page = $this->list($this->request($address));
        self::assertSame('true', $this->drawer($page)->getAttribute('data-overlay-open-value'));

        $props = json_decode((string) $page->getAttribute('data-live-props-value'), true, 512, JSON_THROW_ON_ERROR);
        $request = Request::create('/_crud/Crud:List/' . $action, 'POST', ['data' => json_encode([
            'props' => $props,
            'updated' => $selected === [] ? [] : ['selected' => $selected],
            'args' => $args,
        ], JSON_THROW_ON_ERROR)]);
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        $request->headers->set('Accept', 'application/vnd.live-component+html');
        $request->headers->set('X-Live-Url', $address);
        $this->useTheme();
        $response = $this->handle($request);
        self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());

        $answer = $this->list((string) $response->getContent());
        $dispatched = $answer->getAttribute('data-live-events-to-dispatch-value');
        $events = [];
        if ($dispatched !== null) {
            $decoded = json_decode($dispatched, true, 512, JSON_THROW_ON_ERROR);
            self::assertIsArray($decoded);
            foreach ($decoded as $event) {
                self::assertIsArray($event);
                self::assertIsString($event['event'] ?? null);
                $events[] = $event['event'];
            }
        }

        return [$events, $this->drawer($answer)->getAttribute('data-overlay-open-value')];
    }

    /**
     * The ids of the tickets there are, open or closed.
     *
     * @return list<string>
     */
    private function ticketIds(): array
    {
        $ids = [];
        foreach ($this->entities()->getRepository(Ticket::class)->findAll() as $ticket) {
            $ids[] = (string) $ticket->id;
        }

        return $ids;
    }

    /** The list component of a page, or the root of a live answer. */
    private function list(string $html): Element
    {
        $list = HTMLDocument::createFromString($html, LIBXML_NOERROR)
            ->querySelector('[data-live-name-value="Crud:List"]');
        self::assertInstanceOf(Element::class, $list, 'The list is not there.');

        return $list;
    }

    /** The preview drawer of a list: what is closed sends closePreview. */
    private function drawer(Element $list): Element
    {
        $drawers = $list->querySelectorAll('[data-live-action-param="closePreview"][data-overlay-open-value]');
        self::assertCount(1, $drawers);
        $drawer = $drawers->item(0);
        self::assertInstanceOf(Element::class, $drawer);

        return $drawer;
    }

    /** The theme of the test, chosen after the kernel has reset its services for the next request. */
    private function useTheme(): void
    {
        $kernel = $this->container()->get('kernel');
        self::assertInstanceOf(KernelInterface::class, $kernel);
        $kernel->boot();
        $themes = $this->container()->get(Themes::class);
        self::assertInstanceOf(Themes::class, $themes);
        $themes->use($this->theme);
    }
}
