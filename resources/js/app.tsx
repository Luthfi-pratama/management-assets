import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

const appName = import.meta.env.VITE_APP_NAME || 'SIM-Aset RSUD';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => {
        const pages = import.meta.glob('./pages/**/*.tsx', { eager: true });
        const normalizedTarget = `./pages/${name.toLowerCase()}.tsx`;
        const matchedKey = Object.keys(pages).find(
            (key) => key.toLowerCase() === normalizedTarget,
        );

        if (matchedKey) {
            return pages[matchedKey];
        }

        throw new Error(
            `Page not found: ${name} (checked ${normalizedTarget})`,
        );
    },
    setup({ el, App, props }) {
        const root = createRoot(el);
        root.render(<App {...props} />);
    },
    progress: {
        color: '#FF5A1F',
    },
});
