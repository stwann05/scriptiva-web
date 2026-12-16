import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');

    // Isi VITE_DEV_HOST di .env dengan IP laptop (mis. 192.168.1.10) agar
    // website bisa dibuka dari HP/laptop lain di WiFi yang sama saat `composer run dev`.
    // Kosongkan untuk kembali ke mode localhost biasa.
    const lanHost = env.VITE_DEV_HOST;

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js'],
                refresh: true,
            }),
            tailwindcss(),
        ],
        server: lanHost
            ? {
                  host: '0.0.0.0',
                  port: 5173,
                  strictPort: true,
                  cors: true,
                  hmr: { host: lanHost },
              }
            : undefined,
    };
});