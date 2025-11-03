// TODO: Configuración centralizada de variables de entorno
// - Leer variables VITE_* del .env
// - Validar variables requeridas
// - Exponer configuración tipada para uso en la app
// - Diferentes configuraciones para dev/prod

interface AppConfig {
  apiBaseUrl: string;
  appName: string;
  mode: "development" | "production";
}

// TODO: Leer de import.meta.env (variables VITE_*)
// src/config/env.ts
export const config = {
  apiBaseUrl: "", // 👈 Usar rutas relativas para aprovechar el proxy de Vite
};

// TODO: Validar configuración al iniciar la app
export const validateConfig = () => {
  if (!config.apiBaseUrl) {
    throw new Error("VITE_API_BASE_URL es requerido");
  }
};
