// TODO: Hook para datos de resumen del dashboard
// - Fetch datos de estadísticas principales
// - Estado de loading y error
// - Refresco automático de datos
// - Cache básico para evitar requests innecesarios

import { useCallback, useState } from "react";
import { fetchJson } from "../services/api";

interface SummaryData {
  cobrarHoy: number;
  proximos7dias: number;
  atrasados: number;
  cuentasPorPagar: number;
  alertas: any[];
}

export function useSummary() {
  const [summary, setSummary] = useState<SummaryData | null>(null);
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const fetchSummary = useCallback(async () => {
    try {
      setIsLoading(true);
      setError(null);
      // TODO: Llamar endpoint de resumen
      const data = await fetchJson<SummaryData>("/summary");
      setSummary(data);
    } catch (err) {
      setError("Error al cargar resumen");
    } finally {
      setIsLoading(false);
    }
  }, []);

  return {
    summary,
    isLoading,
    error,
    fetchSummary,
  };
}
