<?php

declare(strict_types=1);

namespace Byfareska\Crud\Twig;

use Byfareska\Crud\Attribute\AsCrud;
use Byfareska\Crud\Resource\CrudReturn;
use Byfareska\Crud\Resource\CurrentListState;
use Twig\Attribute\AsTwigFunction;

final readonly class CrudReturnExtension
{
    public function __construct(
        private CrudReturn $return,
        private ?CurrentListState $list = null,
    ) {
    }

    /**
     * The address the pages of a record lead back to - see CrudReturn - to the list as the record was opened from it.
     */
    #[AsTwigFunction('crud_return_url')]
    public function url(AsCrud $crud, ?string $id = null): string
    {
        return $this->return->url($crud, $id, $this->list?->get());
    }

    /**
     * What a link to a page of a record adds to the parameters of its route, so the way back of that page leads to the
     * list as it is (in a list) or as the page was opened from it: {return: '...'}, or nothing - see CurrentListState.
     * `path(crud.route('show'), crud.recordParameters(id, crud_return_query()))`
     *
     * @return array<string, string>
     */
    #[AsTwigFunction('crud_return_query')]
    public function query(): array
    {
        return $this->list?->parameters() ?? [];
    }
}
