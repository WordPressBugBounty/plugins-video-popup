(function () {
    'use strict';

    /**
     * Premium CTA card: "Minimize" / "Expand" button
     * The state is saved in a cookie for 30 days (no AJAX).
     * This file loads in the <head>, so the minimized class is added before the page shows (no flash).
     * @since 2.5
     */

    var COOKIE_NAME = 'vp_cta_minimized';
    var COOKIE_DAYS = 30;
    var MIN_CLASS = 'vp-cta-is-min';
    var root = document.documentElement;

    function isMinimized() {
        return document.cookie.split('; ').indexOf(COOKIE_NAME + '=1') !== -1;
    }

    function saveState(minimized) {
        if (minimized) {
            var expires = new Date(Date.now() + COOKIE_DAYS * 86400000).toUTCString();
            document.cookie = COOKIE_NAME + '=1; expires=' + expires + '; path=/; SameSite=Lax';
        } else {
            document.cookie = COOKIE_NAME + '=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; SameSite=Lax';
        }
    }

    function updateButtons(minimized) {
        var buttons = document.querySelectorAll('.vp-cta-toggle');
        for (var i = 0; i < buttons.length; i++) {
            var label = buttons[i].getAttribute(minimized ? 'data-label-max' : 'data-label-min') || '';
            buttons[i].setAttribute('aria-expanded', minimized ? 'false' : 'true');
            buttons[i].setAttribute('aria-label', label);
            buttons[i].setAttribute('title', label);
        }
    }

    if (isMinimized()) {
        root.classList.add(MIN_CLASS);
    }

    document.addEventListener('DOMContentLoaded', function () {
        updateButtons(root.classList.contains(MIN_CLASS));
    });

    document.addEventListener('click', function (e) {
        var button = e.target instanceof Element ? e.target.closest('.vp-cta-toggle') : null;
        if (!button) {
            return;
        }

        e.preventDefault();

        var minimized = root.classList.toggle(MIN_CLASS);
        saveState(minimized);
        updateButtons(minimized);
    });
})();

(function () {
    'use strict';

    /**
     * Premium promo rows (General Settings and Public On-Page Load pages): a "Minimize" / "Expand" button on each row
     * Each row is saved on its own, in one cookie for 30 days (no AJAX). The key is the admin page + the row id,
     * because the two pages have rows with the same id.
     * This file loads in the <head>, so the minimized rows are hidden before the page shows (no flash),
     * with a small <style> written for the saved rows.
     * @since 2.5
     */

    var COOKIE_NAME = 'vp_promo_min';
    var COOKIE_DAYS = 30;
    var page = (window.location.search.match(/[?&]page=([^&]+)/) || [])[1] || '';
    var style = document.createElement('style');
    document.head.appendChild(style);

    function getSaved() {
        var match = document.cookie.match(/(?:^|; )vp_promo_min=([^;]*)/);
        return match ? decodeURIComponent(match[1]).split('|').filter(Boolean) : [];
    }

    function save(list) {
        var expires = new Date(Date.now() + COOKIE_DAYS * 86400000).toUTCString();
        document.cookie = COOKIE_NAME + '=' + encodeURIComponent(list.join('|')) + '; expires=' + expires + '; path=/; SameSite=Lax';
    }

    // The rows of this page that are minimized (their ids)
    function minimizedIds() {
        var prefix = page + ':';
        return getSaved().filter(function (key) { return key.indexOf(prefix) === 0; }).map(function (key) { return key.slice(prefix.length); });
    }

    // A minimized row keeps its title and its main button, and hides the text and the other buttons
    function render() {
        var css = '';
        minimizedIds().forEach(function (id) {
            if (!/^[A-Za-z0-9_-]+$/.test(id)) {
                return;
            }
            css += '#' + id + ' .vp-option-tagline, #' + id + ' .vp-promo-demos { display: none !important; }';
            css += '#' + id + ' .vp-promo-unlock-wrap { margin-top: 0; }';
            css += '#' + id + ' .vp-promo-toggle svg { transform: rotate(180deg); }';
        });
        style.textContent = css;
    }

    function updateButtons() {
        var ids = minimizedIds();
        var buttons = document.querySelectorAll('.vp-promo-toggle');
        for (var i = 0; i < buttons.length; i++) {
            var box = buttons[i].closest('.vp-promo-mode-preview');
            var minimized = box && ids.indexOf(box.id) !== -1;
            var label = buttons[i].getAttribute(minimized ? 'data-label-max' : 'data-label-min') || '';
            buttons[i].setAttribute('aria-expanded', minimized ? 'false' : 'true');
            buttons[i].setAttribute('aria-label', label);
            buttons[i].setAttribute('title', label);
        }
    }

    render();

    document.addEventListener('DOMContentLoaded', updateButtons);

    document.addEventListener('click', function (e) {
        var button = e.target instanceof Element ? e.target.closest('.vp-promo-toggle') : null;
        if (!button) {
            return;
        }

        e.preventDefault();

        var box = button.closest('.vp-promo-mode-preview');
        if (!box || !box.id) {
            return;
        }

        var key = page + ':' + box.id;
        var list = getSaved();
        var index = list.indexOf(key);
        if (index === -1) {
            list.push(key);
        } else {
            list.splice(index, 1);
        }

        save(list);
        render();
        updateButtons();
    });
})();