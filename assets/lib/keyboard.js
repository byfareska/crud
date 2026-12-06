/*
 * What the keyboard controllers (hotkey, row-keys, focus-zones, the digits of tabs) agree on - the layer of
 * byfareska_crud.keyboard:
 *
 * - a shortcut is written as the `key` of the keyboard event in lower case ("e", "/", "escape", "arrowleft"), with
 *   "mod+" in front for Ctrl / ⌘ ("mod+s"), "alt+" and "shift+" for those; several ways to press it are separated by a
 *   space ("/ mod+/") - see Byfareska\Crud\Panel\KeyShortcut;
 * - a key without Ctrl / ⌘ is left alone while something is typed (FIELD): it is text there;
 * - while a dialog, a drawer or a menu is open, the keys of what lies underneath do nothing - also the key that closes
 *   it (Esc), which is why what is open is noted before anybody else has seen the key (openBefore()).
 */
import { OPEN, OVERLAY } from './overlay.js';

// A field somebody types into: there a key without a modifier is text, not a shortcut. A checkbox, a radio, a button
// of a form are no such field - with the focus on one (a tab of checkboxes opened by its number) the keys still work.
export const FIELD = 'input:not([type=checkbox], [type=radio], [type=button], [type=submit], [type=reset], [type=image], [type=color], [type=file]), textarea, select, [contenteditable]:not([contenteditable=false]), [role=textbox], [role=combobox], [role=slider], [role=spinbutton]';

export const visible = (element) => element.checkVisibility?.({ visibilityProperty: true }) ?? true;

// "/ mod+/" → [{ key: '/', mod: false, alt: false, shift: false }, { key: '/', mod: true, … }]
export function parseKeys(value) {
    return String(value ?? '').toLowerCase().split(/\s+/).filter(Boolean).map((combination) => {
        const parts = combination.split('+');
        let key = parts.pop();
        // "+" alone, or last ("mod++"), is the key itself.
        if (key === '' && parts.at(-1) === '') {
            parts.pop();
            key = '+';
        }

        return {
            key: key === 'space' ? ' ' : key,
            mod: parts.includes('mod'),
            alt: parts.includes('alt'),
            shift: parts.includes('shift'),
        };
    });
}

// The combination of those given the event is, if any. Shift is asked for only of a letter or when written: "/" and
// "?" need it on some keyboards and not on others.
export function matchKeys(event, combinations) {
    if (typeof event.key !== 'string') {
        return undefined;
    }
    const key = event.key.toLowerCase();
    const mod = event.ctrlKey || event.metaKey;

    return combinations.find((combination) => combination.key === key
        && combination.mod === mod
        && combination.alt === event.altKey
        && (combination.shift ? event.shiftKey : !(event.shiftKey && /^[a-z]$/.test(key))));
}

// The field the event comes from, if it comes from one.
export function fieldOf(event) {
    return event.target instanceof Element ? event.target.closest(FIELD) : null;
}

let noted = null;

function lastOpen() {
    return [...document.querySelectorAll(OPEN)].at(-1) ?? null;
}

function note(event) {
    noted = { event, open: lastOpen() };
}

// What was open over the page when the key was pressed - before a dialog closed itself on it.
export function openBefore(event) {
    if (noted === null) {
        window.addEventListener('keydown', note, true);
        noted = { event: null, open: null };
    }

    return noted.event === event ? noted.open : lastOpen();
}

// Whether the keys of the page reach the element: inside what is open over the page, else in no closed dialog.
export function reachable(element, event) {
    const open = openBefore(event);

    return open ? open.contains(element) : element.closest(OVERLAY) === null;
}

// The keyboard controllers start noting at once: the first key pressed is noted too.
export function listen() {
    openBefore(null);
}
