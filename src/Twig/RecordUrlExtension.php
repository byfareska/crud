<?php

declare(strict_types=1);

namespace Byfareska\Crud\Twig;

use Byfareska\Crud\Routing\RecordUrls;
use Twig\Attribute\AsTwigFunction;

final readonly class RecordUrlExtension
{
    public function __construct(private RecordUrls $urls)
    {
    }

    /**
     * The absolute address of a page of a record, for an e-mail or a notification - see RecordUrls:
     * `crud_record_url('order', order.id)`, `crud_record_url(['order', 'my_order'], order.id, 'edit')`.
     *
     * @param string|non-empty-list<string> $resource
     * @param array<string, mixed> $parameters
     */
    #[AsTwigFunction('crud_record_url')]
    public function url(
        string|array $resource,
        mixed $id = null,
        string $page = 'show',
        array $parameters = [],
        bool $absolute = true,
    ): string {
        return $this->urls->url($resource, $id, $page, $parameters, $absolute);
    }
}
