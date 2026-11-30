import '../css/app.css';
import './bootstrap';

import { createInertiaApp, router } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import toast from 'react-hot-toast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

// Handle bfcache restoration to ensure unauthenticated back navigation revalidates with server
if (typeof window !== 'undefined') {
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            window.location.reload();
        }
    });

    let lastVisitUrl: string | null = null;
    let lastVisitMethod = 'get';

    router.on('start', (event: any) => {
        const visit = event?.detail?.visit;
        lastVisitMethod = String(visit?.method || 'get').toLowerCase();
        const rawUrl = visit?.url;
        if (typeof rawUrl === 'string') {
            lastVisitUrl = new URL(rawUrl, window.location.origin).href;
        } else if (rawUrl?.href) {
            lastVisitUrl = rawUrl.href;
        } else {
            lastVisitUrl = null;
        }
    });

    // Prevent Inertia's blank iframe modal on non-Inertia HTML responses (e.g. mobile 419/proxy/502)
    router.on('invalid', (event: any) => {
        event.preventDefault();

        const response = event?.detail?.response;
        const status = response?.status;
        const targetUrl =
            lastVisitMethod === 'get' && lastVisitUrl
                ? lastVisitUrl
                : window.location.href;

        try {
            const guardKey = `inertia_invalid_guard:${targetUrl}`;
            const lastAttempt = Number(sessionStorage.getItem(guardKey) || 0);
            const now = Date.now();

            if (now - lastAttempt < 5000) {
                toast.error(
                    status === 419
                        ? 'Sesi berakhir. Silakan muat ulang halaman.'
                        : 'Koneksi terganggu. Silakan coba lagi.'
                );
                return;
            }

            sessionStorage.setItem(guardKey, String(now));
        } catch {
            // Ignore sessionStorage restrictions in private browsing
        }

        window.location.assign(targetUrl);
    });
}

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.tsx`,
            import.meta.glob('./Pages/**/*.tsx'),
        ),
    setup({ el, App, props }) {
        const root = createRoot(el);

        root.render(<App {...props} />);
    },
    progress: {
        color: '#ED7218',
        showSpinner: false,
    },
});
