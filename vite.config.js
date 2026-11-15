import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            // hero-slider.js: slider de la portada (JavaScript propio, sin librerías)
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/hero-slider.js'],
            refresh: true,
        }),
    ],
});
