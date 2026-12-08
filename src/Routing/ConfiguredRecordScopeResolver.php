<?php

declare(strict_types=1);

namespace Byfareska\Crud\Routing;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The default {@see RecordScopeResolver}: the panel of byfareska_crud.default_scope, else none (the first resource
 * named).
 */
final readonly class ConfiguredRecordScopeResolver implements RecordScopeResolver
{
    public function __construct(
        #[Autowire(param: 'byfareska_crud.default_scope')]
        private ?string $default = null,
    ) {
    }

    public function scopeOf(array $resources): ?string
    {
        return $this->default;
    }
}
