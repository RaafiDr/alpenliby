import { registerSW } from 'virtual:pwa-register';

/**
 * Register the service worker and bridge its events to the DOM so the
 * Blade/Alpine UI can show update, offline-ready, and install prompts.
 */
export function initPwa() {
    if (!('serviceWorker' in navigator)) {
        return;
    }

    const updateServiceWorker = registerSW({
        immediate: true,
        onNeedRefresh() {
            window.dispatchEvent(new Event('pwa:need-refresh'));
        },
        onOfflineReady() {
            window.dispatchEvent(new Event('pwa:offline-ready'));
        },
        onRegisteredSW(swUrl, registration) {
            if (registration !== null) {
                setInterval(() => registration.update(), 60 * 60 * 1000);
            }
        },
    });

    window.addEventListener('pwa:update', () => updateServiceWorker(true));
}

let deferredInstallPrompt = null;

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;
    window.dispatchEvent(new Event('pwa:install-available'));
});

window.addEventListener('pwa:install', async () => {
    if (deferredInstallPrompt === null) {
        return;
    }

    deferredInstallPrompt.prompt();

    try {
        await deferredInstallPrompt.userChoice;
    } finally {
        deferredInstallPrompt = null;
        window.dispatchEvent(new Event('pwa:install-dismissed'));
    }
});

window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;
    window.dispatchEvent(new Event('pwa:installed'));
});
