import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            // Bir temanın dosyası yalnızca o tema kullanılırken yüklenir
            input: ['resources/css/app.css', 'resources/css/themes/stage.css', 'resources/css/themes/arena.css', 'resources/css/themes/showcase.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: { ignored: ['**/storage/framework/views/**'] },
    },
});
