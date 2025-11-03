import react from "@vitejs/plugin-react";
import path from "path";
import { defineConfig } from "vite";

// TODO: Configuración Vite para React SPA
// - Plugin React con Fast Refresh
// - Alias para imports limpios (@/components, @/utils)
// - Configuración para build optimizado
// - Proxy local hacia backend PHP (development)

export default defineConfig({
  plugins: [react()],
  resolve: {
    alias: {
      "@": path.resolve(__dirname, "./src"),
    },
  },
  server: {
    port: 3000,
    host: true,
    proxy: {
      // Proxy requests a /api hacia backend XAMPP (manteniendo /api en la ruta)
      "/api": {
        target: "http://localhost/suscrip-manager/backend/public",
        changeOrigin: true,
        // No reescribir la ruta, mantener /api
      },
    },
  },
  build: {
    outDir: "dist",
    sourcemap: false,
  },
});
