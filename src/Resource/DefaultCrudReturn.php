<?php

declare(strict_types=1);

namespace Byfareska\Crud\Resource;

use Byfareska\Crud\Attribute\AsCrud;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Where the pages of a record lead back to (their "back" button, the page after a save and after a delete): the list
 * of the resource, or - for one listed in another resource's list (CrudListedIn) - that list filtered by the record;
 * for one's own record (AsCrud::$own) its page. After a delete the list is not filtered by the record that is gone.
 *
 * The list as the record was opened from it ({@see ListState}, ?return=): its page, size, order and filters - of a
 * CrudListedIn resource with the filter of the record over them, from the first page when that is another one. The
 * pages a save leads to (AfterSave::Edit, Show, New) carry it on. Only the query of the list is taken from there: the
 * address is always that of the list, made by the router.
 */
final readonly class DefaultCrudReturn implements CrudSaveReturn
{
    public function __construct(
        private CrudRegistry $registry,
        private UrlGeneratorInterface $urls,
    ) {
    }

    /**
     * @param string|null $id the record; null = none (a new one not saved): the list without the filter
     */
    public function url(AsCrud $crud, ?string $id = null, ?ListState $list = null): string
    {
        if ($crud->own) {
            return $this->urls->generate($crud->ownPage());
        }

        $listedIn = $crud->listedIn;
        if (!$listedIn instanceof CrudListedIn) {
            return $this->urls->generate($crud->route('list'), $list?->parameters() ?? []);
        }

        $list ??= new ListState();

        return $this->urls->generate(
            $this->registry->get($listedIn->resource)->route('list'),
            ($id === null || $id === '' ? $list : $list->withFilter($listedIn->filter, $id))->parameters(),
        );
    }

    public function afterSave(AsCrud $crud, ?string $id, bool $created, ?ListState $list = null): string
    {
        return $this->url($crud, $id, $list);
    }

    /**
     * "Save and add another": the add form (if the resource still adds); "save and keep editing": the edit form of
     * the record (if it is known and edited); "save and view": its details (if it is known and read) - else the way
     * back (afterSave()). Those pages are given the list, for their own way back.
     */
    public function afterSaveTo(
        AsCrud $crud,
        ?string $id,
        bool $created,
        AfterSave $then,
        ?ListState $list = null,
    ): string {
        $query = $crud->own ? '' : ($list?->query() ?? '');
        $carried = $query === '' ? [] : [ListState::PARAMETER => $query];

        return match (true) {
            $then === AfterSave::New && $crud->can(CrudOperation::Create)
                => $this->urls->generate($crud->route('new'), $carried),
            $then === AfterSave::Edit && ($id !== null || $crud->own) && $crud->can(CrudOperation::Update)
                => $this->urls->generate($crud->route('edit'), $crud->recordParameters($id, $carried)),
            $then === AfterSave::Show && ($id !== null || $crud->own) && $crud->can(CrudOperation::Read)
                => $this->urls->generate($crud->route('show'), $crud->recordParameters($id, $carried)),
            default => $this->afterSave($crud, $id, $created, $list),
        };
    }

    /**
     * The list as it was left - of a CrudListedIn resource without the filter of the record that is gone.
     */
    public function afterDelete(AsCrud $crud, string $id, ?ListState $list = null): string
    {
        $listedIn = $crud->listedIn;
        if ($listedIn instanceof CrudListedIn && $list?->filter($listedIn->filter) === $id) {
            $list = $list->withFilter($listedIn->filter, null);
        }

        return $this->url($crud, null, $list);
    }
}
