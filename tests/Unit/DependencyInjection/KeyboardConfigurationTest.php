<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\DependencyInjection;

use Byfareska\Crud\CrudBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * byfareska_crud.keyboard: off until enabled, its parts as they are when it is, a shortcut that is none refused at
 * once.
 */
final class KeyboardConfigurationTest extends TestCase
{
    public function testOffUntilEnabled(): void
    {
        $builder = $this->load([]);

        self::assertFalse($builder->getParameter('byfareska_crud.keyboard.enabled'));
        self::assertSame([], $builder->getParameter('byfareska_crud.keyboard.shortcuts'));
        self::assertSame([], $builder->getParameter('byfareska_crud.keyboard.actions'));
        self::assertSame(
            ['tab_digits' => true, 'rows' => true, 'zones' => false],
            $builder->getParameter('byfareska_crud.keyboard.parts'),
        );
    }

    public function testTheShortcutsAndKeysOfTheApplication(): void
    {
        $builder = $this->load(['keyboard' => [
            'enabled' => true,
            'shortcuts' => ['palette' => null, 'my.export' => 'mod+e'],
            'actions' => ['archive' => 'a'],
            'zones' => true,
        ]]);

        self::assertTrue($builder->getParameter('byfareska_crud.keyboard.enabled'));
        self::assertSame(
            ['palette' => null, 'my.export' => 'mod+e'],
            $builder->getParameter('byfareska_crud.keyboard.shortcuts'),
        );
        self::assertSame(['archive' => 'a'], $builder->getParameter('byfareska_crud.keyboard.actions'));
        self::assertSame(
            ['tab_digits' => true, 'rows' => true, 'zones' => true],
            $builder->getParameter('byfareska_crud.keyboard.parts'),
        );
    }

    public function testAShortcutThatIsNoneIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('"ctrl+s" is not a keyboard shortcut');

        $this->load(['keyboard' => ['shortcuts' => ['save' => 'ctrl+s']]]);
    }

    public function testAKeyOfAnActionThatIsNoneIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['keyboard' => ['actions' => ['edit' => 'mod+']]]);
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
