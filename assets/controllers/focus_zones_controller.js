import { Controller } from '@hotwired/stimulus';
import { fieldOf, listen, openBefore, visible } from '../lib/keyboard.js';

/*
 * Moves the focus between the parts of a page with the keyboard - on <body> while byfareska_crud.keyboard "zones" is on.
 * A part ("zone", crud_focus_zone()) says where the focus goes when it is entered - selectors, the first that finds
 * something in view wins, unless something in the zone had the focus before - and, optionally, which of its elements
 * the arrows walk through:
 *
 * <body data-controller="focus-zones">
 *     <nav data-focus-zone="[aria-current=page], a[href]" data-focus-zone-items="a[href]">…</nav>
 *     <div data-focus-zone="tbody tr, input" data-focus-zone-items="tbody tr">…</div>
 *
 * Ctrl + ← / → go to the zone before / after the one the focus is in (in the order of the page; the innermost, as a
 * zone may hold another), ↑ / ↓ to the item above / below; ↓ in a search field leaves it for the first item. Nothing
 * happens while a dialog, a drawer or a menu is open, and the keys a field needs for itself stay with the field (Ctrl +
 * ← / → there move the cursor by a word).
 */
export default class extends Controller {
    connect() {
        listen();
        this.last = new WeakMap();
        this.press = this.press.bind(this);
        this.remember = this.remember.bind(this);
        window.addEventListener('keydown', this.press);
        this.element.addEventListener('focusin', this.remember);
    }

    disconnect() {
        window.removeEventListener('keydown', this.press);
        this.element.removeEventListener('focusin', this.remember);
    }

    remember({ target }) {
        const zone = target.closest('[data-focus-zone]');

        if (zone) {
            this.last.set(zone, target);
        }
    }

    press(event) {
        if (event.defaultPrevented || event.isComposing || event.altKey || event.metaKey || event.shiftKey) {
            return;
        }

        const across = { ArrowLeft: -1, ArrowRight: 1 }[event.key] ?? 0;
        const along = { ArrowUp: -1, ArrowDown: 1 }[event.key] ?? 0;

        if ((across === 0 && along === 0) || event.ctrlKey !== (across !== 0) || openBefore(event)) {
            return;
        }

        const target = event.target instanceof Element ? event.target : document.body;
        const field = fieldOf(event);
        const destination = across !== 0 ? this.zoneFrom(target, field, across) : this.itemFrom(target, field, along);

        if (destination === null) {
            return;
        }

        event.preventDefault();
        destination?.focus();
    }

    // null: not ours; undefined: ours, but there is nowhere further to go.
    zoneFrom(target, field, step) {
        if (field) {
            return null;
        }

        const zones = [...this.element.querySelectorAll('[data-focus-zone]')].filter(visible);
        const current = zones.findLastIndex((zone) => zone.contains(target));
        const zone = current === -1 ? zones.at(step < 0 ? -1 : 0) : zones[current + step];

        return zone ? this.entryOf(zone) : undefined;
    }

    itemFrom(target, field, step) {
        const zone = target.closest('[data-focus-zone-items]');

        if (!zone || (field && !(step > 0 && field.matches('input[type=search], [role=searchbox]')))) {
            return null;
        }

        const items = [...zone.querySelectorAll(zone.dataset.focusZoneItems)].filter(visible);
        const current = items.findIndex((item) => item.contains(target));

        if (current === -1) {
            return field ? items[0] : null;
        }

        return items[current + step];
    }

    entryOf(zone) {
        const last = this.last.get(zone);

        if (last?.isConnected && zone.contains(last) && visible(last)) {
            return last;
        }

        for (const selector of zone.dataset.focusZone.split(',')) {
            const entry = [...zone.querySelectorAll(selector.trim())].find(visible);

            if (entry) {
                return entry;
            }
        }

        return undefined;
    }
}
