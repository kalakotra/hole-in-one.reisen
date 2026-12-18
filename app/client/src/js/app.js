// Bootstrap components used by the theme (imported individually).
import Offcanvas from 'bootstrap/js/dist/offcanvas';

import { initOffcanvasNav } from './modules/offcanvas-nav.js';
import { initPageNav } from './modules/page-nav.js';
import { initAutoSubmit } from './modules/auto-submit.js';
import { initAds } from './modules/ads.js';

// Keep a reference so tree-shaking does not drop the data-API registration.
window.bootstrap = { Offcanvas };
document.documentElement.classList.add('js');

const ready = (fn) => {
    if (document.readyState !== 'loading') {
        fn();
    } else {
        document.addEventListener('DOMContentLoaded', fn, { once: true });
    }
};

ready(() => {
    initOffcanvasNav(Offcanvas);
    initPageNav();
    initAutoSubmit();
    initAds();
});
