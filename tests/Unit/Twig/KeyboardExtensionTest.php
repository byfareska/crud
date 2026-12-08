<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Twig;

use Byfareska\Crud\Action\ActionButton;
use Byfareska\Crud\Panel\Keyboard;
use Byfareska\Crud\Twig\KeyboardExtension;
use PHPUnit\Framework\TestCase;
use Symfony\UX\TwigComponent\ComponentRendererInterface;

/**
 * crud_hotkey(), crud_shortcut(), crud_keys(), crud_row_key(), crud_focus_zone(): the keyboard in the templates, and
 * nothing of it while byfareska_crud.keyboard is off.
 */
final class KeyboardExtensionTest extends TestCase
{
    public function testAHotkeyIsTheControllerItsKeysAndWhatAssistiveTechnologiesAreTold(): void
    {
        self::assertSame(
            [
                'class' => 'btn',
                'data-controller' => 'command-palette hotkey',
                'data-hotkey-key-value' => 'mod+k',
                'aria-keyshortcuts' => 'Control+K Meta+K',
            ],
            $this->extension()->hotkey('palette', ['class' => 'btn', 'data-controller' => 'command-palette']),
        );
        self::assertSame(
            ['data-controller' => 'hotkey', 'data-hotkey-key-value' => 'e', 'aria-keyshortcuts' => 'E'],
            $this->extension()->hotkey(new ActionButton('edit', 'crud.action.edit', 'pencil')),
        );
    }

    public function testOffTheAttributesStayAsGivenAndNothingIsShown(): void
    {
        $extension = $this->extension(new Keyboard());

        self::assertFalse($extension->enabled());
        self::assertSame(['class' => 'btn'], $extension->hotkey('save', ['class' => 'btn']));
        self::assertNull($extension->keys('save'));
        self::assertSame('', $extension->shortcut('save'));
        self::assertSame([], $extension->rowKey(new ActionButton('edit', 'crud.action.edit', 'pencil')));
        self::assertSame([], $extension->focusZone('a[href]'));
    }

    public function testTheHintIsUiShortcutHiddenFromAssistiveTechnologies(): void
    {
        self::assertSame(
            'Ui:Shortcut {"key":"S","mod":true,"aria-hidden":"true","class":"ms-2"}',
            $this->extension()->shortcut('save', ['class' => 'ms-2']),
        );
        self::assertSame(
            'Ui:Shortcut {"key":"Del","mod":false,"aria-hidden":"true"}',
            $this->extension()->shortcut(new ActionButton('delete', 'crud.action.delete', 'trash')),
        );
    }

    public function testTheKeysOfARowAndTheZonesAreTheirParts(): void
    {
        $edit = new ActionButton('edit', 'crud.action.edit', 'pencil');
        $all = $this->extension(new Keyboard(true, parts: ['zones' => true]));
        $none = $this->extension(new Keyboard(true, parts: ['rows' => false]));

        self::assertSame(['data-row-key' => 'e', 'aria-keyshortcuts' => 'E'], $all->rowKey($edit));
        self::assertSame([], $none->rowKey($edit));
        self::assertSame(
            ['data-focus-zone' => 'tbody tr, input', 'data-focus-zone-items' => 'tbody tr'],
            $all->focusZone('tbody tr, input', 'tbody tr'),
        );
        self::assertSame(['data-focus-zone' => '[aria-selected=true]'], $all->focusZone('[aria-selected=true]'));
        self::assertSame([], $none->focusZone('a[href]'));
    }

    private function extension(Keyboard $keyboard = new Keyboard(true)): KeyboardExtension
    {
        $components = new class implements ComponentRendererInterface {
            /** @param array<string, mixed> $props */
            public function createAndRender(string $name, array $props = []): string
            {
                return $name . ' ' . json_encode($props, JSON_THROW_ON_ERROR);
            }
        };

        return new KeyboardExtension($keyboard, $components);
    }
}
