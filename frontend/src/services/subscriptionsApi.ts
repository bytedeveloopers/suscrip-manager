import { ClienteSuscripcion, CrearSuscripcionData } from "../types/clientes";
import { apiDelete, apiGet, apiPatch, apiPost } from "./api";

// Re-exportar tipos para uso externo
export type { ClienteSuscripcion, CrearSuscripcionData };

class SubscriptionsApiService {
  // Crear nueva suscripción
  async crearSuscripcion(data: CrearSuscripcionData): Promise<ClienteSuscripcion> {
    return apiPost<ClienteSuscripcion>("/api/subscriptions", data);
  }

  // Actualizar suscripción existente
  async actualizarSuscripcion(
    id: number,
    data: Partial<CrearSuscripcionData>
  ): Promise<ClienteSuscripcion> {
    return apiPatch<ClienteSuscripcion>(`/api/subscriptions/${id}`, data);
  }

  // Eliminar suscripción
  async eliminarSuscripcion(id: number): Promise<{ message: string }> {
    return apiDelete<{ message: string }>(`/api/subscriptions/${id}`);
  }

  // Obtener suscripciones de un cliente específico
  async getSuscripcionesPorCliente(clienteId: number): Promise<ClienteSuscripcion[]> {
    return apiGet<ClienteSuscripcion[]>(`/api/clients/${clienteId}/subscriptions`);
  }
}

export const subscriptionsApi = new SubscriptionsApiService();
