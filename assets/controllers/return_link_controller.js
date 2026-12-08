import { Controller } from '@hotwired/stimulus';

// The query parameter the pages of a record carry the list in (ListState::PARAMETER).
const PARAMETER = 'return';

/*
 * A link of the page of a list outside it - "new", a page of the whole resource - that leads there with the list as it
 * is when the link is followed (?return=), so the way back of that page brings the list back as it was left: the list
 * changes its page, filters and order without the page being loaded, and says them on its root after each render
 * (data-crud-return, of the resource in data-crud-return-of). Set as the link is clicked (by a key too), opened in
 * another tab or its menu opened; without such a list on the page the link stays as it is.
 *
 * <a href="/users/new" data-controller="return-link" data-return-link-list-value="user">
 */
export default class extends Controller {
    static values = { list: String };

    connect() {
        this.update = () => this.follow();
        for (const type of ['click', 'auxclick', 'contextmenu']) {
            this.element.addEventListener(type, this.update, true);
        }
    }

    disconnect() {
        for (const type of ['click', 'auxclick', 'contextmenu']) {
            this.element.removeEventListener(type, this.update, true);
        }
    }

    follow() {
        const list = [...document.querySelectorAll('[data-crud-return-of]')]
            .find((candidate) => candidate.dataset.crudReturnOf === this.listValue);
        const href = this.element.getAttribute('href');
        if (!list || href === null) {
            return;
        }

        const url = new URL(href, window.location.href);
        const state = list.dataset.crudReturn ?? '';
        if (state === '') {
            url.searchParams.delete(PARAMETER);
        } else {
            url.searchParams.set(PARAMETER, state);
        }
        this.element.setAttribute('href', url.origin === window.location.origin ? url.pathname + url.search + url.hash : url.href);
    }
}
