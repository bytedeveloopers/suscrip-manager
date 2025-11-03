import { config } from "../config/env";
import { fetchJson } from "./api";

export interface ReportFilters {
  desde: string;
  hasta: string;
  app_id?: number;
  cliente_id?: number;
  group_by?: "none" | "day" | "app" | "cliente";
}

export interface MorososFilters {
  min_dias_atraso?: number;
  max_dias_atraso?: number;
  app_id?: number;
  solo_activos?: boolean;
}

export interface PaginationParams {
  page?: number;
  limit?: number;
}

export interface ReportData {
  pago_id?: number;
  pagado_at?: string;
  cliente_id?: number;
  cliente_nombre?: string;
  app?: string;
  correo?: string;
  meses?: number;
  monto?: number;
  num_boleta?: string;
  num_autorizacion?: string;
  // Para agrupaciones
  fecha?: string;
  registros?: number;
  monto_total?: number;
}

export interface ReportTotals {
  registros: number;
  monto_total: number;
}

export interface ReportResponse {
  filtros: ReportFilters;
  data: ReportData[];
  totales: ReportTotals;
  // Solo para group_by=none
  page?: number;
  limit?: number;
  total?: number;
}

// Interfaces para reporte de morosos
export interface ClienteMoroso {
  cliente_id: number;
  cliente_nombre: string;
  telefono: string;
  suscripciones_vencidas: number;
  fecha_vencimiento_mas_antigua: string;
  dias_atraso_maximo: number;
  monto_mensual_total: number;
  deuda_estimada: number;
  apps_morosas: string;
}

export interface EstadisticaApp {
  app_nombre: string;
  clientes_morosos: number;
  suscripciones_vencidas: number;
  promedio_dias_atraso: number;
  monto_mensual_perdido: number;
  deuda_estimada_por_app: number;
}

export interface DistribucionRango {
  rango_dias: string;
  clientes: number;
  suscripciones: number;
  deuda_estimada: number;
}

export interface TotalesMorosos {
  total_clientes_morosos: number;
  total_suscripciones_vencidas: number;
  promedio_dias_atraso: number;
  monto_mensual_afectado: number;
  deuda_total_estimada: number;
}

export interface MorososResponse {
  filtros: {
    min_dias_atraso: number;
    max_dias_atraso: number | null;
    app_id: number | null;
    solo_activos: boolean;
    fecha_consulta: string;
  };
  clientes_morosos: ClienteMoroso[];
  totales: TotalesMorosos;
  estadisticas_por_app: EstadisticaApp[];
  distribucion_rangos: DistribucionRango[];
}

class ReportsService {
  /**
   * Obtener reporte de ingresos con filtros
   */
  async getIngresos(
    filters: ReportFilters,
    pagination?: PaginationParams
  ): Promise<ReportResponse> {
    const params = new URLSearchParams();

    // Parámetros requeridos
    params.append("desde", filters.desde);
    params.append("hasta", filters.hasta);

    // Parámetros opcionales de filtro
    if (filters.app_id) {
      params.append("app_id", filters.app_id.toString());
    }

    if (filters.cliente_id) {
      params.append("cliente_id", filters.cliente_id.toString());
    }

    if (filters.group_by) {
      params.append("group_by", filters.group_by);
    }

    // Parámetros de paginación (solo para group_by=none)
    if (pagination?.page) {
      params.append("page", pagination.page.toString());
    }

    if (pagination?.limit) {
      params.append("limit", pagination.limit.toString());
    }

    const response = await fetchJson<ReportResponse>(`/api/reports/ingresos?${params.toString()}`);
    return response;
  }

  /**
   * Exportar reporte a CSV
   */
  async exportToCsv(filters: ReportFilters): Promise<Blob> {
    const params = new URLSearchParams();

    // Parámetros requeridos
    params.append("desde", filters.desde);
    params.append("hasta", filters.hasta);

    // Parámetros opcionales
    if (filters.app_id) {
      params.append("app_id", filters.app_id.toString());
    }

    if (filters.cliente_id) {
      params.append("cliente_id", filters.cliente_id.toString());
    }

    if (filters.group_by) {
      params.append("group_by", filters.group_by);
    }

    const response = await fetch(
      `${config.apiBaseUrl}/api/reports/export.csv?${params.toString()}`,
      {
        method: "GET",
        credentials: "include",
      }
    );

    if (!response.ok) {
      throw new Error("Error al exportar CSV");
    }

    return response.blob();
  }

  /**
   * Descargar archivo CSV
   */
  downloadCsv(blob: Blob, filename: string): void {
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.style.display = "none";
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    window.URL.revokeObjectURL(url);
    document.body.removeChild(a);
  }

  /**
   * Generar nombre de archivo para CSV
   */
  generateFilename(filters: ReportFilters): string {
    const groupByName = {
      none: "detallado",
      day: "por_dia",
      app: "por_app",
      cliente: "por_cliente",
    };

    const groupBy = filters.group_by || "none";
    const desde = filters.desde.replace(/-/g, "");
    const hasta = filters.hasta.replace(/-/g, "");

    return `ingresos_${groupByName[groupBy]}_${desde}_${hasta}.csv`;
  }

  /**
   * Formatear moneda para mostrar
   */
  formatCurrency(amount: number): string {
    return new Intl.NumberFormat("es-GT", {
      style: "currency",
      currency: "GTQ",
    }).format(amount);
  }

  /**
   * Formatear fecha para mostrar
   */
  formatDate(dateString: string): string {
    return new Date(dateString).toLocaleDateString("es-GT");
  }

  /**
   * Obtener reporte de clientes morosos
   */
  async getMorosos(filters?: MorososFilters): Promise<MorososResponse> {
    const params = new URLSearchParams();

    // Parámetros opcionales
    if (filters?.min_dias_atraso !== undefined) {
      params.append("min_dias_atraso", filters.min_dias_atraso.toString());
    }

    if (filters?.max_dias_atraso !== undefined && filters.max_dias_atraso !== null) {
      params.append("max_dias_atraso", filters.max_dias_atraso.toString());
    }

    if (filters?.app_id) {
      params.append("app_id", filters.app_id.toString());
    }

    if (filters?.solo_activos !== undefined) {
      params.append("solo_activos", filters.solo_activos.toString());
    }

    const url = `/api/reports/morosos${params.toString() ? `?${params.toString()}` : ""}`;

    return await fetchJson<MorososResponse>(url, {
      method: "GET",
    });
  }
}

export const reportsService = new ReportsService();
