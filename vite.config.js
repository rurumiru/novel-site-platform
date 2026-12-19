import tailwindcss from '@tailwindcss/vite';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        tailwindcss(),
        laravel({
            input: ['resources/css/fonts.css', 'resources/css/app.css', 'resources/js/app.js', 'resources/js/quill-chapter.js'],
            refresh: true,
        }),
    ],
});
