<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\DependencyInjection;

use Byfareska\Crud\CrudBundle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * byfareska_crud.resizable: no panel until named, each once; a name that could be no custom property
 * (--crud-width-<name>) refused at once.
 */
final class ResizableConfigurationTest extends TestCase
{
    public function testNoPanelUntilNamed(): void
    {
        self::assertSame([], $this->load([])->getParameter('byfareska_crud.resizable'));
    }

    public function testThePanelsNamedEachOnce(): void
    {
        self::assertSame(
            ['sidebar', 'preview', 'my_list-2'],
            $this->load(['resizable' => ['sidebar', 'preview', 'sidebar', 'my_list-2']])
                ->getParameter('byfareska_crud.resizable'),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function wrongNames(): iterable
    {
        yield 'a capital' => ['Sidebar'];
        yield 'a space' => ['side bar'];
        yield 'css' => ['x); color: red'];
        yield 'a digit first' => ['2nd'];
        yield 'empty' => [''];
    }

    #[DataProvider('wrongNames')]
    public function testANameThatIsNoneIsRefused(string $name): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('is not the name of a panel');

        $this->load(['resizable' => [$name]]);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function load(array $config): ContainerBuilder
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

        return $builder;
    }
}
