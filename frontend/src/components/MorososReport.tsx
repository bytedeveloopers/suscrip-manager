import { useEffect, useState } from "react";
import { MorososFilters, MorososResponse, reportsService } from "../services/reportsApi";

interface MorososFiltersForm {
  min_dias_atraso: string;
  max_dias_atraso: string;
  app_id: string;
  solo_activos: boolean;
}

export default function MorososReport() {
  const [filters, setFilters] = useState<MorososFiltersForm>({
    min_dias_atraso: "1",
    max_dias_atraso: "",
    app_id: "",
    solo_activos: true,
  });

  const [reportData, setReportData] = useState<MorososResponse | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    loadReport();
  }, []);

  const loadReport = async () => {
    try {
      setLoading(true);
      setError(null);

      const reportFilters: MorososFilters = {
        min_dias_atraso: filters.min_dias_atraso ? parseInt(filters.min_dias_atraso) : undefined,
        max_dias_atraso: filters.max_dias_atraso ? parseInt(filters.max_dias_atraso) : undefined,
        app_id: filters.app_id ? parseInt(filters.app_id) : undefined,
        solo_activos: filters.solo_activos,
      };

      const data = await reportsService.getMorosos(reportFilters);
      setReportData(data);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Error al cargar reporte");
    } finally {
      setLoading(false);
    }
  };

  const handleFilterChange = (field: keyof MorososFiltersForm, value: string | boolean) => {
    setFilters((prev) => ({ ...prev, [field]: value }));
  };

  const handleSearch = () => {
    loadReport();
  };

  if (loading) {
    return (
      <div className="flex items-center justify-center h-64">
        <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500"></div>
      </div>
    );
  }

  return (
    <div className="space-y-6">
      {/* Filtros */}
      <div className="bg-slate-900 p-6 rounded-lg border border-slate-800">
        <h3 className="text-lg font-semibold text-slate-50 mb-4">Filtros</h3>

        <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div>
            <label className="block text-sm font-medium text-slate-400 mb-1">
              Días atraso mínimo
            </label>
            <input
              type="number"
              min="1"
              value={filters.min_dias_atraso}
              onChange={(e) => handleFilterChange("min_dias_atraso", e.target.value)}
              className="w-full px-3 py-2 bg-slate-800 border border-slate-600 rounded-md text-slate-50 focus:outline-none focus:border-blue-500"
            />
          </div>

          <div>
            <label className="block text-sm font-medium text-slate-400 mb-1">
              Días atraso máximo
            </label>
            <input
              type="number"
              value={filters.max_dias_atraso}
              onChange={(e) => handleFilterChange("max_dias_atraso", e.target.value)}
              className="w-full px-3 py-2 bg-slate-800 border border-slate-600 rounded-md text-slate-50 focus:outline-none focus:border-blue-500"
              placeholder="Sin límite"
            />
          </div>

          <div>
            <label className="block text-sm font-medium text-slate-400 mb-1">App específica</label>
            <select
              value={filters.app_id}
              onChange={(e) => handleFilterChange("app_id", e.target.value)}
              className="w-full px-3 py-2 bg-slate-800 border border-slate-600 rounded-md text-slate-50 focus:outline-none focus:border-blue-500"
            >
              <option value="">Todas las apps</option>
              <option value="1">Netflix</option>
              <option value="2">Spotify</option>
              <option value="3">Disney+</option>
              <option value="4">YouTube Premium</option>
              <option value="5">Amazon Prime</option>
            </select>
          </div>

          <div className="flex flex-col">
            <label className="block text-sm font-medium text-slate-400 mb-1">Solo activos</label>
            <div className="flex items-center h-10">
              <input
                type="checkbox"
                checked={filters.solo_activos}
                onChange={(e) => handleFilterChange("solo_activos", e.target.checked)}
                className="h-4 w-4 text-blue-600 bg-slate-800 border-slate-600 rounded focus:ring-blue-500 focus:ring-2"
              />
              <label className="ml-2 text-sm text-slate-300">Solo clientes activos</label>
            </div>
          </div>
        </div>

        <div className="mt-4">
          <button
            onClick={handleSearch}
            className="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
          >
            Aplicar Filtros
          </button>
        </div>
      </div>

      {/* Error */}
      {error && (
        <div className="bg-red-900/20 border border-red-800 rounded-md p-4">
          <div className="text-red-400">{error}</div>
        </div>
      )}

      {/* Resultados */}
      {reportData && (
        <div className="space-y-6">
          {/* Totales */}
          <div className="bg-slate-900 p-6 rounded-lg border border-slate-800">
            <h3 className="text-lg font-semibold text-slate-50 mb-4">📊 Resumen General</h3>

            <div className="grid grid-cols-2 md:grid-cols-5 gap-4">
              <div className="text-center">
                <div className="text-2xl font-bold text-red-400">
                  {reportData.totales.total_clientes_morosos}
                </div>
                <div className="text-sm text-slate-400">Clientes Morosos</div>
              </div>

              <div className="text-center">
                <div className="text-2xl font-bold text-orange-400">
                  {reportData.totales.total_suscripciones_vencidas}
                </div>
                <div className="text-sm text-slate-400">Suscripciones Vencidas</div>
              </div>

              <div className="text-center">
                <div className="text-2xl font-bold text-yellow-400">
                  {reportData.totales.promedio_dias_atraso}
                </div>
                <div className="text-sm text-slate-400">Promedio Días Atraso</div>
              </div>

              <div className="text-center">
                <div className="text-2xl font-bold text-blue-400">
                  ${reportData.totales.monto_mensual_afectado.toFixed(2)}
                </div>
                <div className="text-sm text-slate-400">Monto Mensual Afectado</div>
              </div>

              <div className="text-center">
                <div className="text-2xl font-bold text-red-500">
                  ${reportData.totales.deuda_total_estimada.toFixed(2)}
                </div>
                <div className="text-sm text-slate-400">Deuda Total Estimada</div>
              </div>
            </div>
          </div>

          {/* Lista de Clientes Morosos */}
          <div className="bg-slate-900 rounded-lg border border-slate-800">
            <div className="p-6 border-b border-slate-800">
              <h3 className="text-lg font-semibold text-slate-50">👥 Clientes Morosos</h3>
            </div>

            <div className="overflow-x-auto">
              <table className="min-w-full">
                <thead className="bg-slate-800">
                  <tr>
                    <th className="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">
                      Cliente
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">
                      Teléfono
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">
                      Días Atraso
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">
                      Monto Mensual
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">
                      Deuda Estimada
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase tracking-wider">
                      Apps Morosas
                    </th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-800">
                  {reportData.clientes_morosos.map((cliente, index) => (
                    <tr
                      key={cliente.cliente_id}
                      className={index % 2 === 0 ? "bg-slate-900" : "bg-slate-850"}
                    >
                      <td className="px-6 py-4 whitespace-nowrap">
                        <div className="text-sm font-medium text-slate-50">
                          {cliente.cliente_nombre}
                        </div>
                        <div className="text-xs text-slate-400">ID: {cliente.cliente_id}</div>
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-slate-300">
                        {cliente.telefono || "N/A"}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap">
                        <span
                          className={`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                            cliente.dias_atraso_maximo <= 7
                              ? "bg-yellow-900/20 text-yellow-400"
                              : cliente.dias_atraso_maximo <= 30
                              ? "bg-orange-900/20 text-orange-400"
                              : "bg-red-900/20 text-red-400"
                          }`}
                        >
                          {cliente.dias_atraso_maximo} días
                        </span>
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-slate-300">
                        ${cliente.monto_mensual_total.toFixed(2)}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap">
                        <span className="text-sm font-semibold text-red-400">
                          ${cliente.deuda_estimada.toFixed(2)}
                        </span>
                      </td>
                      <td className="px-6 py-4">
                        <div className="text-sm text-slate-300 max-w-xs">
                          {cliente.apps_morosas}
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>

          {/* Estadísticas por App */}
          {reportData.estadisticas_por_app.length > 0 && (
            <div className="bg-slate-900 rounded-lg border border-slate-800">
              <div className="p-6 border-b border-slate-800">
                <h3 className="text-lg font-semibold text-slate-50">📱 Estadísticas por App</h3>
              </div>

              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 p-6">
                {reportData.estadisticas_por_app.map((app) => (
                  <div
                    key={app.app_nombre}
                    className="bg-slate-800 p-4 rounded-lg border border-slate-700"
                  >
                    <h4 className="text-lg font-semibold text-slate-50 mb-3">{app.app_nombre}</h4>

                    <div className="space-y-2">
                      <div className="flex justify-between">
                        <span className="text-slate-400">Clientes morosos:</span>
                        <span className="text-slate-50 font-medium">{app.clientes_morosos}</span>
                      </div>

                      <div className="flex justify-between">
                        <span className="text-slate-400">Promedio atraso:</span>
                        <span className="text-yellow-400 font-medium">
                          {app.promedio_dias_atraso} días
                        </span>
                      </div>

                      <div className="flex justify-between">
                        <span className="text-slate-400">Deuda estimada:</span>
                        <span className="text-red-400 font-semibold">
                          ${app.deuda_estimada_por_app.toFixed(2)}
                        </span>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          )}

          {/* Distribución por Rangos */}
          {reportData.distribucion_rangos.length > 0 && (
            <div className="bg-slate-900 rounded-lg border border-slate-800">
              <div className="p-6 border-b border-slate-800">
                <h3 className="text-lg font-semibold text-slate-50">
                  📈 Distribución por Rangos de Días
                </h3>
              </div>

              <div className="p-6">
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                  {reportData.distribucion_rangos.map((rango) => (
                    <div
                      key={rango.rango_dias}
                      className="bg-slate-800 p-4 rounded-lg border border-slate-700"
                    >
                      <h4 className="text-lg font-semibold text-slate-50 mb-2">
                        {rango.rango_dias}
                      </h4>

                      <div className="space-y-1">
                        <div className="flex justify-between">
                          <span className="text-slate-400">Clientes:</span>
                          <span className="text-slate-50 font-medium">{rango.clientes}</span>
                        </div>

                        <div className="flex justify-between">
                          <span className="text-slate-400">Deuda:</span>
                          <span className="text-red-400 font-semibold">
                            ${rango.deuda_estimada.toFixed(2)}
                          </span>
                        </div>
                      </div>
                    </div>
                  ))}
                </div>
              </div>
            </div>
          )}
        </div>
      )}
    </div>
  );
}
