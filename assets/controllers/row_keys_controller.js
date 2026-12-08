import { Controller } from '@hotwired/stimulus';
import { getComponent } from '@symfony/ux-live-component';
import { fieldOf, listen, matchKeys, parseKeys, reachable } from '../lib/keyboard.js';

/*
 * The rows of a list worked with the keyboard - on Crud:List while byfareska_crud.keyboard "rows" is on. The rows take
 * the focus (tabindex="-1"): ↑ / ↓ go to the row above / below, Home / End to the first / last; a key pressed on a row
 * clicks what of the row asks for it with data-row-key (crud_row_key(): the actions, also those in the row's menu; Enter
 * the way to the record, list_primary_link). ← / → pressed on a row are the keys of the pager (the buttons of
 * Ui:Pagination with a hotkey, data-crud-part="page-previous" / "page-next"), and the focus then goes to the first row of
 * the new page.
 *
 * <div data-controller="row-keys" data-action="keydown->row-keys#press focusin->row-keys#remember overlay:hidden@document->row-keys#restore">
 *     <tr tabindex="-1"> … <button data-row-key="enter">…</button> <a href="…" data-row-key="e">…</a> </tr>
 *
 * The focus starts on the first row when nothing else has it, and comes back to the row it was on when a re-render
 * (a record deleted) or a closed dialog or drawer (the preview) leaves it nowhere. data-row-keys-rows-value is the
 * selector of the rows ("tbody tr").
 */
export default class extends Controller {
    static values = { rows: { type: String, default: 'tbody tr' } };

    async connect() {
        const connection = (this.connection = {});
        listen();
        this.index = 0;
        this.toFirst = false;
        this.rendered = () => {
            if (this.toFirst) {
                this.toFirst = false;
                this.focusRow(0);
            } else {
                this.restore();
            }
        };

        this.restore();

        const component = await getComponent(this.element).catch(() => null);
        // Gone while it was looked for: the next connect() listens to it, so its listener is not added twice.
        if (this.connection !== connection) {
            return;
        }
        this.component = component;
        this.component?.on('render:finished', this.rendered);
    }

    disconnect() {
        this.connection = null;
        this.component?.off('render:finished', this.rendered);
    }

    get rows() {
        return [...this.element.querySelectorAll(this.rowsValue)].filter((row) => row.closest('[data-controller~="row-keys"]') === this.element);
    }

    remember({ target }) {
        const index = this.rows.indexOf(target.closest(this.rowsValue));

        if (index !== -1) {
            this.index = index;
        }
    }

    // Only when the focus is nowhere: never away from a field somebody is typing in.
    restore() {
        if (!document.activeElement || document.activeElement === document.body) {
            this.focusRow(this.index);
        }
    }

    focusRow(index) {
        const rows = this.rows;

        this.index = Math.max(0, Math.min(index, rows.length - 1));
        rows[this.index]?.focus();
    }

    press(event) {
        if (event.defaultPrevented || event.isComposing || !(event.target instanceof Element)) {
            return;
        }

        const row = event.target.closest(this.rowsValue);
        const rows = this.rows;

        if (!row || !rows.includes(row) || fieldOf(event) || !reachable(row, event)) {
            return;
        }

        if (event.target === row && !(event.altKey || event.ctrlKey || event.metaKey || event.shiftKey)) {
            const index = rows.indexOf(row);
            const to = { ArrowUp: index - 1, ArrowDown: index + 1, Home: 0, End: rows.length - 1 }[event.key];

            if (to !== undefined) {
                event.preventDefault();
                this.focusRow(to);

                return;
            }
        }

        const control = this.controlFor(event, row);

        // Enter on a button or a link of the row is that element's own.
        if (!control || control.disabled || event.repeat || (event.key === 'Enter' && event.target !== row)) {
            return;
        }

        event.preventDefault();
        this.toFirst = control.matches('[data-crud-part^="page-"]');
        control.click();
    }

    // What the key asks for: an element of the row with that data-row-key, else a button of the pager with that hotkey.
    controlFor(event, row) {
        const own = [...row.querySelectorAll('[data-row-key]')].find((element) => matchKeys(event, parseKeys(element.dataset.rowKey)));

        return own ?? [...this.element.querySelectorAll('[data-crud-part^="page-"][data-hotkey-key-value]')]
            .find((element) => matchKeys(event, parseKeys(element.dataset.hotkeyKeyValue)));
    }
}
