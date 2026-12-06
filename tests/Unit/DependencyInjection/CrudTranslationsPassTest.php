<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\DependencyInjection;

use Byfareska\Crud\DependencyInjection\CrudTranslationsPass;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Translation\Translator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * The bundle's translation files go first, before those of the bundles registered before it, so every other file of
 * the same domain overrides them; the catalogues cached in the order of the bundles are not read again.
 */
final class CrudTranslationsPassTest extends TestCase
{
    public function testTheBundlesFilesGoFirst(): void
    {
        $own = dirname(__DIR__, 3) . '/translations';
        $options = $this->processed([
            'resource_files' => [
                'pl' => [
                    'byfareska-crud/messages.pl.byfareska_crud',
                    '/app/modules/billing/translations/byfareska_crud+intl-icu.pl.yaml',
                    // As FrameworkBundle finds it: by the path of the bundle, with a ".." of a symlink.
                    $own . '/../translations/byfareska_crud+intl-icu.pl.yaml',
                    '/app/translations/byfareska_crud.pl.yaml',
                ],
                'de' => ['/app/translations/messages+intl-icu.de.yaml', $own . '/byfareska_crud+intl-icu.de.yaml'],
            ],
            'cache_vary' => ['scanned_directories' => ['translations']],
        ]);

        self::assertSame(
            [
                'pl' => [
                    $own . '/../translations/byfareska_crud+intl-icu.pl.yaml',
                    'byfareska-crud/messages.pl.byfareska_crud',
                    '/app/modules/billing/translations/byfareska_crud+intl-icu.pl.yaml',
                    '/app/translations/byfareska_crud.pl.yaml',
                ],
                'de' => [$own . '/byfareska_crud+intl-icu.de.yaml', '/app/translations/messages+intl-icu.de.yaml'],
            ],
            $options['resource_files'],
        );
        self::assertSame(
            ['scanned_directories' => ['translations'], CrudTranslationsPass::CACHE_VARY => 'first'],
            $options['cache_vary'],
        );
    }

    public function testWithoutTheTranslator(): void
    {
        $container = new ContainerBuilder();
        new CrudTranslationsPass()->process($container);

        self::assertFalse($container->hasDefinition('translator.default'));
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function processed(array $options): array
    {
        $container = new ContainerBuilder();
        $container->setDefinition(
            'translator.default',
            new Definition(Translator::class, [null, null, 'pl', [], $options + ['cache_dir' => '/cache']]),
        );
        new CrudTranslationsPass()->process($container);
        $processed = $container->getDefinition('translator.default')->getArgument(4);
        self::assertIsArray($processed);

        /** @var array<string, mixed> $processed */
        return $processed;
    }
}
