<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Panel;

use Byfareska\Crud\Action\ActionButton;
use Byfareska\Crud\Panel\Keyboard;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * The keyboard layer of byfareska_crud.keyboard: off until enabled, the bundle's shortcuts and keys of actions under
 * those of the configuration, its parts one by one.
 */
final class KeyboardTest extends TestCase
{
    public function testOffNothingHasAKey(): void
    {
        $keyboard = new Keyboard();

        self::assertFalse($keyboard->enabled());
        self::assertFalse($keyboard->enabled('rows'));
        self::assertNull($keyboard->shortcut('save'));
        self::assertNull($keyboard->action(new ActionButton('edit', 'crud.action.edit', 'pencil')));
    }

    public function testTheBundlesShortcutsUnderThoseConfigured(): void
    {
        $keyboard = new Keyboard(true, ['save' => 'mod+enter', 'palette' => null, 'export' => 'x']);

        self::assertSame('mod+enter', $keyboard->shortcut('save')?->keys);
        self::assertNull($keyboard->shortcut('palette'));
        self::assertSame('x', $keyboard->shortcut('export')?->keys);
        self::assertSame('n', $keyboard->shortcut('new')?->keys);
    }

    public function testAShortcutOfNoNameIsAnError(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The keyboard has no shortcut "sav"; it has "save", "back"');

        new Keyboard()->shortcut('sav');
    }

    public function testAnActionHasItsOwnKeyElseThatOfItsName(): void
    {
        $keyboard = new Keyboard(true, actions: ['delete' => null, 'archive' => 'a']);

        self::assertSame('e', $keyboard->action(new ActionButton('edit', 'crud.action.edit', 'pencil'))?->keys);
        self::assertNull($keyboard->action(new ActionButton('delete', 'crud.action.delete', 'trash')));
        self::assertSame('a', $keyboard->action(new ActionButton('archive', 'app.archive', 'archive'))?->keys);
        self::assertSame(
            'mod+p',
            $keyboard->action(new ActionButton('print', 'app.print', 'printer', key: 'mod+p'))?->keys,
        );
        self::assertNull($keyboard->action(new ActionButton('print', 'app.print', 'printer')));
        // A button somebody may not press has no key.
        self::assertNull($keyboard->action(
            new ActionButton('edit', 'crud.action.edit', 'pencil')->refused('A paid invoice is not edited.'),
        ));
    }

    public function testThePartsAreOnWithTheLayerAsConfigured(): void
    {
        $keyboard = new Keyboard(true, parts: ['rows' => false]);

        self::assertTrue($keyboard->enabled('tab_digits'));
        self::assertFalse($keyboard->enabled('rows'));
        self::assertFalse($keyboard->enabled('zones'));
        self::assertFalse(new Keyboard(false, parts: ['zones' => true])->enabled('zones'));
    }

    public function testAPartOfNoNameIsAnError(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The keyboard has no part "row"; it has "tab_digits", "rows", "zones".');

        new Keyboard(true)->enabled('row');
    }
}
