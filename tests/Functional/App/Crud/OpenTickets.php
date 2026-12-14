<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional\App\Crud;

use Byfareska\Crud\Driver\Doctrine\DoctrineQuery;
use Byfareska\Crud\Driver\Doctrine\DoctrineScope;

/**
 * Only the open tickets are of the panel: a closed one leaves the list, and cannot be found by its id.
 */
final readonly class OpenTickets implements DoctrineScope
{
    public function resource(): string
    {
        return 'ticket';
    }

    public function apply(DoctrineQuery $query): void
    {
        $query->query->andWhere(sprintf('%s = false', $query->path('closed')));
    }
}
