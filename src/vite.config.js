import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { defineConfig, loadEnv } from 'vite';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');

    // Host tunnel Vite saat aplikasi dibuka lewat ngrok, contoh:
    // VITE_TUNNEL_HOST=abcd-1234.ngrok-free.app
    // Kosongkan untuk pengembangan lokal biasa.
    const tunnelHost = (env.VITE_TUNNEL_HOST ?? '')
        .trim()
        .replace(/^https?:\/\//, '')
        .replace(/\/+$/, '');
    const tunnelOrigin = tunnelHost ? `https://${tunnelHost}` : null;

    return {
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
            // Saat lewat ngrok, aset dan HMR memakai tunnel HTTPS Vite.
            hmr: tunnelHost ? { host: tunnelHost, protocol: 'wss', clientPort: 443 } : { host: 'localhost' },
            // origin membuat public/hot berisi URL tunnel, bukan localhost:5173.
            origin: tunnelOrigin ?? undefined,
            // Vite menolak Host header selain localhost/IP secara default.
            allowedHosts: tunnelHost ? [tunnelHost] : undefined,
            // Halaman Laravel di domain ngrok lain memuat aset dari tunnel ini.
            cors: tunnelHost ? true : undefined,
        },
        esbuild: {
            jsx: 'automatic',
        },
    };
});
