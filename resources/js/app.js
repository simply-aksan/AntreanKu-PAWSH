/**
 * PAWSH! Global Client Orchestrator
 * 1. Dynamically lazy-loads the Three.js 3D cat mascot ONLY on pages containing #pawsh-cat-3d
 * 2. Releases WebGL cleanly before Livewire SPA navigation swaps DOM
 * 3. Pre-warms safe header wire:navigate.hover links into Livewire's built-in 30s prefetch cache
 *    on browser idle so page transitions complete in ~0.01s-0.05s even on instant clicks or mobile taps
 */
let catModulePromise = null;
let warmTimer = null;
const recentlyWarmed = new Map();
const WARM_TTL_MS = 25000;

function bootCatIfPresent() {
    const container = document.getElementById('pawsh-cat-3d');
    if (!container) {
        if (catModulePromise) {
            catModulePromise.then((mod) => mod.cleanupCatViewer());
        }

        return;
    }

    if (!catModulePromise) {
        catModulePromise = import('./cat-mascot-3d.js');
    }

    catModulePromise.then((mod) => mod.initCatViewerIfPresent());
}

function scheduleHeaderPrefetchWarmup() {
    if (warmTimer !== null) {
        clearTimeout(warmTimer);
        warmTimer = null;
    }

    // Respect user Data Saver preference
    if (navigator.connection && navigator.connection.saveData) {
        return;
    }

    const startWarmup = () => {
        const now = Date.now();
        const currentKey = window.location.pathname + window.location.search;
        const links = document.querySelectorAll('header a[wire\\:navigate\\.hover]');
        const targets = [];
        const seen = new Set();

        links.forEach((link) => {
            const href = link.getAttribute('href');
            if (!href) {
                return;
            }

            let url;
            try {
                url = new URL(href, window.location.origin);
            } catch {
                return;
            }

            if (url.origin !== window.location.origin) {
                return;
            }

            const key = url.pathname + url.search;
            if (key === currentKey || seen.has(key)) {
                return;
            }

            const lastWarmed = recentlyWarmed.get(key) || 0;
            if (now - lastWarmed < WARM_TTL_MS) {
                return;
            }

            seen.add(key);
            targets.push({ link, key });
        });

        targets.slice(0, 4).forEach(({ link, key }, idx) => {
            setTimeout(() => {
                if (!document.contains(link)) {
                    return;
                }

                recentlyWarmed.set(key, Date.now());
                link.dispatchEvent(new MouseEvent('mouseenter', { bubbles: false }));
            }, idx * 90);
        });
    };

    warmTimer = setTimeout(() => {
        warmTimer = null;
        if (typeof window.requestIdleCallback === 'function') {
            window.requestIdleCallback(startWarmup, { timeout: 600 });
        } else {
            startWarmup();
        }
    }, 220);
}

function onPageReady() {
    recentlyWarmed.delete(window.location.pathname + window.location.search);
    bootCatIfPresent();
    scheduleHeaderPrefetchWarmup();
}

document.addEventListener('livewire:navigating', () => {
    if (warmTimer !== null) {
        clearTimeout(warmTimer);
        warmTimer = null;
    }

    if (catModulePromise) {
        catModulePromise.then((mod) => mod.cleanupCatViewer());
    }
});

document.addEventListener('livewire:navigated', onPageReady);

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', onPageReady, { once: true });
} else {
    onPageReady();
}
