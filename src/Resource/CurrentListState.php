<?php

declare(strict_types=1);

namespace Byfareska\Crud\Resource;

use Byfareska\Crud\Component\Crud\CrudList;
use Byfareska\Crud\Routing\LocalUrl;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Service\ResetInterface;
use Symfony\UX\TwigComponent\Event\PostRenderEvent;
use Symfony\UX\TwigComponent\Event\PreRenderEvent;

/**
 * The list the links to the pages of a record lead back to (?return=, a {@see ListState}), in what is drawn now:
 *
 * - while a list is drawn (Crud:List, and a list of a resource's own) its state as it is after this request - also
 *   after a live action changed its page, filters or order without loading the page; none for a list that keeps its
 *   state to itself (CrudList::$inUrl, $urlPrefix: on the page of a record, beside a dashboard...);
 * - else the one the page was opened with (?return= of its address) - in a live request of a component of the page
 *   (a form saved, a record deleted) the address the browser has (X-Live-Url).
 *
 * What the browser sends is taken only as the query of a list (ListState::fromQuery()), else not at all: the way back
 * is then the list from its start, as without it. The links of the pages of a record carry it on (crud_return_query(),
 * the buttons of DetailsAction, EditAction, DuplicateAction and of the pages of #[AsCrudPage]), and the way back gets
 * it (CrudReturn).
 */
final class CurrentListState implements ResetInterface
{
    /** The header with the address of the page a live request comes from. */
    private const string LIVE_URL = 'X-Live-Url';

    /**
     * The lists being drawn, the innermost last: the component, and its state once asked (false = not yet).
     *
     * @var list<array{CrudList, ListState|null|false}>
     */
    private array $drawn = [];

    public function __construct(
        private readonly RequestStack $requests,
    ) {
    }

    public function get(): ?ListState
    {
        if ($this->drawn !== []) {
            $last = array_key_last($this->drawn);
            // Asked while its template is drawn: after the listeners before it completed its filters.
            if ($this->drawn[$last][1] === false) {
                $state = $this->drawn[$last][0]->getReturnState();
                $this->drawn[$last][1] = $state?->isEmpty() === false ? $state : null;
            }

            return $this->drawn[$last][1];
        }

        $request = $this->requests->getMainRequest();
        if (!$request instanceof Request) {
            return null;
        }
        // all(): a parameter given as an array (?return[]=) is no state, not an error.
        $query = $request->query->all()[ListState::PARAMETER] ?? null;
        if ($query === null && ($page = LocalUrl::of($request->headers->get(self::LIVE_URL), $request)) !== null) {
            parse_str((string) parse_url($page, PHP_URL_QUERY), $parameters);
            $query = $parameters[ListState::PARAMETER] ?? null;
        }
        $state = ListState::fromQuery($query);

        return $state?->isEmpty() === false ? $state : null;
    }

    /**
     * What a link to a page of the record adds to its parameters: ['return' => '...'], or nothing.
     *
     * @return array<string, string>
     */
    public function parameters(): array
    {
        $query = $this->get()?->query() ?? '';

        return $query === '' ? [] : [ListState::PARAMETER => $query];
    }

    #[AsEventListener]
    public function onPreRender(PreRenderEvent $event): void
    {
        $component = $event->getComponent();
        if ($component instanceof CrudList) {
            $this->drawn[] = [$component, false];
        }
    }

    #[AsEventListener]
    public function onPostRender(PostRenderEvent $event): void
    {
        $component = $event->getMountedComponent()->getComponent();
        $last = array_key_last($this->drawn);
        if ($last !== null && $this->drawn[$last][0] === $component) {
            array_pop($this->drawn);
        }
    }

    public function reset(): void
    {
        $this->drawn = [];
    }
}
