import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // Custom Files
                'resources/css/util.css',
                'resources/css/main.css',
                'resources/css/admin-dashboard.css',
                'resources/js/main.js',

                'resources/css/app.css',
                'resources/js/app.js'
            ],
            refresh: true,
        }),
    ],
    server: {
        host: '0.0.0.0',
        port: 5173,
        hmr: {
            host: 'mercadoprotest.bluemango.com.mx',
        },
    },
});
