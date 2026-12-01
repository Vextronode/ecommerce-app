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
    const inFlightMutations = new Set<string>();

    const getMutationKey = (visit: any): string | null => {
        const method = String(visit?.method || 'get').toLowerCase();
        if (!['post', 'put', 'patch', 'delete'].includes(method)) {
            return null;
        }
        const rawUrl = visit?.url;
        try {
            const parsed =
                typeof rawUrl === 'string'
                    ? new URL(rawUrl, window.location.origin)
                    : rawUrl instanceof URL
                      ? rawUrl
                      : rawUrl?.href
                        ? new URL(rawUrl.href, window.location.origin)
                        : null;
            return parsed ? `${method}:${parsed.pathname}` : `${method}:unknown`;
        } catch {
            return `${method}:unknown`;
        }
    };

    const releaseMutationLock = (visit: any) => {
        const key = getMutationKey(visit);
        if (key) {
            inFlightMutations.delete(key);
        }
    };

    router.on('before', (event: any) => {
        const key = getMutationKey(event?.detail?.visit);
        if (key && inFlightMutations.has(key)) {
            event.preventDefault();
            return false;
        }
        return true;
    });

    router.on('start', (event: any) => {
        const visit = event?.detail?.visit;
        const key = getMutationKey(visit);
        if (key) {
            inFlightMutations.add(key);
        }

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

    router.on('finish', (event: any) => {
        releaseMutationLock(event?.detail?.visit);
    });

    router.on('cancel', (event: any) => {
        releaseMutationLock(event?.detail?.visit);
    });

    router.on('exception', (event: any) => {
        releaseMutationLock(event?.detail?.visit);
    });

    // Prevent Inertia's blank iframe modal on non-Inertia HTML/JSON responses
    router.on('invalid', (event: any) => {
        event.preventDefault();
        releaseMutationLock(event?.detail?.visit);

        const response = event?.detail?.response;
        const status = response?.status;

        if (status === 429) {
            const msg =
                response?.data?.message ||
                'Terlalu banyak permintaan dalam waktu singkat. Mohon tunggu beberapa detik.';
            toast.error(msg, { id: 'rate-limit-toast' });
            return;
        }

        const targetUrl =
            lastVisitMethod === 'get' && lastVisitUrl
                ? lastVisitUrl
                : window.location.href;

        try {
            const guardKey = `inertia_invalid_guard:${targetUrl}`;
            const lastAttempt = Number(sessionStorage.getItem(guardKey) || 0);
            const now = Date.now();

            if (now - lastAttempt < 5000) {
                toast.error('Koneksi terganggu. Silakan coba lagi.');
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
