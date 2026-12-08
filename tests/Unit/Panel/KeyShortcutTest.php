<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Panel;

use Byfareska\Crud\Panel\KeyShortcut;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A shortcut of byfareska_crud.keyboard: as written, as aria-keyshortcuts says it, as its hint shows it.
 */
final class KeyShortcutTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string, string, bool, string}>
     */
    public static function shortcuts(): iterable
    {
        yield 'a letter' => ['N', 'n', 'N', 'N', false, 'N'];
        yield 'with Ctrl / ⌘' => ['mod+s', 'mod+s', 'Control+S Meta+S', 'S', true, 'Ctrl+S'];
        yield 'a named key' => ['Escape', 'escape', 'Escape', 'Esc', false, 'Esc'];
        yield 'an arrow' => ['arrowleft', 'arrowleft', 'ArrowLeft', '←', false, '←'];
        yield 'two ways' => ['/  MOD+/', '/ mod+/', '/ Control+/ Meta+/', '/', false, '/'];
        yield 'the other modifiers, in their order' => [
            'shift+alt+n', 'alt+shift+n', 'Alt+Shift+N', 'Alt+Shift+N', false, 'Alt+Shift+N',
        ];
        yield 'plus' => ['mod++', 'mod++', 'Control++ Meta++', '+', true, 'Ctrl++'];
        yield 'a function key' => ['f2', 'f2', 'F2', 'F2', false, 'F2'];
        yield 'space' => ['space', 'space', 'Space', 'Space', false, 'Space'];
        yield 'delete' => ['delete', 'delete', 'Delete', 'Del', false, 'Del'];
    }

    #[DataProvider('shortcuts')]
    public function testItIsWrittenSaidAndShown(
        string $written,
        string $keys,
        string $aria,
        string $key,
        bool $mod,
        string $label,
    ): void {
        $shortcut = new KeyShortcut($written);

        self::assertSame($keys, $shortcut->keys);
        self::assertSame($aria, $shortcut->aria());
        self::assertSame($key, $shortcut->key());
        self::assertSame($mod, $shortcut->mod());
        self::assertSame($label, $shortcut->label());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function notShortcuts(): iterable
    {
        yield 'nothing' => [' '];
        yield 'ctrl (it is mod)' => ['ctrl+s'];
        yield 'esc (it is escape)' => ['esc'];
        yield 'a modifier twice' => ['mod+mod+s'];
        yield 'a modifier alone' => ['mod+'];
        yield 'F13' => ['f13'];
        yield 'not a text' => [7];
    }

    #[DataProvider('notShortcuts')]
    public function testWhatIsNotAShortcut(mixed $keys): void
    {
        self::assertFalse(KeyShortcut::isValid($keys));
    }

    public function testTheErrorNamesTheKeysThereAre(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The keyboard shortcut "esc" has no key "esc": one character, F1-F12 or one of');

        new KeyShortcut('esc');
    }
}
