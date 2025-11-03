// Tipos para gestión de cuentas

export interface AppAccount {
  id: number;
  owner_id: number;
  app_id: string; // 'netflix', 'spotify', 'disney', etc.
  correo: string;
  password_correo?: string; // Contraseña del correo electrónico
  password_cuenta: string;
  terminacion_tarjeta?: string; // Últimos 4 dígitos de la tarjeta
  apodo_tarjeta?: string; // Nombre descriptivo para la tarjeta
  capacidad_usuarios: number;
  costo_mensual: number;
  precio_venta?: number; // Precio al que se vende la cuenta
  ciclo_pago: "mensual" | "anual";
  fecha_proximo_pago: string; // ISO date string
  activa: boolean;
  fecha_creacion: string; // ISO date string
  fecha_actualizacion: string; // ISO date string
}

export interface CreateAccountRequest {
  app_id: string;
  correo: string;
  password_correo?: string;
  password_cuenta: string;
  terminacion_tarjeta?: string;
  apodo_tarjeta?: string;
  capacidad_usuarios: number;
  costo_mensual: number;
  precio_venta?: number;
  ciclo_pago: "mensual" | "anual";
  fecha_proximo_pago: string;
}

export interface UpdateAccountRequest {
  correo?: string;
  password_correo?: string;
  password_cuenta?: string;
  terminacion_tarjeta?: string;
  apodo_tarjeta?: string;
  capacidad_usuarios?: number;
  costo_mensual?: number;
  precio_venta?: number;
  ciclo_pago?: "mensual" | "anual";
  fecha_proximo_pago?: string;
  activa?: boolean;
}

export interface AccountsResponse {
  accounts: AppAccount[];
  total: number;
  page: number;
  limit: number;
}

export interface AccountResponse {
  account: AppAccount;
  message?: string;
}

// Opciones de apps disponibles
export interface AppOption {
  id: string;
  name: string;
  color: string;
  icon: string;
}

export const AVAILABLE_APPS: AppOption[] = [
  { id: "netflix", name: "Netflix", color: "bg-red-600", icon: "🎬" },
  { id: "spotify", name: "Spotify", color: "bg-green-600", icon: "🎵" },
  { id: "disney", name: "Disney+", color: "bg-blue-600", icon: "🏰" },
  { id: "amazon-prime", name: "Amazon Prime", color: "bg-blue-800", icon: "📦" },
  { id: "hbo-max", name: "HBO Max", color: "bg-purple-600", icon: "🎭" },
  { id: "youtube-premium", name: "YouTube Premium", color: "bg-red-500", icon: "📺" },
  { id: "apple-music", name: "Apple Music", color: "bg-gray-800", icon: "🍎" },
  { id: "crunchyroll", name: "Crunchyroll", color: "bg-orange-600", icon: "🍜" },
  { id: "paramount", name: "Paramount+", color: "bg-blue-700", icon: "⭐" },
  { id: "otro", name: "Otro", color: "bg-gray-500", icon: "📱" },
];

export function getAppInfo(appId: string): AppOption {
  return (
    AVAILABLE_APPS.find((app) => app.id === appId) || AVAILABLE_APPS[AVAILABLE_APPS.length - 1]
  );
}
