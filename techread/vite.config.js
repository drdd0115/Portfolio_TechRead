import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from "@tailwindcss/vite";
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            // 旧Livewire用app.jsを使わず、Reactのmain.tsxを唯一の画面エントリーポイントにする
            input: [
                'resources/css/app.css',
                'resources/js/react/main.tsx'
            ],
            refresh: true,
        }),
        tailwindcss(),
        react(),
    ],
    server: {
        cors: true,
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
