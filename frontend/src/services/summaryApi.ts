import { apiGet } from "./api";

export interface SummaryItem {
  cliente_id: number;
  cliente_nombre: string;
  app: string;
  correo: string;
  subscription_id: number;
  proximo_pago: string;
  precio_cliente: number;
  dias_atraso?: number;
}

export interface CuentaItem {
  account_id: number;
  app: string;
  correo: string;
  proximo_pago: string;
  costo_mensual: number;
  dias_atraso?: number;
}

export interface CuentasPorPagar {
  hoy: CuentaItem[];
  proximos_7_dias: CuentaItem[];
  atrasadas: CuentaItem[];
}

export interface KPIs {
  total_cobrar_hoy: number;
  total_prox_7: number;
  total_atrasados: number;
  cuentas_pagar_hoy: number;
  cuentas_pagar_prox_7: number;
  cuentas_pagar_atrasadas: number;
}

export interface SummaryData {
  tz: string;
  hoy: string;
  cobrar_hoy: SummaryItem[];
  proximos_7_dias: SummaryItem[];
  atrasados: SummaryItem[];
  cuentas_por_pagar: CuentasPorPagar;
  kpis: KPIs;
}

export interface SummaryParams {
  desde?: string;
  hasta?: string;
}

class SummaryApi {
  async getSummary(params?: SummaryParams): Promise<SummaryData> {
    const queryParams = new URLSearchParams();

    if (params?.desde) {
      queryParams.append("desde", params.desde);
    }

    if (params?.hasta) {
      queryParams.append("hasta", params.hasta);
    }

    const url = `/api/summary${queryParams.toString() ? `?${queryParams.toString()}` : ""}`;
    const response = await apiGet<SummaryData>(url);
    return response;
  }
}

export const summaryApi = new SummaryApi();
