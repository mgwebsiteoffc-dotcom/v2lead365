// PWA support: service worker registration + an Alpine store that drives the
// "Install app" banner / menu item (see layouts/partials/pwa-install.blade.php).

const DISMISS_KEY = 'lead365_pwa_install_dismissed_until';
const DISMISS_DAYS = 14;

// beforeinstallprompt can fire before Alpine's store is initialised, so
// capture it at module load and let the store pick it up.
let earlyPrompt = null;
window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    earlyPrompt = event;
});

function readDismissedUntil() {
    try {
        return Number(localStorage.getItem(DISMISS_KEY)) || 0;
    } catch (e) {
        return 0;
    }
}

export function setupPwa(Alpine) {
    // app.js is also loaded on public pages; only the authenticated layout
    // links the app manifest (pwa-head partial), so use it as the opt-in.
    const optedIn = document.querySelector('link[rel="manifest"][href="/manifest.webmanifest"]') !== null;

    if (optedIn && 'serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        });
    }

    const isStandalone = window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;

    // iPadOS reports itself as a Mac, hence the touch-points check.
    const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

    Alpine.store('pwa', {
        deferredPrompt: null,
        standalone: isStandalone,
        isIos,
        dismissedUntil: readDismissedUntil(),
        iosHelpOpen: false,

        init() {
            this.deferredPrompt = earlyPrompt;

            window.addEventListener('beforeinstallprompt', (event) => {
                event.preventDefault();
                this.deferredPrompt = event;
            });

            window.addEventListener('appinstalled', () => {
                this.deferredPrompt = null;
                this.standalone = true;
                this.iosHelpOpen = false;
            });
        },

        // Chromium browsers expose a prompt event; iOS Safari has no install
        // API, so we show manual "Add to Home Screen" steps instead.
        get canInstall() {
            return !this.standalone && (this.deferredPrompt !== null || this.isIos);
        },

        get showBanner() {
            return this.canInstall && Date.now() > this.dismissedUntil;
        },

        async install() {
            if (this.deferredPrompt) {
                const prompt = this.deferredPrompt;
                this.deferredPrompt = null;
                prompt.prompt();
                await prompt.userChoice;
            } else if (this.isIos) {
                this.iosHelpOpen = true;
            }
        },

        dismiss() {
            this.dismissedUntil = Date.now() + DISMISS_DAYS * 24 * 60 * 60 * 1000;

            try {
                localStorage.setItem(DISMISS_KEY, String(this.dismissedUntil));
            } catch (e) {
                // Storage blocked (private mode): banner just returns next page load.
            }
        },
    });
}
