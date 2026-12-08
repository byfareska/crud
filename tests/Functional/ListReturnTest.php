<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional;

use Twig\Environment;
use Symfony\Component\HttpFoundation\RequestStack;
use Byfareska\Crud\Resource\ListState;
use Byfareska\Crud\Tests\Functional\App\Entity\Contract;
use Byfareska\Crud\Tests\Functional\App\Entity\Customer;
use Byfareska\Crud\Theme\Themes;
use Dom\Element;
use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * The pages of a record lead back to the list as it was left (?return=, ListState): its links carry its page, filters
 * and order - also once a live action changed them - the pages of the record carry them on, and their way back, a
 * save and a delete lead there. What the address says otherwise is not taken: the way back is the list from its start.
 */
final class ListReturnTest extends PanelTestCase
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
    public function testARecordOpenedFromAListFilteredOnItsSecondPageLeadsBackThere(string $theme): void
    {
        $this->theme = $theme;
        // The first cell leads to the details, not to the preview.
        $this->boot('pl', ['preview' => false]);
        $customer = $this->contracts();
        $list = '/contracts/page/2?' . http_build_query(['filters' => ['customer' => $customer], 'sort' => '-number']);
        // As the list has the filter of a relation: in its parts.
        $filters = ['customer' => ['comparison' => 'eq', 'value' => (string) $customer]];
        $expected = new ListState(2, sort: '-number', filters: $filters);

        $page = $this->page($list);
        self::assertEquals($expected, ListState::fromQuery($this->attribute($page, '.crud-list', 'data-crud-return')));
        self::assertSame('contract', $this->attribute($page, '.crud-list', 'data-crud-return-of'));
        // The first cell and the actions of the row (details, edit), all of the first record of the second page.
        $links = $this->links($page, 'tbody tr:first-child a[href]');
        self::assertCount(3, array_filter($links, static fn (string $href): bool => str_contains($href, '?return=')));
        $show = $links[0];
        self::assertMatchesRegularExpression('~^/contracts/\d+\?return=~', $show);
        self::assertEquals($expected, $this->carried($show));
        // "New" and the pages of the list lead there with the list as it is when they are followed.
        $new = $this->attribute($page, 'a[href="/contracts/new"]', 'data-return-link-list-value');
        self::assertSame('contract', $new);

        // The details: "back" is the list as it was left; "edit" carries it on.
        $details = $this->page($show);
        $back = '/contracts/page/2?' . http_build_query(['filters' => $filters, 'sort' => '-number']);
        self::assertContains($back, $this->links($details, 'a[href]'));
        $edit = array_values(array_filter(
            $this->links($details, 'a[href*="/edit"]'),
            static fn (string $href): bool => str_starts_with($href, '/contracts/'),
        ));
        self::assertNotSame([], $edit);
        self::assertEquals($expected, $this->carried($edit[0]));

        // The form: "back" too, and the details carry it on.
        $form = $this->page($edit[0]);
        self::assertContains($back, $this->links($form, 'a[href]'));
        $toDetails = array_values(array_filter(
            $this->links($form, 'a[href^="/contracts/"]'),
            static fn (string $href): bool => preg_match('~^/contracts/\d+\?~', $href) === 1,
        ));
        self::assertNotSame([], $toDetails);
        self::assertEquals($expected, $this->carried($toDetails[0]));
    }

    public function testTheLinksOfTheListAreThoseOfItsStateAfterALiveAction(): void
    {
        $this->boot('pl', ['preview' => false]);
        $customer = $this->contracts();
        $props = $this->props($this->page('/contracts/page/2?filters%5Bcustomer%5D=' . $customer), 'Crud:List');

        // Ordered by a click on the heading of a column: the first page, in that order, with the filters.
        $page = (string) $this->live('/_crud/Crud:List/sortBy', $props, ['field' => 'number'], '/contracts/page/2')
            ->getContent();

        $filters = ['customer' => ['comparison' => 'eq', 'value' => (string) $customer]];
        $expected = new ListState(1, sort: 'number', filters: $filters);
        self::assertEquals($expected, ListState::fromQuery($this->attribute($page, '.crud-list', 'data-crud-return')));
        self::assertEquals($expected, $this->carried($this->links($page, 'tbody tr:first-child a[href]')[0]));
    }

    public function testAListThatKeepsItsStateToItselfLeavesItOutOfItsLinks(): void
    {
        $this->boot('pl', ['preview' => false]);
        $this->contracts();
        $twig = $this->container()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $requests = $this->container()->get('request_stack');
        self::assertInstanceOf(RequestStack::class, $requests);
        // On a page of a record opened from a list: neither that list nor this one goes into its links.
        $requests->push(Request::create('/customers/1?return=' . urlencode('page=2')));

        $html = $twig->createTemplate("{{ component('Crud:List', {resource: 'contract', inUrl: false}) }}")->render();

        self::assertNotSame([], $this->links($html, 'tbody a[href]'));
        foreach ($this->links($html, 'tbody a[href]') as $href) {
            self::assertStringNotContainsString('return=', $href);
        }
        self::assertSame([], $this->elements($html, '[data-crud-return]'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function tampered(): iterable
    {
        yield 'another site' => ['?return=' . urlencode('https://evil.example/contracts')];
        yield 'an address of no scheme' => ['?return=' . urlencode('//evil.example')];
        yield 'a path' => ['?return=' . urlencode('/admin?page=2')];
        yield 'a backslash' => ['?return=' . urlencode('/\\evil.example')];
        yield 'another parameter' => ['?return=' . urlencode('page=2&next=https://evil.example')];
        yield 'an array' => ['?return%5Bpage%5D=2'];
        yield 'too long' => ['?return=' . urlencode('filters[number]=' . str_repeat('1', ListState::MAX_LENGTH))];
    }

    #[DataProvider('tampered')]
    public function testWhatIsNotTheStateOfAListIsNotTaken(string $query): void
    {
        $this->boot();
        $id = (string) $this->seed()->id;

        foreach (['/contracts/' . $id, '/contracts/' . $id . '/edit', '/contracts/new'] as $uri) {
            $links = $this->links($this->page($uri . $query), 'a[href]');
            self::assertContains('/contracts', $links, $uri);
            foreach ($links as $href) {
                self::assertStringNotContainsString('evil', $href, $uri);
                self::assertStringNotContainsString('return=', $href, $uri);
            }
        }
    }

    public function testASaveAndADeleteLeadToTheListAsItWasLeft(): void
    {
        $this->boot();
        $customer = $this->contracts();
        $left = http_build_query(['filters' => ['customer' => $customer], 'page' => 2]);
        $id = (string) $this->entities()->getRepository(Contract::class)->findOneBy([])?->id;
        $edit = '/contracts/' . $id . '/edit?return=' . urlencode($left);
        $list = '/contracts/page/2?' . http_build_query(['filters' => ['customer' => $customer]]);

        // "Save" leads to the form again (byfareska_crud.form.save), which keeps the way back.
        $saved = $this->live('/_crud/Crud:Form/save', $this->props($this->page($edit), 'Crud:Form'), [], $edit);
        self::assertSame($edit, $this->redirect($saved));
        $back = $this->live(
            '/_crud/Crud:Form/save',
            $this->props($this->page($edit), 'Crud:Form'),
            ['then' => 'return'],
            $edit,
        );
        self::assertSame($list, $this->redirect($back));

        $show = '/contracts/' . $id . '?return=' . urlencode($left);
        $deleted = $this->live('/_crud/Crud:Delete/delete', $this->props($this->page($show), 'Crud:Delete'), [], $show);
        self::assertSame($list, $this->redirect($deleted));
    }

    /**
     * Twenty contracts of one customer, numbered 01-20 (two pages of 15), and the id of the customer.
     */
    private function contracts(): int
    {
        $customer = $this->seed()->customer;
        $entities = $this->entities();
        $customer = $entities->find(Customer::class, $customer->id);
        self::assertInstanceOf(Customer::class, $customer);
        for ($number = 2; $number <= 20; ++$number) {
            $entities->persist(new Contract(sprintf('C%02d', $number), $customer));
        }
        $entities->flush();
        $entities->clear();

        return (int) $customer->id;
    }

    /** The list a link carries. */
    private function carried(string $href): ?ListState
    {
        parse_str((string) parse_url($href, PHP_URL_QUERY), $query);

        return ListState::fromQuery($query[ListState::PARAMETER] ?? null);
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
     * The addresses of the links a CSS selector finds, in order.
     *
     * @return list<string>
     */
    private function links(string $html, string $selector): array
    {
        return array_map(
            static fn (Element $link): string => (string) $link->getAttribute('href'),
            $this->elements($html, $selector),
        );
    }

    private function attribute(string $html, string $selector, string $attribute): ?string
    {
        $element = $this->elements($html, $selector)[0] ?? null;
        self::assertInstanceOf(Element::class, $element, $selector);

        return $element->getAttribute($attribute);
    }

    /**
     * @return list<Element>
     */
    private function elements(string $html, string $selector): array
    {
        return array_values(iterator_to_array(
            HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelectorAll($selector),
        ));
    }

    private function props(string $html, string $component): string
    {
        $props = $this->attribute($html, sprintf('[data-live-name-value="%s"]', $component), 'data-live-props-value');

        return (string) $props;
    }

    /** Where a live action sent the browser. */
    private function redirect(Response $response): ?string
    {
        self::assertContains($response->getStatusCode(), [204, 302, 303], (string) $response->getContent());

        return $response->headers->get('Location');
    }

    /**
     * A live request as LiveComponent's script sends it, from the page at $page.
     *
     * @param array<string, string> $args
     */
    private function live(string $uri, string $props, array $args, string $page): Response
    {
        $request = Request::create($uri, 'POST', ['data' => json_encode([
            'props' => json_decode($props, true),
            'args' => $args,
        ], JSON_THROW_ON_ERROR)]);
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        $request->headers->set('Accept', 'application/vnd.live-component+html');
        $request->headers->set('X-Live-Url', $page);

        return $this->handle($request);
    }
}
