import { apiGet, apiPost } from "./api";

export interface PaymentItem {
  subscription_id: number;
  meses: number;
  monto: number;
}

export interface CreatePaymentData {
  cliente_id: number;
  items: PaymentItem[];
  num_boleta?: string;
  num_autorizacion?: string;
  nota?: string;
}

export interface PaymentDetail {
  subscription_id: number;
  app_nombre: string;
  meses: number;
  monto: number;
}

export interface Payment {
  id: number;
  cliente_id: number;
  cliente_nombre: string;
  monto_total: number;
  meses_pagados: number;
  num_boleta?: string;
  num_autorizacion?: string;
  nota?: string;
  pagado_at: string;
  detalle: PaymentDetail[];
}

// Estructura que viene del backend (para mapear)
interface BackendPayment {
  id: number;
  client_id: number;
  client_name: string;
  amount: number;
  status: string;
  payment_method: string;
  date: string;
  description: string;
}

// Estructura normalizada que siempre devolvemos al frontend
export interface PaymentsPaginacion {
  data: Payment[];
  page: number;
  limit: number;
  total: number;
  pages: number;
}

// Estructura que puede venir del backend (nueva)
interface BackendPaymentsResponse {
  payments: Payment[];
  pagination: {
    page: number;
    limit: number;
    total: number;
  };
}

// Estructura antigua del backend (mantenemos compatibilidad)
interface LegacyPaymentsResponse {
  data: Payment[];
  page: number;
  limit: number;
  total: number;
  pages: number;
}

export interface CreatedPayment {
  id: number;
  cliente_id: number;
  cliente_nombre: string;
  monto_total: number;
  meses_pagados: number;
  num_boleta?: string;
  num_autorizacion?: string;
  nota?: string;
  pagado_at: string;
  message: string;
}

class PaymentsApiService {
  // Mapear un pago del backend al formato frontend
  private mapBackendPaymentToFrontend(backendPayment: BackendPayment): Payment {
    return {
      id: backendPayment.id,
      cliente_id: backendPayment.client_id,
      cliente_nombre: backendPayment.client_name,
      monto_total: backendPayment.amount,
      meses_pagados: 1, // Default, el backend no devuelve este campo en el mock
      num_boleta: undefined, // El backend no devuelve este campo en el mock
      num_autorizacion: undefined, // El backend no devuelve este campo en el mock
      nota: backendPayment.description,
      pagado_at: backendPayment.date,
      detalle: [], // Default, el backend no devuelve este campo en el mock
    };
  }

  // Normalizar respuesta del backend a la estructura esperada por el frontend
  private normalizePaymentsResponse(data: any): PaymentsPaginacion {
    // Estructura nueva del backend: {payments: [...], pagination: {...}}
    if (data && data.payments && Array.isArray(data.payments) && data.pagination) {
      const backendPayments = data.payments as BackendPayment[];
      const mappedPayments = backendPayments.map((payment) =>
        this.mapBackendPaymentToFrontend(payment)
      );

      return {
        data: mappedPayments,
        page: data.pagination.page || 1,
        limit: data.pagination.limit || 10,
        total: data.pagination.total || 0,
        pages:
          data.pagination.pages ||
          Math.ceil((data.pagination.total || 0) / (data.pagination.limit || 10)),
      };
    }

    // Estructura antigua del frontend: {data: [...], page: ..., limit: ..., total: ..., pages: ...}
    if (data && data.data && Array.isArray(data.data)) {
      const legacy = data as LegacyPaymentsResponse;
      return {
        data: legacy.data,
        page: legacy.page || 1,
        limit: legacy.limit || 10,
        total: legacy.total || 0,
        pages: legacy.pages || Math.ceil((legacy.total || 0) / (legacy.limit || 10)),
      };
    }

    // Si no coincide con ninguna estructura conocida, devolver estructura por defecto
    console.warn("Unknown payments response structure, using default:", data);
    return {
      data: [],
      page: 1,
      limit: 10,
      total: 0,
      pages: 0,
    };
  }

  // Validar estructura de respuesta de creación de pago
  private validateCreatedPaymentResponse(data: any): data is CreatedPayment {
    return (
      data &&
      typeof data === "object" &&
      typeof data.id === "number" &&
      typeof data.cliente_id === "number" &&
      typeof data.cliente_nombre === "string" &&
      typeof data.monto_total === "number" &&
      typeof data.meses_pagados === "number" &&
      typeof data.pagado_at === "string" &&
      typeof data.message === "string" &&
      // Campos opcionales
      (data.num_boleta === undefined ||
        data.num_boleta === null ||
        typeof data.num_boleta === "string") &&
      (data.num_autorizacion === undefined ||
        data.num_autorizacion === null ||
        typeof data.num_autorizacion === "string") &&
      (data.nota === undefined || data.nota === null || typeof data.nota === "string")
    );
  }

  // Listar pagos con filtros
  async getPayments(params?: {
    cliente_id?: number;
    desde?: string;
    hasta?: string;
    page?: number;
    limit?: number;
  }): Promise<PaymentsPaginacion> {
    try {
      const searchParams = new URLSearchParams();

      if (params?.cliente_id) searchParams.append("cliente_id", params.cliente_id.toString());
      if (params?.desde) searchParams.append("desde", params.desde);
      if (params?.hasta) searchParams.append("hasta", params.hasta);
      if (params?.page) searchParams.append("page", params.page.toString());
      if (params?.limit) searchParams.append("limit", params.limit.toString());

      const queryString = searchParams.toString();
      const url = queryString ? `/api/payments?${queryString}` : "/api/payments";

      const rawResponse = await apiGet<any>(url);

      // Normalizar la respuesta del backend
      const normalizedResponse = this.normalizePaymentsResponse(rawResponse);

      return normalizedResponse;
    } catch (error) {
      console.error("Error fetching payments:", error);
      // Devolver estructura por defecto en caso de error
      return {
        data: [],
        page: 1,
        limit: 10,
        total: 0,
        pages: 0,
      };
    }
  }

  // Crear nuevo pago
  async createPayment(data: CreatePaymentData): Promise<CreatedPayment> {
    try {
      const response = await apiPost<CreatedPayment>("/api/payments", data);

      // Validar estructura de respuesta
      if (!this.validateCreatedPaymentResponse(response)) {
        console.error("Invalid created payment response structure:", response);
        throw new Error("La respuesta del servidor no tiene el formato esperado");
      }

      return response;
    } catch (error) {
      console.error("Error creating payment:", error);
      // Re-lanzar el error para que el componente pueda manejarlo
      throw error instanceof Error ? error : new Error("Error desconocido al crear el pago");
    }
  }
}

export const paymentsApi = new PaymentsApiService();
