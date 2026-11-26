import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            ssr: 'resources/js/ssr.jsx',
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    server: {
        // Browser harus mengakses dev server lewat localhost, bukan 0.0.0.0.
        // Tanpa ini, Laravel menulis public/hot berisi http://0.0.0.0:5173
        // dan browser memblokir seluruh aset JS/CSS sehingga halaman tampil putih.
        hmr: {
            host: 'localhost',
        },
    },
    esbuild: {
        jsx: 'automatic',
    },
});
