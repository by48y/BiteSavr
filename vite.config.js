import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

const input = [
    'resources/css/app.css',
    'resources/js/app.js',
    'resources/css/pages/admin-mitra.css',
    'resources/css/pages/admin-users.css',
    'resources/css/pages/errors.css',
    'resources/css/pages/home.css',
    'resources/css/pages/katalog.css',
    'resources/css/pages/login.css',
    'resources/css/pages/mitra-forms.css',
    'resources/css/pages/mitra-reports.css',
    'resources/css/pages/pembayaran.css',
    'resources/css/pages/pesanan.css',
    'resources/css/pages/struk.css',
    'resources/js/pages/admin-users.js',
    'resources/js/pages/home.js',
    'resources/js/pages/kasir.js',
    'resources/js/pages/katalog.js',
    'resources/js/pages/mitra-reports.js',
];

export default defineConfig({
    plugins: [
        laravel({
            input,
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
