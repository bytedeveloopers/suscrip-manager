/// <reference types="vite/client" />

interface ImportMetaEnv {
  readonly VITE_API_BASE_URL: string;
  readonly VITE_APP_NAME: string;
  // agregar más variables de entorno aquí
}

interface ImportMeta {
  readonly env: ImportMetaEnv;
}
