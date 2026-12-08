<?php

declare(strict_types=1);

namespace Byfareska\Crud\Files;

/**
 * The default {@see SignedScopeResolver}: the panel the storage of the file names (files.storages.<name>.signed_scope),
 * else the one of every storage (files.signed_scope), else none.
 */
final readonly class ConfiguredSignedScopeResolver implements SignedScopeResolver
{
    /**
     * @param array<string, string> $storages the panel by the name of a storage that names one
     * @param string|null $default the panel of every other storage
     */
    public function __construct(
        private array $storages = [],
        private ?string $default = null,
    ) {
    }

    public function scopeOf(FileReference $reference): ?string
    {
        return $this->storages[$reference->storage] ?? $this->default;
    }
}
