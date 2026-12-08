<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Resource;

use Byfareska\Crud\Component\Crud\CrudList;
use Byfareska\Crud\Resource\CurrentListState;
use Byfareska\Crud\Resource\ListState;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Symfony\UX\TwigComponent\ComponentMetadata;
use Symfony\UX\TwigComponent\Event\PostRenderEvent;
use Symfony\UX\TwigComponent\Event\PreRenderEvent;
use Symfony\UX\TwigComponent\MountedComponent;
use Twig\Runtime\EscaperRuntime;

final class CurrentListStateTest extends TestCase
{
    private const string LEFT = 'filters%5Bquery%5D=jan&page=2';

    public function testThePageGivesTheListItWasOpenedFrom(): void
    {
        $current = $this->current(Request::create('/users/7?return=' . urlencode(self::LEFT)));

        self::assertEquals(new ListState(2, filters: ['query' => 'jan']), $current->get());
        self::assertSame(['return' => self::LEFT], $current->parameters());
    }

    public function testALiveRequestGivesTheOneOfTheAddressOfItsPage(): void
    {
        $request = Request::create('/_crud/Crud:Form/save', 'POST');
        $request->headers->set('X-Live-Url', '/users/7/edit?tab=main&return=' . urlencode(self::LEFT));

        self::assertEquals(new ListState(2, filters: ['query' => 'jan']), $this->current($request)->get());
    }

    public function testWhatIsNotTheStateOfAListIsNone(): void
    {
        foreach (
            [
                '/users/7',
                '/users/7?return=',
                '/users/7?return=' . urlencode('https://evil.example/'),
                '/users/7?return=' . urlencode('//evil.example'),
                '/users/7?return=' . urlencode('page=2&next=/admin'),
                '/users/7?return[page]=2',
                // The list from its start: nothing to carry.
                '/users/7?return=page%3D1',
            ] as $uri
        ) {
            $current = $this->current(Request::create($uri));
            self::assertNull($current->get(), $uri);
            self::assertSame([], $current->parameters(), $uri);
        }

        // An address of another site in the header is not the page.
        $request = Request::create('/_crud/Crud:Form/save', 'POST');
        $request->headers->set('X-Live-Url', 'https://evil.example/users/7?return=' . urlencode(self::LEFT));
        self::assertNull($this->current($request)->get());
        self::assertNull(new CurrentListState(new RequestStack())->get());
    }

    public function testWhileAListIsDrawnItIsItsState(): void
    {
        $current = $this->current(Request::create('/users/7?return=' . urlencode(self::LEFT)));
        $list = $this->list(new ListState(3, sort: 'name'));
        $embedded = $this->list(null);

        $current->onPreRender($this->preRender($list));
        self::assertEquals(new ListState(3, sort: 'name'), $current->get());
        // A list in it that keeps its state to itself: none - not the page's either.
        $current->onPreRender($this->preRender($embedded));
        self::assertNull($current->get());
        // Something else drawn in it does not change it.
        $current->onPreRender($this->preRender(new stdClass()));
        $current->onPostRender($this->postRender(new stdClass()));
        self::assertNull($current->get());
        $current->onPostRender($this->postRender($embedded));
        self::assertEquals(new ListState(3, sort: 'name'), $current->get());
        $current->onPostRender($this->postRender($list));

        self::assertEquals(new ListState(2, filters: ['query' => 'jan']), $current->get());
    }

    public function testTheNextRequestStartsWithNoListDrawn(): void
    {
        $current = $this->current(Request::create('/users'));
        $current->onPreRender($this->preRender($this->list(new ListState(3))));

        $current->reset();

        self::assertNull($current->get());
    }

    private function current(Request $request): CurrentListState
    {
        $requests = new RequestStack();
        $requests->push($request);

        return new CurrentListState($requests);
    }

    private function list(?ListState $state): CrudList
    {
        $list = $this->createStub(CrudList::class);
        $list->method('getReturnState')->willReturn($state);

        return $list;
    }

    private function preRender(object $component): PreRenderEvent
    {
        return new PreRenderEvent(
            $this->mounted($component),
            new ComponentMetadata(['key' => 'Crud:List', 'template' => 'list.html.twig']),
            [],
        );
    }

    private function postRender(object $component): PostRenderEvent
    {
        return new PostRenderEvent($this->mounted($component));
    }

    private function mounted(object $component): MountedComponent
    {
        return new MountedComponent('Crud:List', $component, new ComponentAttributes([], new EscaperRuntime()));
    }
}
