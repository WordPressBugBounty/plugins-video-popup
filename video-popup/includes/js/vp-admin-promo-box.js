/**
 * Video Popup: global admin promo box.
 *
 * Attaches the box to the plugin's top level admin menu item, points an
 * arrow at it, and saves the closed state in user meta via AJAX when the user
 * closes the box. The server also checks it, so a closed box is never printed.
 */
(function () {
    'use strict';

    var box = document.getElementById('vp-promo-box');
    if (!box) {
        return;
    }

    var config = window.vpPromoBox || {};
    var menuSelector = '#adminmenu li.menu-top.toplevel_page_video_popup';
    var ticking = false;

    function clamp(value, min, max) {
        return Math.min(Math.max(value, min), Math.max(min, max));
    }

    /**
     * Place the box beside the plugin menu item and aim the arrow at it.
     */
    function positionBox() {
        if (window.innerWidth <= 782) {
            return;
        }

        var item = document.querySelector(menuSelector);
        var row = item ? (item.querySelector(':scope > a') || item) : null;

        if (!row) {
            box.classList.add('is-floating-vpbpm', 'is-ready-vpbpm');
            return;
        }

        var rect = row.getBoundingClientRect();
        var isRtl = document.documentElement.dir === 'rtl' || document.body.classList.contains('rtl');
        var offset = isRtl ? document.documentElement.clientWidth - rect.left : rect.right;

        var adminBar = document.getElementById('wpadminbar');
        var minTop = (adminBar ? adminBar.offsetHeight : 0) + 8;
        var height = box.offsetHeight;
        var center = rect.top + rect.height / 2;

        var top = clamp(center - 26, minTop, window.innerHeight - height - 8);
        // 1px accounts for the box top border.
        var arrow = clamp(center - top - 1, 14, height - 14);

        box.classList.remove('is-floating-vpbpm');
        box.style.setProperty('--vp-pb-offset', offset + 'px');
        box.style.setProperty('--vp-pb-top', top + 'px');
        box.style.setProperty('--vp-pb-arrow', arrow + 'px');
        box.classList.add('is-ready-vpbpm');
    }

    function schedulePosition() {
        if (ticking) {
            return;
        }
        ticking = true;
        window.requestAnimationFrame(function () {
            ticking = false;
            positionBox();
        });
    }

    /**
     * Save the closed state for the current user (stored in user meta).
     */
    function saveClosedState() {
        if (!config.ajaxUrl || !config.nonce || !window.fetch) {
            return;
        }

        var body = new URLSearchParams();
        body.append('action', 'vp_dismiss_promo_box');
        body.append('nonce', config.nonce);

        window.fetch(config.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            body: body
        }).catch(function () {});
    }

    function closeBox() {
        saveClosedState();
        box.classList.add('is-closing-vpbpm');
        window.setTimeout(function () {
            if (box.parentNode) {
                box.parentNode.removeChild(box);
            }
        }, 220);
    }

    var closeBtn = box.querySelector('.vp-promo-box__close');
    if (closeBtn) {
        closeBtn.addEventListener('click', closeBox);
    }

    positionBox();
    window.addEventListener('load', positionBox);
    window.addEventListener('resize', schedulePosition);
    window.addEventListener('scroll', schedulePosition, { passive: true });

    // The menu changes when it is folded or when other items open or close.
    if (window.MutationObserver) {
        var observer = new MutationObserver(schedulePosition);
        observer.observe(document.body, { attributes: true, attributeFilter: ['class'] });

        var menu = document.getElementById('adminmenu');
        if (menu) {
            observer.observe(menu, { attributes: true, attributeFilter: ['class'], subtree: true });
        }
    }
})();