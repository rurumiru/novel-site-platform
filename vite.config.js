import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    server: {
        watch: { ignored: ['**/.local/**', '**/storage/logs/**', '**/storage/framework/**'] },
    },
    plugins: [
        vue(),
        tailwindcss(),
        laravel({
            input: ['resources/css/fonts.css', 'resources/css/app.css', 'resources/js/app.js', 'resources/js/quill-chapter.js'],
            refresh: true,
        }),
    ],
});
