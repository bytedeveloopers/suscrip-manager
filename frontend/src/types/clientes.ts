// Tipos para el módulo de clientes y suscripciones

export interface Cliente {
  id?: number;
  nombre: string;
  telefono?: string;
  pin?: string;
  fecha_pago?: string; // Fecha en que debe pagar
  estado: "activo" | "inactivo";
  created_at?: string;
  updated_at?: string;
  suscripciones_activas?: number;
  // Suscripciones del cliente
  suscripciones?: ClienteSuscripcion[];
}

export interface ClienteSuscripcion {
  id?: number;
  cliente_id?: number;
  app_cuenta_id: number;
  monthly_price: number;
  start_date: string;
  next_payment_date: string;
  is_active: boolean;
  created_at?: string;
  updated_at?: string;
  // Datos relacionados para mostrar en la UI
  cuenta_correo: string;
  app_nombre: string;
}

export interface CrearClienteData {
  nombre: string;
  telefono?: string;
  pin?: string;
  fecha_pago?: string;
  estado?: "activo" | "inactivo";
  suscripciones?: CrearSuscripcionData[];
}

export interface SuscripcionSeleccionada {
  app_id: string;
  app_cuenta_id: number;
  cuenta_correo: string;
}

export interface CrearSuscripcionData {
  cliente_id: number;
  app_cuenta_id: number;
  fecha_inicio: string;
  fecha_fin?: string;
  estado?: "activa" | "pausada" | "cancelada";
}

export interface ClientesPaginacion {
  clientes: Cliente[];
  total: number;
  pagina: number;
  por_pagina: number;
  total_paginas: number;
}
