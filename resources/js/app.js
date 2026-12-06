/**
 * BookStay single-page navigation.
 *
 * Every same-origin link is routed through Livewire's navigate pipeline, so the
 * document is never fully reloaded. Links that must stay native (file downloads,
 * external sites, new tabs, or anything explicitly opted out) are ignored.
 */
const shouldHandle = (anchor, event) => {
    if (event.defaultPrevented || event.button !== 0) {
        return false;
    }

    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return false;
    }

    if (! (anchor instanceof HTMLAnchorElement) || ! anchor.href) {
        return false;
    }

    if (anchor.target && anchor.target !== '_self') {
        return false;
    }

    if (anchor.hasAttribute('download') || anchor.hasAttribute('data-no-spa')) {
        return false;
    }

    // Livewire already intercepts links that opt in with wire:navigate.
    if (anchor.hasAttribute('wire:navigate')) {
        return false;
    }

    const url = new URL(anchor.href, window.location.href);

    if (url.origin !== window.location.origin) {
        return false;
    }

    if (! ['http:', 'https:'].includes(url.protocol)) {
        return false;
    }

    return true;
};

document.addEventListener('livewire:init', () => {
    document.addEventListener('click', (event) => {
        const anchor = event.target.closest('a[href]');

        if (! shouldHandle(anchor, event)) {
            return;
        }

        const url = new URL(anchor.href, window.location.href);
        const isSamePage = url.pathname === window.location.pathname && url.search === window.location.search;

        event.preventDefault();

        // A link to the page you are already on should scroll, not navigate.
        if (isSamePage) {
            const fragment = url.hash ? document.getElementById(decodeURIComponent(url.hash.slice(1))) : null;

            if (fragment) {
                fragment.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

            return;
        }

        window.Livewire.navigate(url.pathname + url.search + url.hash);
    });

    if (import.meta.env.DEV) {
        document.addEventListener('livewire:navigated', () => {
            console.debug('[BookStay] navigated to', window.location.pathname);
        });
    }
});
