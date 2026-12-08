<?php

declare(strict_types=1);

namespace Byfareska\Crud\Routing;

use Byfareska\Crud\Attribute\AsCrud;

/**
 * The panel of a link to a record ({@see RecordUrls}) where no page of a panel is asked for - a worker, a command, an
 * e-mail, a page of the site - when the record is in resources of several panels: an order in "admin" ("order") and
 * in the customer's panel ("my_order"). A resource is in one panel, its routes are of that panel: a link to a record of
 * one resource needs no choice. On the pages of a panel the resource of that panel is chosen.
 *
 * The bundle's is {@see ConfiguredRecordScopeResolver}: byfareska_crud.default_scope. Alias this interface to a class
 * of yours for another rule - the panel of the one the e-mail goes to, by their roles.
 */
interface RecordScopeResolver
{
    /**
     * @param non-empty-list<AsCrud> $resources the resources the link may be to, as named
     *
     * @return string|null the name of the panel of one of them; null (or a panel none of them is in) = the first
     */
    public function scopeOf(array $resources): ?string;
}
