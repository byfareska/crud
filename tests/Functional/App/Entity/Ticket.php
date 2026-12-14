<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional\App\Entity;

use Byfareska\Crud\Action\BulkDeleteAction;
use Byfareska\Crud\Action\RunAction;
use Byfareska\Crud\Attribute\AsCrud;
use Byfareska\Crud\Driver\Doctrine\DoctrineSource;
use Byfareska\Crud\Tests\Functional\App\Crud\CloseTicket;
use Doctrine\ORM\Mapping as ORM;

/**
 * A ticket of a help desk, deleted in bulk, or closed by its action (CloseTicket) - after which it is no longer of the
 * panel (OpenTickets).
 */
#[ORM\Entity]
#[AsCrud(
    name: 'ticket',
    path: '/tickets',
    icon: 'ticket',
    source: new DoctrineSource(Ticket::class),
    columns: ['title'],
    details: ['title'],
    actions: [new RunAction('close', 'check2', CloseTicket::class)],
    bulkActions: [new BulkDeleteAction()],
)]
class Ticket
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\Column]
    public bool $closed = false;

    public function __construct(
        #[ORM\Column]
        public string $title,
    ) {
    }
}
