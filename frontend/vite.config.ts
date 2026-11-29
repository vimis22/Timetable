import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { fileURLToPath, URL } from 'node:url';

export default defineConfig({
  plugins: [react()],
  resolve: {
    alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) },
  },
  server: {
    port: 5173,
    // During development, API calls go to the Java backend (when mocks are off).
    proxy: { '/api': 'http://localhost:8080' },
  },
  build: {
    // The build is packaged by the Maven "web" module and served by the backend.
    outDir: '../web/src/main/resources/public',
    emptyOutDir: true,
  },
});
