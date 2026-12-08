import path from 'node:path';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    resolve: {
        alias: [
            {
                find: /^three$/,
                replacement: path.resolve(import.meta.dirname, 'node_modules/three/src/Three.js'),
            },
        ],
    },
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/cat-mascot-3d.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    build: {
        rolldownOptions: {
            output: {
                codeSplitting: {
                    groups: [
                        {
                            name: 'three-shaders',
                            test: /node_modules[\\/]three[\\/]src[\\/]renderers[\\/]shaders/,
                        },
                        {
                            name: 'three-renderer',
                            test: /node_modules[\\/]three[\\/]src[\\/](renderers[\\/](?!shaders)|lights|materials|textures|scenes|cameras)/,
                        },
                        {
                            name: 'three-core',
                            test: /node_modules[\\/]three[\\/](src[\\/](core|math|geometries|extras|objects|constants)|examples)/,
                        },
                    ],
                },
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
