<?php

declare(strict_types=1);

namespace Byfareska\Crud\Panel;

use InvalidArgumentException;

/**
 * A keyboard shortcut as byfareska_crud.keyboard writes it: the `key` of the keyboard event in lower case ("e", "/",
 * "escape", "arrowleft", "delete"), with "mod+" in front for Ctrl / ⌘ ("mod+s"), "alt+" and "shift+" for those; several
 * ways to press it separated by a space ("/ mod+/"). The first one is the one shown (key(), mod(), label()); every one
 * is said to assistive technologies (aria()).
 */
final readonly class KeyShortcut
{
    /** The keys named by more than one character, as KeyboardEvent::key in lower case ("space" for " "). */
    public const array NAMED = [
        'escape' => ['Escape', 'Esc'],
        'enter' => ['Enter', 'Enter'],
        'tab' => ['Tab', 'Tab'],
        'space' => ['Space', 'Space'],
        'backspace' => ['Backspace', '⌫'],
        'delete' => ['Delete', 'Del'],
        'insert' => ['Insert', 'Ins'],
        'home' => ['Home', 'Home'],
        'end' => ['End', 'End'],
        'pageup' => ['PageUp', 'PgUp'],
        'pagedown' => ['PageDown', 'PgDn'],
        'arrowup' => ['ArrowUp', '↑'],
        'arrowdown' => ['ArrowDown', '↓'],
        'arrowleft' => ['ArrowLeft', '←'],
        'arrowright' => ['ArrowRight', '→'],
    ];

    private const array MODIFIERS = ['mod', 'alt', 'shift'];

    /** The shortcut as written, in lower case, one space between the ways to press it: "/ mod+/". */
    public string $keys;

    /** @var non-empty-list<array{key: string, mod: bool, alt: bool, shift: bool}> */
    private array $combinations;

    /**
     * @throws InvalidArgumentException when it is not a shortcut ("ctrl+s": the modifier is "mod"; "esc": "escape")
     */
    public function __construct(string $keys)
    {
        $combinations = [];
        foreach (preg_split('/\s+/', mb_strtolower(trim($keys)), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $combination) {
            $combinations[] = $this->combination($combination, $keys);
        }
        if ($combinations === []) {
            throw new InvalidArgumentException('A keyboard shortcut is not empty.');
        }

        $this->combinations = $combinations;
        $this->keys = implode(' ', array_map($this->written(...), $combinations));
    }

    /**
     * Whether it is a shortcut of this notation.
     */
    public static function isValid(mixed $keys): bool
    {
        if (!is_string($keys)) {
            return false;
        }
        try {
            new self($keys);
        } catch (InvalidArgumentException) {
            return false;
        }

        return true;
    }

    /**
     * Every way to press it as aria-keyshortcuts says it: "Control+S Meta+S", "Escape", "/".
     */
    public function aria(): string
    {
        $all = [];
        foreach ($this->combinations as $combination) {
            $key = self::NAMED[$combination['key']][0] ?? mb_strtoupper($combination['key']);
            $others = ($combination['alt'] ? 'Alt+' : '') . ($combination['shift'] ? 'Shift+' : '') . $key;
            if ($combination['mod']) {
                $all[] = 'Control+' . $others;
                $all[] = 'Meta+' . $others;
            } else {
                $all[] = $others;
            }
        }

        return implode(' ', array_unique($all));
    }

    /**
     * The key shown, without Ctrl / ⌘ (see mod()): "S", "Esc", "←", "Shift+N".
     */
    public function key(): string
    {
        $combination = $this->combinations[0];

        return ($combination['alt'] ? 'Alt+' : '') . ($combination['shift'] ? 'Shift+' : '')
            . (self::NAMED[$combination['key']][1] ?? mb_strtoupper($combination['key']));
    }

    /**
     * Whether it is pressed with Ctrl (⌘ on Apple devices).
     */
    public function mod(): bool
    {
        return $this->combinations[0]['mod'];
    }

    /**
     * As plain text, for a tooltip: "Ctrl+S", "Esc".
     */
    public function label(): string
    {
        return ($this->mod() ? 'Ctrl+' : '') . $this->key();
    }

    /**
     * @return array{key: string, mod: bool, alt: bool, shift: bool}
     */
    private function combination(string $combination, string $keys): array
    {
        // "+" alone, or last ("mod++"), is the key itself.
        $parts = explode('+', $combination);
        $key = array_pop($parts);
        if ($key === '' && end($parts) === '') {
            array_pop($parts);
            $key = '+';
        }
        $unknown = array_diff($parts, self::MODIFIERS);
        if ($unknown !== [] || count($parts) !== count(array_unique($parts))) {
            throw new InvalidArgumentException(sprintf(
                'The keyboard shortcut "%s" has a modifier other than "%s".',
                $keys,
                implode('+", "', self::MODIFIERS) . '+',
            ));
        }
        if (mb_strlen($key) !== 1 && !isset(self::NAMED[$key]) && preg_match('/^f([1-9]|1[0-2])$/', $key) !== 1) {
            throw new InvalidArgumentException(sprintf(
                'The keyboard shortcut "%s" has no key "%s": one character, F1-F12 or one of "%s".',
                $keys,
                $key,
                implode('", "', array_keys(self::NAMED)),
            ));
        }

        return [
            'key' => $key,
            'mod' => in_array('mod', $parts, true),
            'alt' => in_array('alt', $parts, true),
            'shift' => in_array('shift', $parts, true),
        ];
    }

    /**
     * @param array{key: string, mod: bool, alt: bool, shift: bool} $combination
     */
    private function written(array $combination): string
    {
        return ($combination['mod'] ? 'mod+' : '') . ($combination['alt'] ? 'alt+' : '')
            . ($combination['shift'] ? 'shift+' : '') . $combination['key'];
    }
}
