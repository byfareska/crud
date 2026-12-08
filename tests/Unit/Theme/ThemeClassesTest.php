<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Theme;

use Byfareska\Crud\CrudBundle;
use Byfareska\Crud\Theme\Themes;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The classes of a theme by token (crud_class()): the bundle's are in templates/<theme>/classes.php, an application's
 * theme changes some of them, or adds its own, in byfareska_crud.themes.<name>.classes.
 */
final class ThemeClassesTest extends TestCase
{
    public function testATokenIsTheParentsUnlessTheThemeChangesIt(): void
    {
        $themes = new Themes([
            'base' => ['path' => '/base', 'parent' => null, 'classes' => ['button' => 'btn', 'card' => 'card']],
            'app' => ['path' => '/app', 'parent' => 'base', 'classes' => ['card' => 'panel glass', 'own' => 'x']],
            'deep' => ['path' => '/deep', 'parent' => 'app', 'classes' => ['button' => 'btn btn-lg']],
        ], new SettableThemeSelector('deep'));

        self::assertSame(['button' => 'btn btn-lg', 'card' => 'panel glass', 'own' => 'x'], $themes->classes());
        self::assertSame(['button' => 'btn', 'card' => 'panel glass', 'own' => 'x'], $themes->classes('app'));
        self::assertSame(['button' => 'btn', 'card' => 'card'], $themes->classes('base'));
    }

    public function testATokenMayBeEmptied(): void
    {
        $themes = new Themes([
            'base' => ['path' => '/base', 'parent' => null, 'classes' => ['loading' => 'opacity-50']],
            'app' => ['path' => '/app', 'parent' => 'base', 'classes' => ['loading' => '']],
        ], new SettableThemeSelector('app'));

        self::assertSame(['loading' => ''], $themes->classes());
    }

    public function testEveryThemeOfTheBundleHasTheSameTokens(): void
    {
        $tokens = null;
        foreach ([Themes::BOOTSTRAP5, Themes::TAILWIND, Themes::DAISYUI] as $theme) {
            $classes = require dirname(__DIR__, 3) . '/templates/' . $theme . '/' . Themes::CLASSES_FILE;
            self::assertIsArray($classes);
            foreach ($classes as $token => $value) {
                self::assertIsString($token);
                self::assertIsString($value, $theme . ': ' . $token);
            }
            $tokens ??= array_keys($classes);
            self::assertSame($tokens, array_keys($classes), $theme);
        }
    }

    public function testTheConfigurationGivesTheBundlesClassesAndThoseOfATheme(): void
    {
        $themes = $this->themes([
            'themes' => [
                'brand' => [
                    'path' => '/brand',
                    'classes' => ['button.primary' => 'btn btn-accent', 'side-link' => 'link', 'loading' => null],
                ],
            ],
        ]);

        self::assertSame('btn btn-sm btn-primary', $themes[Themes::BOOTSTRAP5]['classes']['button.primary']);
        self::assertSame('btn btn-sm btn-primary', $themes[Themes::DAISYUI]['classes']['button.primary']);
        // As written: a dash is not turned into an underscore; nothing is no class.
        self::assertSame(
            ['button.primary' => 'btn btn-accent', 'side-link' => 'link', 'loading' => ''],
            $themes['brand']['classes'],
        );
        self::assertSame(Themes::BOOTSTRAP5, $themes['brand']['parent']);
    }

    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, array{path: string, parent: string|null, classes: array<string, string>}>
     */
    private function themes(array $config): array
    {
        $builder = new ContainerBuilder();
        $builder->setParameter('kernel.environment', 'test');
        $builder->setParameter('kernel.debug', false);
        $builder->setParameter('kernel.bundles', []);
        $builder->setParameter('kernel.secret', 'test');
        $builder->setParameter('kernel.project_dir', sys_get_temp_dir());
        $extension = new CrudBundle()->getContainerExtension();
        self::assertNotNull($extension);
        $builder->registerExtension($extension);
        $extension->load([$config], $builder);

        /** @var array<string, array{path: string, parent: string|null, classes: array<string, string>}> */
        return $builder->getParameter('byfareska_crud.themes');
    }
}
