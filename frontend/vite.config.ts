import { defineConfig, loadEnv } from 'vite';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), 'VITE_');
    const target = env.VITE_API_PROXY_TARGET || 'http://localhost:8000';

    return {
        plugins: [react(), tailwindcss()],
        server: {
            port: 5173,
            proxy: {
                '/api': { target, changeOrigin: false },
                '/sanctum': { target, changeOrigin: false },
                '/up': { target, changeOrigin: false },
            },
        },
    };
});
