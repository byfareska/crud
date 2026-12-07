import { Controller } from '@hotwired/stimulus';
import { readJson, writeJson } from '../lib/storage.js';

// Where the widths are remembered, by the name of the panel - the script before the first paint of panel/base.html.twig
// puts them back from there (byfareska_crud.resizable).
export const WIDTHS_KEY = 'panel-widths';

/*
 * The edge of a panel (Ui:ResizeHandle), dragged to change the panel's width, which is remembered by the name of the
 * panel - a separator of WAI-ARIA, which the keyboard moves too:
 *
 * <div role="separator" tabindex="0" aria-orientation="vertical" aria-controls="side-menu" data-controller="resize"
 *      data-resize-name-value="sidebar" data-resize-edge-value="end"
 *      data-action="pointerdown->resize#start pointermove->resize#move pointerup->resize#stop
 *                   pointercancel->resize#stop lostpointercapture->resize#stop dblclick->resize#reset
 *                   keydown->resize#key focus->resize#announce">
 *
 * The panel is the element aria-controls names (else the handle's parent); "edge" is the side of it the handle lies on,
 * "end" or "start" (right and left, the other way round in a language written from the right). The width is not set on
 * the panel: it is the custom property --crud-width-<name> of <html>, which the panel's style puts inside its limits
 * (clamp()). The limits are said there once, and what is remembered is the width the panel really took.
 *
 * ← / → move the edge a step (with Shift four), Home / End to the smallest and the largest width, Enter - or a double
 * click - goes back to the width of the style and forgets the one remembered. aria-valuenow, aria-valuemin and
 * aria-valuemax say the width in pixels.
 */
export default class extends Controller {
    static values = { name: String, edge: { type: String, default: 'end' }, step: { type: Number, default: 16 } };

    connect() {
        // A panel of a theme of yours not named in byfareska_crud.resizable: its width was not put back before the
        // first paint, it is now.
        const remembered = readJson(WIDTHS_KEY, {})?.[this.nameValue];
        if (remembered > 0 && !this.root.getPropertyValue(this.property)) {
            this.root.setProperty(this.property, `${Math.round(remembered)}px`);
        }
        this.announce();
    }

    disconnect() {
        this.release();
    }

    start(event) {
        if (event.button !== 0 || !this.panel) {
            return;
        }
        event.preventDefault();
        this.element.setPointerCapture?.(event.pointerId);
        this.drag = { x: event.clientX, width: this.width };
        // No text selected while the pointer moves, the cursor the same over the whole page - see the theme's stylesheet.
        document.documentElement.setAttribute('data-crud-resizing', '');
    }

    move(event) {
        if (this.drag) {
            this.apply(this.drag.width + (event.clientX - this.drag.x) * this.direction);
        }
    }

    stop() {
        if (this.drag) {
            this.release();
            this.remember();
        }
    }

    key(event) {
        if (event.ctrlKey || event.metaKey || event.altKey || !this.panel) {
            return;
        }
        const across = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
        if (across !== undefined) {
            this.apply(this.width + across * this.stepValue * (event.shiftKey ? 4 : 1) * this.direction);
        } else if (event.key === 'Home' || event.key === 'End') {
            this.apply(event.key === 'Home' ? 0 : 100000);
        } else if (event.key === 'Enter') {
            this.reset();
        } else {
            return;
        }
        // Also so that the keys of the page (the arrows of a pager, the rows of a list) leave this one alone.
        event.preventDefault();
        event.stopPropagation();
        if (event.key !== 'Enter') {
            this.remember();
        }
    }

    reset() {
        this.root.removeProperty(this.property);
        const widths = readJson(WIDTHS_KEY, {});
        if (widths && typeof widths === 'object') {
            delete widths[this.nameValue];
            writeJson(WIDTHS_KEY, widths);
        }
        this.announce();
    }

    // The width and its limits, for assistive technologies: the limits are found by asking the style for the smallest
    // and the largest width (in one go, nothing is painted in between). Not while the panel is not shown.
    announce() {
        if (!this.panel?.offsetWidth) {
            return;
        }
        const own = this.root.getPropertyValue(this.property);
        this.root.setProperty(this.property, '0px');
        const min = this.width;
        this.root.setProperty(this.property, '100000px');
        const max = this.width;
        if (own) {
            this.root.setProperty(this.property, own);
        } else {
            this.root.removeProperty(this.property);
        }
        this.element.setAttribute('aria-valuemin', String(min));
        this.element.setAttribute('aria-valuemax', String(max));
        this.element.setAttribute('aria-valuenow', String(this.width));
    }

    apply(width) {
        this.root.setProperty(this.property, `${Math.max(0, Math.round(width))}px`);
        // Past a limit the panel stops; the property follows it, so the next step starts from what is seen.
        this.root.setProperty(this.property, `${this.width}px`);
        this.element.setAttribute('aria-valuenow', String(this.width));
    }

    remember() {
        const widths = readJson(WIDTHS_KEY, {});
        writeJson(WIDTHS_KEY, { ...(widths && typeof widths === 'object' ? widths : {}), [this.nameValue]: this.width });
    }

    release() {
        this.drag = null;
        document.documentElement.removeAttribute('data-crud-resizing');
    }

    get panel() {
        const controls = this.element.getAttribute('aria-controls');

        return (controls && document.getElementById(controls)) || this.element.parentElement;
    }

    get root() {
        return document.documentElement.style;
    }

    get property() {
        return `--crud-width-${this.nameValue}`;
    }

    // The width the panel takes in the layout - not as an animation scales it.
    get width() {
        return this.panel?.offsetWidth ?? 0;
    }

    // Which way the pointer goes for the panel to grow: towards the edge the handle lies on.
    get direction() {
        const rtl = this.panel && getComputedStyle(this.panel).direction === 'rtl';

        return (this.edgeValue === 'start' ? -1 : 1) * (rtl ? -1 : 1);
    }
}
