<?php

declare(strict_types=1);

namespace Byfareska\Crud\Resource;

use Byfareska\Crud\Attribute\AsCrud;

/**
 * Where the pages of a record lead: their "back" button, the page after a save and the page after a delete. The
 * bundle's is {@see DefaultCrudReturn} (the list, or the list a CrudListedIn resource is shown in, filtered by the
 * record; one's own record for an "own" one). To go elsewhere - the page of a parent, a list of the
 * application's - alias this interface to a service of the application, or decorate it
 * (#[AsDecorator(CrudReturn::class)]) and change only some resources.
 *
 * Each is given the list the record was opened from, as it was left ($list: its page, filters, order - see
 * ListState, ?return=): the bundle's leads back to it. Null when the pages were not opened from a list (a link of
 * elsewhere, the address typed) or what the browser sent was not the state of one.
 */
interface CrudReturn
{
    /**
     * The "back" of the pages of a record.
     *
     * @param string|null $id the record; null = none (a new one not saved)
     * @param ListState|null $list the list the record was opened from; null = not known
     */
    public function url(AsCrud $crud, ?string $id = null, ?ListState $list = null): string;

    /**
     * Where the form goes once the record (and its sections) is saved, by the way back (AfterSave::Return) - the
     * other ways are CrudSaveReturn::afterSaveTo()'s.
     *
     * @param string|null $id of the record; null when the driver could not tell the id of a new one
     * @param bool $created whether the record was added rather than changed
     * @param ListState|null $list the list the record was opened from; null = not known
     */
    public function afterSave(AsCrud $crud, ?string $id, bool $created, ?ListState $list = null): string;

    /**
     * Where a page of the record goes once it is deleted (the list stays where it is).
     *
     * @param ListState|null $list the list the record was opened from; null = not known
     */
    public function afterDelete(AsCrud $crud, string $id, ?ListState $list = null): string;
}
