/**
 * Destination sub-navigation: marks the link of the section currently in view (aria-current="true").
 */
export function initPageNav() {
    const nav = document.querySelector('[data-page-nav]');
    if (!nav || !('IntersectionObserver' in window)) {
        return;
    }

    const links = new Map();
    nav.querySelectorAll('a[href^="#"]').forEach((link) => {
        const target = document.getElementById(decodeURIComponent(link.hash.slice(1)));
        if (target) {
            links.set(target, link);
        }
    });
    if (!links.size) {
        return;
    }

    const visible = new Set();
    const update = () => {
        const sections = [...links.keys()].filter((section) => visible.has(section));
        const current = sections.length ? sections[0] : null;
        links.forEach((link, section) => {
            if (section === current) {
                link.setAttribute('aria-current', 'true');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                visible.add(entry.target);
            } else {
                visible.delete(entry.target);
            }
        });
        update();
    }, { rootMargin: '-20% 0px -60% 0px' });

    links.forEach((_link, section) => observer.observe(section));
}
