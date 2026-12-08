<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional\Module;

use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * A bundle of the application registered before CrudBundle, as a module of a modular application is: its translation
 * files override the bundle's texts all the same (CrudTranslationsPass).
 */
final class ModuleBundle extends Bundle
{
}
