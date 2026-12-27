import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.jsx'],
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    resolve: {
        alias: { '@': '/resources/js' },
    },
    server: {
        // Lets the Vite dev server run inside Docker and still be reached from the host browser.
        host: '0.0.0.0',
        port: 5173,
        origin: 'http://localhost:5173',
        hmr: { host: 'localhost' },
        watch: {
            ignored: ['**/storage/framework/views/**'],
            usePolling: !!process.env.VITE_POLLING,
        },
    },
    build: {
        chunkSizeWarningLimit: 900,
    },
});
