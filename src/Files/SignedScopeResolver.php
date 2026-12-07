<?php

declare(strict_types=1);

namespace Byfareska\Crud\Files;

/**
 * The panel whose addresses a file of a storage with "url: signed" gets - its download, and the address that makes a
 * size of an image (VariantStrategy::Lazy) - where no page of a panel is asked for: a worker, a command, an e-mail, a
 * page of the site. On the pages of a panel they are always of that panel.
 *
 * The bundle's is {@see ConfiguredSignedScopeResolver}: byfareska_crud.files.storages.<name>.signed_scope, else
 * byfareska_crud.files.signed_scope. Alias this interface to a class of yours for another rule - the panel of the one
 * the e-mail goes to, by their roles.
 */
interface SignedScopeResolver
{
    /**
     * @return string|null the name of a panel (byfareska_crud.scopes); null = none, the file has no address there
     */
    public function scopeOf(FileReference $reference): ?string;
}
