import { createInertiaApp } from '@inertiajs/svelte';
import { mount } from 'svelte';

createInertiaApp({
    title: (title) => (title ? `${title} · 1212 Vinyl Bar` : '1212 Vinyl Bar'),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.svelte', { eager: true });
        const page = pages[`./Pages/${name}.svelte`];
        if (!page) throw new Error(`Page not found: ${name}`);
        return page;
    },
    setup({ el, App, props }) {
        mount(App, { target: el, props });
    },
    progress: { color: '#e8893a' },
});
