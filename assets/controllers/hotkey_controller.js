import { Controller } from '@hotwired/stimulus';
import { FIELD, fieldOf, listen, matchKeys, openBefore, parseKeys, reachable, visible } from '../lib/keyboard.js';
import { OVERLAY, toggleOverlay } from '../lib/overlay.js';

/*
 * A key that does what a click on the element would - drawn by crud_hotkey() of byfareska_crud.keyboard:
 *
 * <a href="…" data-controller="hotkey" data-hotkey-key-value="n" aria-keyshortcuts="N">New <kbd>N</kbd></a>
 *
 * The value is a shortcut as lib/keyboard.js writes it ("e", "mod+s", "escape", "/ mod+/"). On a form field the key
 * moves the focus there instead; on a dialog or a drawer it opens it (while nothing else is open) and closes it again
 * (the command palette, mod+k).
 *
 * A key without Ctrl / ⌘ is left alone while something is typed - there Esc only leaves the field. The key does
 * nothing while a dialog, a drawer or a menu other than the element's is open, nor for an element that is disabled or
 * not in view. A key pressed and held (repeat) counts once.
 */
export default class extends Controller {
    static values = { key: String };

    connect() {
        listen();
        this.press = this.press.bind(this);
        window.addEventListener('keydown', this.press);
    }

    disconnect() {
        window.removeEventListener('keydown', this.press);
    }

    keyValueChanged() {
        this.combinations = parseKeys(this.keyValue);
    }

    press(event) {
        if (event.defaultPrevented || event.repeat || event.isComposing) {
            return;
        }

        const pressed = matchKeys(event, this.combinations ?? []);

        if (!pressed) {
            return;
        }

        // A dialog of its own (the command palette): opened by the key while nothing else is open, closed by it again.
        if (this.element.matches(OVERLAY)) {
            const open = openBefore(event);

            if (open && !this.element.contains(open)) {
                return;
            }
            event.preventDefault();
            toggleOverlay(this.element);

            return;
        }

        if (!reachable(this.element, event)) {
            return;
        }

        const field = fieldOf(event);

        if (field && !pressed.mod) {
            if (pressed.key === 'escape' && field !== this.element) {
                field.blur();
            }

            return;
        }

        if (this.element.disabled || this.element.getAttribute('aria-disabled') === 'true' || !visible(this.element)) {
            return;
        }

        event.preventDefault();

        if (this.element.matches(FIELD)) {
            this.element.focus();
            this.element.select?.();
        } else {
            this.element.click();
        }
    }
}
