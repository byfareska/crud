<?php

declare(strict_types=1);

namespace Byfareska\Crud\DependencyInjection;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Puts the bundle's own translation files (translations/byfareska_crud+intl-icu.<locale>.yaml) first among the files
 * of the translator, so a file of the same domain wins over them wherever it is: one of the application, and one of a
 * bundle registered before CrudBundle - FrameworkBundle reads the directories of the bundles in the order they are
 * registered, the application's last.
 *
 * They are moved within the "resource_files" option of FrameworkBundle's translator, as CrudDefaultTextsPass adds its
 * texts there: the first addResource() would add every file of that option before its own resource.
 */
final readonly class CrudTranslationsPass implements CompilerPassInterface
{
    /** Part of the name of the cached catalogues: those cached with the bundle's files in the order of the bundles. */
    public const string CACHE_VARY = 'byfareska_crud.translations';

    public function __construct(
        private string $directory = __DIR__ . '/../../translations',
    ) {
    }

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('translator.default')) {
            return;
        }

        $translator = $container->getDefinition('translator.default');
        $options = $translator->getArgument(4);
        if (!is_array($options) || !is_array($options['resource_files'] ?? null)) {
            return;
        }

        $directory = realpath($this->directory) ?: $this->directory;
        $files = [];
        foreach ($options['resource_files'] as $locale => $ofLocale) {
            if (!is_array($ofLocale)) {
                $files[$locale] = $ofLocale;
                continue;
            }
            $own = array_filter($ofLocale, fn (mixed $file): bool => $this->isOwn($file, $directory));
            $files[$locale] = [...array_values($own), ...array_values(array_diff_key($ofLocale, $own))];
        }
        $options['resource_files'] = $files;
        $vary = is_array($options['cache_vary'] ?? null) ? $options['cache_vary'] : [];
        $options['cache_vary'] = [...$vary, self::CACHE_VARY => 'first'];
        $translator->replaceArgument(4, $options);
    }

    /** A file of the bundle's directory, wherever it is found from (a symlink of a path repository). */
    private function isOwn(mixed $file, string $directory): bool
    {
        if (!is_string($file)) {
            return false;
        }
        // A file name of a parameter: "%" escaped as "%%".
        $parent = dirname(str_replace('%%', '%', $file));

        return (realpath($parent) ?: $parent) === $directory;
    }
}
