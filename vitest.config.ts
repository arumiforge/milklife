import react from '@vitejs/plugin-react';
import { defineConfig } from 'vitest/config';

// Separate from vite.config.ts: laravel-vite-plugin refuses to start in CI.
export default defineConfig({
    plugins: [react()],
    resolve: {
        alias: {
            '@': '/resources/js',
        },
    },
    test: {
        include: ['resources/js/**/*.test.{ts,tsx}', 'Modules/*/resources/js/**/*.test.{ts,tsx}'],
        environment: 'node',
    },
});
