import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/iso/main.js',
                'resources/js/network-editor/main.js', // editor 2D modular (Fase 0)
            ],
            refresh: true,
        }),
    ],
});
