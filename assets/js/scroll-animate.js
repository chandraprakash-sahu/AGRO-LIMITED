/**
 * scroll-animate.js
 * ------------------------------------------------------------------
 * Adds a "3D reveal on scroll" effect (fade + tilt + rise into place)
 * to the site without requiring every page to be rewritten by hand.
 *
 * How it works:
 *   1. On load, it tags a generic list of existing components
 *      (product cards, category cards, stat cards, section headings, etc.)
 *      with the .reveal-3d / .reveal-fade classes defined in
 *      assets/css/scroll-animate.css.
 *   2. Anything that already has .reveal-3d or .reveal-fade in its markup
 *      (added by hand on a specific page) is picked up too.
 *   3. An IntersectionObserver adds .is-visible the first time each
 *      element scrolls into the viewport, which triggers the CSS
 *      transition. Each element only animates once.
 *
 * Progressive enhancement: the CSS only hides an element once it carries
 * the .reveal-3d/.reveal-fade class, and that class is only ever added by
 * this script. So if JavaScript is off, every page still renders normally
 * with full content visible - nothing depends on this script to be usable.
 * ------------------------------------------------------------------
 */
(function () {
    'use strict';

    // Selectors that get the bold 3D tilt treatment.
    var TILT_SELECTORS = [
        '.product-card',
        '.category-card',
        '.stats-card',
        '.related-card',
        '.product-info-card',
        '.user-card',
        '.verify-card',
        '.login-card',
        '.register-card'
    ];

    // Selectors that get a gentler fade+rise (better for headings/paragraphs).
    var FADE_SELECTORS = [
        '.products-hero h1',
        '.products-hero p',
        'section h2',
        '.footer-title'
    ];

    function alreadyTagged(el) {
        return el.classList.contains('reveal-3d') || el.classList.contains('reveal-fade');
    }

    function tag(selectorList, className) {
        selectorList.forEach(function (selector) {
            var nodes = document.querySelectorAll(selector);
            nodes.forEach(function (el) {
                if (!alreadyTagged(el)) {
                    el.classList.add(className);
                }
            });
        });
    }

    function applyStagger() {
        // Group sibling reveal-3d elements (e.g. a grid of product cards) and
        // give each one a slightly longer delay than the last, up to 6 steps,
        // so a row of cards animates in like a wave instead of all at once.
        var parentIndex = new Map();
        document.querySelectorAll('.reveal-3d').forEach(function (el) {
            var parent = el.parentElement || document.body;
            var count = parentIndex.get(parent) || 0;
            if (count < 6) {
                el.setAttribute('data-reveal-delay', String(count));
            }
            parentIndex.set(parent, count + 1);
        });
    }

    function initObserver() {
        var targets = document.querySelectorAll('.reveal-3d, .reveal-fade');
        if (!targets.length) return;

        if (!('IntersectionObserver' in window)) {
            // Very old browser: just show everything immediately.
            targets.forEach(function (el) { el.classList.add('is-visible'); });
            return;
        }

        var observer = new IntersectionObserver(function (entries, obs) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        }, {
            root: null,
            rootMargin: '0px 0px -8% 0px',
            threshold: 0.12
        });

        targets.forEach(function (el) { observer.observe(el); });
    }

    document.addEventListener('DOMContentLoaded', function () {
        tag(TILT_SELECTORS, 'reveal-3d');
        tag(FADE_SELECTORS, 'reveal-fade');
        applyStagger();
        initObserver();
    });
})();
