<?php

declare(strict_types=1);

namespace Byfareska\Crud\Twig;

use Byfareska\Crud\Action\ActionButton;
use Byfareska\Crud\Panel\Keyboard;
use Byfareska\Crud\Panel\KeyShortcut;
use Symfony\UX\TwigComponent\ComponentRendererInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * The keyboard layer in the templates (byfareska_crud.keyboard): while it is off every function gives nothing, so a
 * template draws the same HTML as without it.
 *
 * - crud_keyboard(): whether it is on, or a part of it ("tab_digits", "rows", "zones");
 * - crud_hotkey(shortcut, attributes): the attributes of the element its shortcut clicks (the hotkey controller),
 *   over those given; crud_shortcut(shortcut): the hint of it (Ui:Shortcut); crud_keys(shortcut): the KeyShortcut, for
 *   aria-keyshortcuts or a tooltip - a shortcut being the name of one ("save") or an action of a record (ActionButton);
 * - crud_row_key(button): the attributes of an action of a row, which the key pressed on the row clicks (row-keys);
 * - crud_focus_zone(entry, items): the attributes of a part of the page Ctrl + ← / → go to (focus-zones).
 */
final readonly class KeyboardExtension
{
    public function __construct(
        private Keyboard $keyboard,
        private ComponentRendererInterface $components,
    ) {
    }

    #[AsTwigFunction('crud_keyboard')]
    public function enabled(?string $part = null): bool
    {
        return $this->keyboard->enabled($part);
    }

    #[AsTwigFunction('crud_keys')]
    public function keys(string|ActionButton $shortcut): ?KeyShortcut
    {
        return $shortcut instanceof ActionButton
            ? $this->keyboard->action($shortcut)
            : $this->keyboard->shortcut($shortcut);
    }

    /**
     * The attributes given, with those of the hotkey controller when the shortcut is on: its key clicks the element
     * (focuses a field, opens and closes a dialog). data-controller is added to.
     *
     * @param array<string, mixed> $attributes
     *
     * @return array<string, mixed>
     */
    #[AsTwigFunction('crud_hotkey')]
    public function hotkey(string|ActionButton $shortcut, array $attributes = []): array
    {
        $keys = $this->keys($shortcut);
        if (!$keys instanceof KeyShortcut) {
            return $attributes;
        }

        $controller = $attributes['data-controller'] ?? null;
        $attributes['data-controller'] = is_string($controller) && trim($controller) !== ''
            ? trim($controller) . ' hotkey'
            : 'hotkey';
        $attributes['data-hotkey-key-value'] = $keys->keys;
        $attributes['aria-keyshortcuts'] = $keys->aria();

        return $attributes;
    }

    /**
     * The hint of a shortcut (Ui:Shortcut), hidden from assistive technologies - the element says it in
     * aria-keyshortcuts; nothing when it is off.
     *
     * @param array<string, mixed> $attributes more of the hint
     */
    #[AsTwigFunction('crud_shortcut', isSafe: ['html'])]
    public function shortcut(string|ActionButton $shortcut, array $attributes = []): string
    {
        $keys = $this->keys($shortcut);

        return $keys instanceof KeyShortcut ? $this->components->createAndRender(
            'Ui:Shortcut',
            ['key' => $keys->key(), 'mod' => $keys->mod(), 'aria-hidden' => 'true'] + $attributes,
        ) : '';
    }

    /**
     * What an action of a row needs to be clicked by its key pressed on the row (row-keys controller, while the part
     * "rows" is on): data-row-key and aria-keyshortcuts.
     *
     * @return array<string, string>
     */
    #[AsTwigFunction('crud_row_key')]
    public function rowKey(ActionButton $button): array
    {
        $keys = $this->keyboard->enabled('rows') ? $this->keyboard->action($button) : null;

        if (!$keys instanceof KeyShortcut) {
            return [];
        }

        return ['data-row-key' => $keys->keys, 'aria-keyshortcuts' => $keys->aria()];
    }

    /**
     * A part of the page Ctrl + ← / → go to (focus-zones controller, while the part "zones" is on): "entry" are the
     * selectors of where the focus goes into it, the first finding something; "items" of what ↑ / ↓ walk in it.
     *
     * @return array<string, string>
     */
    #[AsTwigFunction('crud_focus_zone')]
    public function focusZone(string $entry, ?string $items = null): array
    {
        if (!$this->keyboard->enabled('zones')) {
            return [];
        }

        return ['data-focus-zone' => $entry] + ($items === null ? [] : ['data-focus-zone-items' => $items]);
    }
}
