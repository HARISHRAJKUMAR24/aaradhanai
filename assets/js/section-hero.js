(() => {
    'use strict';

    const hero = document.getElementById('section-hero');
    if (!hero) return;

    // Native anchor works without JS. Offset for sticky navigation.
    const header = document.querySelector('.top');
    const setOffset = () => {
        const height = header ? header.getBoundingClientRect().height : 80;
        document.documentElement.style.setProperty('--aa-home-header-offset', Math.ceil(height + 16) + 'px');
    };
    setOffset();
    window.addEventListener('resize', setOffset, { passive: true });
    if (header && typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(setOffset).observe(header);
    }

    // Do not modify logo opacity or filters. Show brand text if loading fails.
    const logo = hero.querySelector('.aa-cel-logo-image');
    const fallback = hero.querySelector('.aa-cel-logo-fallback');
    if (logo && fallback) {
        const showFallback = () => {
            logo.hidden = true;
            fallback.hidden = false;
        };
        logo.addEventListener('error', showFallback, { once: true });
        if (logo.complete && !logo.naturalWidth) showFallback();
    }

    // Localize known UI labels in existing server-rendered cards.
    // Preserve original links, icons, UTM attributes and DB text.
    const labels = new Map([
        ['Explore Predictions', 'ஜோதிடப் பலன்களை அறிய'],
        ['Explore Prediction', 'பலன்களை அறிய'],
        ['Explore', 'பலன்களை அறிய'],
        ['Explore Now', 'இப்போது அறிய'],
        ['View Details', 'விவரங்களை அறிய'],
        ['Get Your Prediction', 'உங்கள் பலன்களைப் பெறுங்கள்'],
        ['Start Now', 'இப்போது தொடங்குங்கள்'],
        ['View Predictions', 'ஜோதிடப் பலன்களை அறிய'],
        ['View Prediction', 'பலன்களை அறிய'],
        ['Get Prediction', 'பலன்களைப் பெறுங்கள்'],
        ['Get Report', 'அறிக்கையைப் பெறுங்கள்'],
        ['View Report', 'அறிக்கையைப் பார்க்க'],
        ['Read More', 'மேலும் அறிய'],
        ['Learn More', 'மேலும் அறிய'],
        ['Explore Tool', 'பயன்படுத்துங்கள்'],
        ['Free', 'இலவசம்']
    ]);
    const selectors = [
        '#services a', '#services button',
        '#services .service-link', '#services [class*="cta"]',
        '#services [class*="price"]', '#services [class*="badge"]',
        '#addon-tools .at-cta', '#addon-tools .at-price'
    ];
    document.querySelectorAll(selectors.join(',')).forEach(el => {
        const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
        while (walker.nextNode()) {
            const node = walker.currentNode;
            if (node.parentElement.closest('h1,h2,h3,h4,h5,h6,p,strong,.at-list-name')) continue;
            const match = node.nodeValue.match(/^(\s*)(.*?)(\s*(?:→|›|»|&rarr;)?\s*)$/s);
            if (match && labels.has(match[2])) {
                node.nodeValue = match[1] + labels.get(match[2]) + match[3];
            }
        }
    });
})();
