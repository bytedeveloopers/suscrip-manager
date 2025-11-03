import { Cliente, ClientesPaginacion, CrearClienteData } from "../types/clientes";
import { apiDelete, apiGet, apiPatch, apiPost } from "./api";

// Re-exportar tipos para uso externo
export type { Cliente, ClientesPaginacion, CrearClienteData };

class ClientsApiService {
  // Listar clientes con paginación y búsqueda
  async getClientes(params?: {
    pagina?: number;
    por_pagina?: number;
    buscar?: string;
    estado?: "activo" | "inactivo";
    app?: string;
  }): Promise<ClientesPaginacion> {
    const searchParams = new URLSearchParams();

    if (params?.pagina) searchParams.append("pagina", params.pagina.toString());
    if (params?.por_pagina) searchParams.append("por_pagina", params.por_pagina.toString());
    if (params?.buscar) searchParams.append("buscar", params.buscar);
    if (params?.estado) searchParams.append("estado", params.estado);
    if (params?.app) searchParams.append("app", params.app);

    const queryString = searchParams.toString();
    const url = queryString ? `/api/clients?${queryString}` : "/api/clients";

    // Obtener respuesta del backend y mapear a la estructura esperada
    const response = await apiGet<{
      data: Cliente[];
      page: number;
      limit: number;
      total: number;
      pages: number;
    }>(url);

    return {
      clientes: response.data,
      total: response.total,
      pagina: response.page,
      por_pagina: response.limit,
      total_paginas: response.pages,
    };
  }

  // Obtener cliente por ID
  async getCliente(id: number): Promise<Cliente> {
    return apiGet<Cliente>(`/api/clients/${id}`);
  }

  // Crear nuevo cliente
  async crearCliente(data: CrearClienteData): Promise<Cliente> {
    return apiPost<Cliente>("/api/clients", data);
  }

  // Actualizar cliente existente
  async actualizarCliente(id: number, data: Partial<CrearClienteData>): Promise<Cliente> {
    return apiPatch<Cliente>(`/api/clients/${id}`, data);
  }

  // Eliminar cliente
  async eliminarCliente(id: number): Promise<{ message: string }> {
    return apiDelete<{ message: string }>(`/api/clients/${id}`);
  }

  // Obtener suscripciones de un cliente
  async getSuscripcionesCliente(clienteId: number): Promise<any[]> {
    return apiGet<any[]>(`/api/clients/${clienteId}/subscriptions`);
  }
}

export const clientsApi = new ClientsApiService();
