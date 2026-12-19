import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { VitePWA } from 'vite-plugin-pwa';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        VitePWA({
            strategies: 'injectManifest',
            srcDir: 'resources/js',
            filename: 'sw.js',
            outDir: 'public',
            registerType: 'prompt',
            injectRegister: false,
            manifest: false,
            injectManifest: {
                globPatterns: ['build/**/*.{js,css,woff,woff2}', 'icons/**/*.png'],
            },
            devOptions: {
                enabled: false,
            },
        }),
    ],
});
