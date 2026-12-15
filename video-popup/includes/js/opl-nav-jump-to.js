(function () {
    'use strict';

    var nav = document.getElementById('vp-toc');
    if (!nav) { return; }

    var list = nav.querySelector('.vp-toc-list');
    var links = Array.prototype.slice.call(nav.querySelectorAll('.vp-toc-list a[href^="#"]'));
    var pairs = [];

    links.forEach(function (a) {
        var target = document.getElementById(a.getAttribute('href').slice(1));
        if (target) { pairs.push({ link: a, target: target }); }
    });

    // Keeps the page height stable while the nav is fixed.
    var placeholder = document.createElement('div');
    placeholder.className = 'vp-toc-placeholder';
    nav.parentNode.insertBefore(placeholder, nav);

    var isFixed = false;
    var ticking = false;
    var activeLink = null;

    function adminBarHeight() {
        var bar = document.getElementById('wpadminbar');
        if (bar && window.getComputedStyle(bar).position === 'fixed') {
            return bar.offsetHeight;
        }
        return 0;
    }

    function clearActive() {
        if (activeLink) {
            activeLink.classList.remove('vp-toc-active');
            activeLink.removeAttribute('aria-current');
            activeLink = null;
        }
    }

    function reset() {
        if (!isFixed) { return; }
        nav.classList.remove('vp-toc-fixed');
        placeholder.classList.remove('vp-active');
        nav.style.top = '';
        nav.style.left = '';
        nav.style.width = '';
        isFixed = false;
        clearActive();
    }

    function updateActive(offset) {
        var current = null;

        for (var i = 0; i < pairs.length; i++) {
            if (pairs[i].target.getBoundingClientRect().top <= offset + 40) {
                current = pairs[i].link;
            }
        }

        // Last section is short, so mark it active when the page bottom is reached.
        if (pairs.length && window.innerHeight + window.pageYOffset >= document.documentElement.scrollHeight - 2) {
            current = pairs[pairs.length - 1].link;
        }

        if (current === activeLink) { return; }

        clearActive();

        if (current) {
            current.classList.add('vp-toc-active');
            current.setAttribute('aria-current', 'true');
            activeLink = current;

            // Keep the active item visible when the compact nav scrolls sideways.
            if (list && list.scrollWidth > list.clientWidth + 1) {
                var lr = list.getBoundingClientRect();
                var ar = current.getBoundingClientRect();
                var delta = (ar.left + ar.width / 2) - (lr.left + lr.width / 2);
                list.scrollBy({ left: delta, behavior: 'smooth' });
            }
        }
    }

    function update() {
        ticking = false;

        var top = adminBarHeight();
        var flowTop = (isFixed ? placeholder : nav).getBoundingClientRect().top;

        if (!isFixed && flowTop <= top) {
            placeholder.style.height = nav.offsetHeight + 'px';
            placeholder.style.marginTop = window.getComputedStyle(nav).marginTop;
            placeholder.classList.add('vp-active');
            nav.classList.add('vp-toc-fixed');
            isFixed = true;
        } else if (isFixed && flowTop > top) {
            reset();
        }

        if (isFixed) {
            var r = placeholder.getBoundingClientRect();
            nav.style.top = top + 'px';
            nav.style.left = r.left + 'px';
            nav.style.width = r.width + 'px';
            updateActive(top + nav.offsetHeight);
        }
    }

    function onScroll() {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', function () {
        reset(); // re-measure the expanded height on the next update
        onScroll();
    });

    update();
})();