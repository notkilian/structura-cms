/**
 * Structura CMS – Template "default": Menü-Schalter für kleine Bildschirme
 *
 * Ohne JavaScript bleibt die Kategorienavigation sichtbar und der Schalter
 * verborgen. Mit JavaScript klappt die Navigation auf kleinen Geräten ein
 * und lässt sich über den Schalter öffnen und schließen.
 */
(function () {
    'use strict';

    var header = document.querySelector('.site-header');
    if (!header) {
        return;
    }

    var toggle = header.querySelector('.site-nav-toggle');
    var nav = header.querySelector('.site-nav');
    if (!toggle || !nav) {
        return;
    }

    var breakpoint = parseInt(header.getAttribute('data-nav-breakpoint') || '640', 10);
    if (!(breakpoint > 0)) {
        breakpoint = 640;
    }
    var mobileQuery = window.matchMedia('(max-width: ' + breakpoint + 'px)');

    function isOpen() {
        return header.classList.contains('is-nav-open');
    }

    function setOpen(open) {
        header.classList.toggle('is-nav-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    header.classList.add('is-nav-ready');
    toggle.hidden = false;

    toggle.addEventListener('click', function () {
        setOpen(!isOpen());
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && isOpen()) {
            setOpen(false);
            toggle.focus();
        }
    });

    document.addEventListener('click', function (event) {
        if (isOpen() && !header.contains(event.target)) {
            setOpen(false);
        }
    });

    var onBreakpointChange = function (event) {
        if (!event.matches) {
            setOpen(false);
        }
    };

    if (typeof mobileQuery.addEventListener === 'function') {
        mobileQuery.addEventListener('change', onBreakpointChange);
    } else if (typeof mobileQuery.addListener === 'function') {
        mobileQuery.addListener(onBreakpointChange);
    }
})();
