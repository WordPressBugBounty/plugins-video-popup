(function () {
    'use strict';

    /**
     * Shortcode Reference page scripts
     */

    var page = document.querySelector('.vp-shortcode-page');

    /**
     * Code samples: clicking a sample marked with data-vp-select selects all its text, ready to copy
     */
    document.addEventListener('click', function (e) {
        var target = e.target instanceof Element ? e.target.closest('[data-vp-select]') : null;
        if (target && typeof target.select === 'function') {
            target.select();
        }
    });

    /**
     * Code samples: a "Copy" button in the corner of each sample marked with data-vp-select.
     * The labels come from the page (data-vp-copy and data-vp-copied), so they are translatable.
     */
    if (page) {
        var copyLabel = page.getAttribute('data-vp-copy') || 'Copy';
        var copiedLabel = page.getAttribute('data-vp-copied') || 'Copied!';

        var copyText = function (field, done) {
            var text = field.value;
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done, function () {
                    field.select();
                    try { document.execCommand('copy'); } catch (err) { /* the text stays selected */ }
                    done();
                });
                return;
            }
            field.select();
            try { document.execCommand('copy'); } catch (err) { /* the text stays selected */ }
            done();
        };

        page.querySelectorAll('textarea.vp-code-sample[data-vp-select]').forEach(function (field) {
            var wrap = document.createElement('div');
            wrap.className = 'vp-code-wrap';
            // Keep the sample's bottom space on the wrapper, so the layout does not change
            wrap.style.marginBottom = window.getComputedStyle(field).marginBottom;
            field.style.marginBottom = '0';
            field.parentNode.insertBefore(wrap, field);
            wrap.appendChild(field);

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'vp-code-copy';
            btn.textContent = copyLabel;
            wrap.appendChild(btn);

            var timer = null;
            btn.addEventListener('click', function () {
                copyText(field, function () {
                    btn.textContent = copiedLabel;
                    btn.classList.add('vp-copied');
                    clearTimeout(timer);
                    timer = setTimeout(function () {
                        btn.textContent = copyLabel;
                        btn.classList.remove('vp-copied');
                    }, 1600);
                });
            });
        });
    }

    /**
     * "Back to top" button
     * Shows after scrolling down 400px and scrolls smoothly back to the top on click
     */
    var btn = document.getElementById('vp-back-to-top');
    if (!btn) { return; }

    function toggleBtn() {
        btn.classList.toggle('vp-visible', window.pageYOffset > 400);
    }

    window.addEventListener('scroll', toggleBtn, { passive: true });

    btn.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    toggleBtn();
})();
