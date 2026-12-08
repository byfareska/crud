<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional\App;

use Byfareska\Crud\CrudBundle;
use Byfareska\Crud\Tests\Functional\Module\ModuleBundle;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use League\Flysystem\Filesystem;
use League\Flysystem\InMemory\InMemoryFilesystemAdapter;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\UX\LiveComponent\LiveComponentBundle;
use Symfony\UX\StimulusBundle\StimulusBundle;
use Symfony\UX\TwigComponent\TwigComponentBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\inline_service;

/**
 * An application of the bundle, as one is set up: FrameworkBundle with its translator and translation files of its
 * own (and of a module of its own, a bundle registered before CrudBundle), Doctrine ORM (SQLite in memory), the panels
 * "panel" and "partner" (/{shop}/partner) and LiveComponent's endpoint (/_components) imported, services of its own
 * autoconfigured.
 */
final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, mixed> $crud more of the configuration of byfareska_crud, over the one below
     */
    public function __construct(
        private readonly string $defaultLocale,
        private readonly string $cacheRoot,
        private readonly array $crud = [],
    ) {
        parent::__construct('test', false);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new DoctrineBundle();
        yield new StimulusBundle();
        yield new TwigComponentBundle();
        yield new LiveComponentBundle();
        // A module of the application, before CrudBundle: its translations override the bundle's all the same.
        yield new ModuleBundle();
        yield new CrudBundle();
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }

    public function getCacheDir(): string
    {
        return $this->cacheRoot . '/cache';
    }

    public function getBuildDir(): string
    {
        return $this->cacheRoot . '/build';
    }

    public function getLogDir(): string
    {
        return $this->cacheRoot . '/log';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'test',
            'test' => true,
            'http_method_override' => false,
            'handle_all_throwables' => true,
            'php_errors' => ['log' => true],
            'default_locale' => $this->defaultLocale,
            'enabled_locales' => ['pl', 'en'],
            'translator' => ['default_path' => __DIR__ . '/translations', 'fallbacks' => ['en']],
            'csrf_protection' => true,
            'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
            // The address of the application outside of a request (a worker, a command): of absolute addresses.
            'router' => ['utf8' => true, 'default_uri' => 'https://shop.example.com/'],
        ]);
        $container->extension('twig', ['default_path' => __DIR__ . '/templates']);
        $container->extension('doctrine', [
            'dbal' => ['driver' => 'pdo_sqlite', 'memory' => true],
            'orm' => [
                'mappings' => [
                    'App' => [
                        'type' => 'attribute',
                        'is_bundle' => false,
                        'dir' => __DIR__ . '/Entity',
                        'prefix' => __NAMESPACE__ . '\\Entity',
                    ],
                ],
            ],
        ]);
        $container->extension('twig_component', ['defaults' => [], 'anonymous_template_directory' => 'components/']);
        $container->extension('byfareska_crud', array_replace_recursive([
            'assets' => 'none',
            // A theme of the application that changes only classes of its parent's (no templates of its own).
            'themes' => [
                'branded' => [
                    'path' => __DIR__ . '/themes/branded',
                    'parent' => 'bootstrap5',
                    'classes' => ['card' => 'panel glass', 'button.primary' => 'btn btn-accent', 'loading' => ''],
                ],
                // Themes of the application that change blocks and variables of the templates of their parent (one
                // directory for the three: its templates extend the theme they are named after).
                'tuned_bootstrap5' => ['path' => __DIR__ . '/themes/tuned', 'parent' => 'bootstrap5'],
                'tuned_tailwind' => ['path' => __DIR__ . '/themes/tuned', 'parent' => 'tailwind'],
                'tuned_daisyui' => ['path' => __DIR__ . '/themes/tuned', 'parent' => 'daisyui'],
            ],
            'scopes' => [
                'panel' => [],
                // A panel per shop (/{shop}/partner) nobody may go into: only its addresses are of use.
                'partner' => ['dashboard' => false, 'role' => 'ROLE_PARTNER'],
            ],
        ], $this->crud));

        // The services of the application, as its config/services.yaml loads them: autoconfigured, no tags by hand.
        $services = $container->services();
        $services->defaults()->autowire()->autoconfigure();
        $services->load(__NAMESPACE__ . '\\', __DIR__ . '/')
            ->exclude([__DIR__ . '/TestKernel.php', __DIR__ . '/{translations,templates,themes}']);
        // A storage of files in memory, for a configuration that enables byfareska_crud.files.
        $services->set('app.files', Filesystem::class)->args([inline_service(InMemoryFilesystemAdapter::class)]);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('panel', 'byfareska_crud');
        $routes->import('partner', 'byfareska_crud')->prefix('/{shop}/partner', false);
        // LiveComponent's own endpoint, as its recipe imports it.
        $routes->import('@LiveComponentBundle/config/routes.php')->prefix('/_components');
    }
}
