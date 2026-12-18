/**
 * Google AdSense: loaded only when the page head names a publisher (some placement shows AdSense),
 * after the page has loaded and the browser is idle – keeps LCP and TBT free of ad code.
 * Consent (DSGVO/TCF) is handled by Google's own certified consent message, configured in the AdSense account.
 */
export function initAds() {
    const meta = document.querySelector('meta[name="hio-adsense"]');
    const units = document.querySelectorAll('ins.adsbygoogle');
    bindConsentLink();
    if (!meta || !units.length) {
        return;
    }

    const client = meta.getAttribute('content');
    const load = () => {
        const script = document.createElement('script');
        script.async = true;
        script.crossOrigin = 'anonymous';
        script.src = `https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=${encodeURIComponent(client)}`;
        document.head.appendChild(script);
        units.forEach(() => {
            (window.adsbygoogle = window.adsbygoogle || []).push({});
        });
    };

    const idle = window.requestIdleCallback || ((fn) => window.setTimeout(fn, 1500));
    if (document.readyState === 'complete') {
        idle(load);
    } else {
        window.addEventListener('load', () => idle(load), { once: true });
    }
}

/**
 * Footer button "Cookie-Einstellungen": reopens Google's consent message (Funding Choices API).
 */
function bindConsentLink() {
    document.querySelectorAll('[data-consent-settings]').forEach((button) => {
        button.addEventListener('click', () => {
            window.googlefc = window.googlefc || {};
            window.googlefc.callbackQueue = window.googlefc.callbackQueue || [];
            window.googlefc.callbackQueue.push(() => window.googlefc.showRevocationMessage?.());
        });
    });
}
