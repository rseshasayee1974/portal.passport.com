import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import axios from 'axios';
import PrimeVue from 'primevue/config';
import Aura from '@primevue/themes/aura';
import 'primeicons/primeicons.css';

// Configure Axios global interceptor to automatically prefix subdirectory URLs
axios.interceptors.request.use(config => {
    if (config.url && config.url.startsWith('/api/')) {
        let base = window.laravelAppUrl || window.location.origin;
        if (!base.endsWith('/')) {
            base += '/';
        }
        config.url = base + config.url.substring(1);
    }
    return config;
});

createInertiaApp({
    resolve: name => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(PrimeVue, {
                theme: {
                    preset: Aura,
                    options: {
                        darkModeSelector: '.p-dark'
                    }
                }
            })
            .mount(el);
    },
});
