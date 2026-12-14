<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional\App\Crud;

use Byfareska\Crud\Action\BulkResult;
use Byfareska\Crud\Action\RecordActionRunner;
use Byfareska\Crud\Action\RunAction;
use Byfareska\Crud\Resource\RecordView;
use Byfareska\Crud\Tests\Functional\App\Entity\Ticket;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Closes a ticket: from then on the panel no longer has it (OpenTickets), though it is not deleted.
 */
final readonly class CloseTicket implements RecordActionRunner
{
    public function __construct(private EntityManagerInterface $entities)
    {
    }

    public function run(RunAction $action, RecordView $record, ?string $input): ?BulkResult
    {
        $ticket = $this->entities->find(Ticket::class, (int) $record->id);
        if ($ticket instanceof Ticket) {
            $ticket->closed = true;
            $this->entities->flush();
        }

        return null;
    }
}
