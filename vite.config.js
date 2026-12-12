import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/ckeditor.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    // CKEditor (chỉ dùng trong admin) là 1 file lớn ~1.1 MB (gzip ~290 KB).
    build: {
        chunkSizeWarningLimit: 1500,
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
