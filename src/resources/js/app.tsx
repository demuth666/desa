import '@fontsource-variable/fraunces';
import '@fontsource-variable/public-sans';
import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { route as routeFn } from 'ziggy-js';

declare global {
    const route: typeof routeFn;
}

// Ngrok gratis menampilkan halaman peringatan untuk permintaan HTML,
// termasuk navigasi Inertia. Header ini melewati halaman peringatan itu.
if (typeof window !== 'undefined' && /(^|\.)ngrok(-free)?\.(app|dev|io)$/.test(window.location.hostname)) {
    router.on('before', (event) => {
        event.detail.visit.headers = {
            ...event.detail.visit.headers,
            'ngrok-skip-browser-warning': 'true',
        };
    });
}

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./pages/${name}.tsx`, import.meta.glob('./pages/**/*.tsx')),
    setup({ el, App, props }) {
        const root = createRoot(el);

        root.render(<App {...props} />);
    },
    progress: {
        color: 'var(--primary)',
    },
});
