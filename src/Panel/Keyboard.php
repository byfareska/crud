<?php

declare(strict_types=1);

namespace Byfareska\Crud\Panel;

use Byfareska\Crud\Action\ActionButton;
use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The keyboard layer of the panels (byfareska_crud.keyboard), off until enabled: the shortcuts of the buttons of the
 * pages by name (save, back, new, search...), the keys of the actions of a record by the name of the action, and the
 * parts switched on and off one by one - 1-9 on the tabs (tab_digits), the rows of a list (rows), Ctrl + ← / → between
 * the parts of a page (zones). The templates ask it through crud_keyboard(), crud_hotkey(), crud_shortcut()...
 */
final readonly class Keyboard
{
    /** The shortcuts of the bundle's templates, by name; null leaves one out. */
    public const array SHORTCUTS = [
        'save' => 'mod+s',
        'back' => 'escape',
        'new' => 'n',
        'search' => '/ mod+/',
        'clear_filters' => 'escape',
        'palette' => 'mod+k',
        'page_previous' => 'arrowleft',
        'page_next' => 'arrowright',
        'dashboard_add' => 'n',
        'dashboard_edit' => 'e',
        'dashboard_done' => 'escape',
    ];

    /** The keys of the actions of a record, by the name of the action; an ActionButton may name its own. */
    public const array ACTIONS = ['details' => 'd', 'edit' => 'e', 'delete' => 'delete'];

    /** The parts switched on and off one by one, and whether they are on when the layer is. */
    public const array PARTS = ['tab_digits' => true, 'rows' => true, 'zones' => false];

    /** @var array<string, KeyShortcut|null> */
    private array $shortcuts;

    /** @var array<string, KeyShortcut|null> */
    private array $actions;

    /** @var array<string, bool> */
    private array $parts;

    /**
     * @param array<string, string|null> $shortcuts over SHORTCUTS
     * @param array<string, string|null> $actions over ACTIONS
     * @param array<string, bool> $parts over PARTS
     */
    public function __construct(
        #[Autowire(param: 'byfareska_crud.keyboard.enabled')]
        private bool $enabled = false,
        #[Autowire(param: 'byfareska_crud.keyboard.shortcuts')]
        array $shortcuts = [],
        #[Autowire(param: 'byfareska_crud.keyboard.actions')]
        array $actions = [],
        #[Autowire(param: 'byfareska_crud.keyboard.parts')]
        array $parts = [],
    ) {
        $this->shortcuts = array_map($this->shortcutOf(...), $shortcuts + self::SHORTCUTS);
        $this->actions = array_map($this->shortcutOf(...), $actions + self::ACTIONS);
        $unknown = array_diff_key($parts, self::PARTS);
        if ($unknown !== []) {
            throw new InvalidArgumentException(sprintf(
                'The keyboard has no part "%s"; it has "%s".',
                implode('", "', array_keys($unknown)),
                implode('", "', array_keys(self::PARTS)),
            ));
        }
        $this->parts = $parts + self::PARTS;
    }

    /**
     * Whether the layer is on - or, given its name, a part of it: "tab_digits", "rows", "zones".
     *
     * @throws InvalidArgumentException for a part it has not
     */
    public function enabled(?string $part = null): bool
    {
        if ($part === null) {
            return $this->enabled;
        }
        if (!array_key_exists($part, $this->parts)) {
            throw new InvalidArgumentException(sprintf(
                'The keyboard has no part "%s"; it has "%s".',
                $part,
                implode('", "', array_keys($this->parts)),
            ));
        }

        return $this->enabled && $this->parts[$part];
    }

    /**
     * The shortcut of that name ("save"); null while the layer is off or when the name has none.
     *
     * @throws InvalidArgumentException for a name neither the bundle nor byfareska_crud.keyboard.shortcuts has
     */
    public function shortcut(string $name): ?KeyShortcut
    {
        if (!array_key_exists($name, $this->shortcuts)) {
            throw new InvalidArgumentException(sprintf(
                'The keyboard has no shortcut "%s"; it has "%s". One of your own goes into '
                . 'byfareska_crud.keyboard.shortcuts.',
                $name,
                implode('", "', array_keys($this->shortcuts)),
            ));
        }

        return $this->enabled ? $this->shortcuts[$name] : null;
    }

    /**
     * The key of an action of a record: its own (ActionButton::$key), else that of its name in
     * byfareska_crud.keyboard.actions; none for a button that is disabled, or while the layer is off.
     */
    public function action(ActionButton $button): ?KeyShortcut
    {
        $disabled = $button->attributes['disabled'] ?? null;
        if (!$this->enabled || ($disabled !== null && $disabled !== false)) {
            return null;
        }

        return $button->key !== null ? new KeyShortcut($button->key) : $this->actions[$button->name] ?? null;
    }

    private function shortcutOf(?string $keys): ?KeyShortcut
    {
        return $keys === null ? null : new KeyShortcut($keys);
    }
}
