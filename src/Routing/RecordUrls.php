<?php

declare(strict_types=1);

namespace Byfareska\Crud\Routing;

use Byfareska\Crud\Attribute\AsCrud;
use Byfareska\Crud\Panel\Scope;
use Byfareska\Crud\Resource\CrudRegistry;
use Byfareska\Crud\Resource\IdMapper;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * The address of a page of a record - its details, its form, a page of #[AsCrudPage] - or of a resource (its list, its
 * add form), for a notification, an e-mail, a message of a worker or a command: anywhere, a request or not.
 *
 *     $this->recordUrls->url('order', $order->id);                  // https://shop.example.com/admin/orders/7
 *     $this->recordUrls->url(['order', 'my_order'], $order->id);    // the one of the panel of the page, or chosen
 *
 * A resource is in one panel and its routes are of that panel (crud_<name>_show): its prefix and host. For a record
 * in resources of several panels, name them all: on a page of one of those panels its own is taken, elsewhere the one
 * of the panel {@see RecordScopeResolver} chooses (byfareska_crud.default_scope), else the first.
 *
 * The address is absolute by default: outside of a request its scheme and host are those of the router's context -
 * framework.router.default_uri - or of the host of the route import of the panel. The parameters of the import's
 * prefix and host (/{tenant}/admin) are those of the page ({@see PageParameters}: a job runs within those it carried,
 * PageParameters::within()), or given in $parameters.
 */
final readonly class RecordUrls
{
    public function __construct(
        private CrudRegistry $registry,
        private UrlGeneratorInterface $router,
        private RequestStack $requestStack,
        private RecordScopeResolver $scopes,
        private IdMapper $ids,
        private PageParameters $pageParameters,
    ) {
    }

    /**
     * @param string|non-empty-list<string> $resource the name of the resource, or those of the record in several
     *     panels
     * @param mixed $id the id of the record (an int, a string, a Uuid...: IdMapper); null for a page of the resource
     *     ("list", "new") and for one's own record
     * @param string $page "show", "edit", "list", "new" or the name of a page of #[AsCrudPage]
     * @param array<string, mixed> $parameters more of the address: those of its path and prefix, its query
     *
     * @throws InvalidArgumentException when there is no such resource, or the id is none
     * @throws ExceptionInterface when the resource has no such page, or a parameter of the address is missing
     */
    public function url(
        string|array $resource,
        mixed $id = null,
        string $page = 'show',
        array $parameters = [],
        bool $absolute = true,
    ): string {
        $crud = $this->resourceOf($resource);
        if ($id !== null) {
            $id = $this->ids->toId($id) ?? throw new InvalidArgumentException(sprintf(
                'A link to a record of "%s": %s is no id.',
                $crud->name,
                get_debug_type($id),
            ));
        }

        // The parameters of the page asked for are those of the context already; those a job carried are not.
        $context = $this->router->getContext();
        $before = $context->getParameters();
        $context->setParameters($before + $this->pageParameters->all());
        try {
            return $this->router->generate(
                $crud->route($page),
                $id !== null ? $crud->recordParameters($id, $parameters) : $parameters,
                $absolute ? UrlGeneratorInterface::ABSOLUTE_URL : UrlGeneratorInterface::ABSOLUTE_PATH,
            );
        } finally {
            $context->setParameters($before);
        }
    }

    /**
     * The resource a link goes to: the only one named, else the one of the panel of the page, else the one of the panel
     * chosen, else the first.
     *
     * @param string|non-empty-list<string> $resource
     *
     * @throws InvalidArgumentException
     */
    public function resourceOf(string|array $resource): AsCrud
    {
        $declared = $this->registry->declared();
        $resources = [];
        foreach ((array) $resource as $name) {
            $resources[] = $declared[$name]
                ?? throw new InvalidArgumentException(sprintf('There is no CRUD resource "%s".', $name));
        }
        if (count($resources) === 1) {
            return $resources[0];
        }

        $current = $this->requestStack->getMainRequest()?->attributes->get(Scope::ATTRIBUTE);
        $scope = is_string($current) && $current !== '' ? $current : null;
        foreach ([$scope, $this->scopes->scopeOf($resources)] as $panel) {
            foreach ($resources as $crud) {
                if ($panel !== null && $crud->scope === $panel) {
                    return $crud;
                }
            }
        }

        return $resources[0];
    }
}
