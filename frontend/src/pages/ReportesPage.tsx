import { useEffect, useState } from "react";
import MorososReport from "../components/MorososReport";
import { ReportData, ReportFilters, ReportResponse, reportsService } from "../services/reportsApi";

interface FilterFormData {
  desde: string;
  hasta: string;
  app_id: string;
  cliente_id: string;
  group_by: "none" | "day" | "app" | "cliente";
}

type ReportTab = "ingresos" | "morosos";

export default function ReportesPage() {
  const [activeTab, setActiveTab] = useState<ReportTab>("ingresos");
  const [filters, setFilters] = useState<FilterFormData>({
    desde: new Date(Date.now() - 30 * 24 * 60 * 60 * 1000).toISOString().split("T")[0], // 30 días atrás
    hasta: new Date().toISOString().split("T")[0], // Hoy
    app_id: "",
    cliente_id: "",
    group_by: "none",
  });

  const [reportData, setReportData] = useState<ReportResponse | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [exporting, setExporting] = useState(false);
  const [currentPage, setCurrentPage] = useState(1);

  // Cargar reporte inicial
  useEffect(() => {
    loadReport();
  }, []);

  const loadReport = async (page: number = 1) => {
    try {
      setLoading(true);
      setError(null);

      const reportFilters: ReportFilters = {
        desde: filters.desde,
        hasta: filters.hasta,
        ...(filters.app_id && { app_id: parseInt(filters.app_id) }),
        ...(filters.cliente_id && { cliente_id: parseInt(filters.cliente_id) }),
        group_by: filters.group_by,
      };

      const pagination = filters.group_by === "none" ? { page, limit: 20 } : undefined;
      const data = await reportsService.getIngresos(reportFilters, pagination);

      setReportData(data);
      setCurrentPage(page);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Error al cargar reporte");
    } finally {
      setLoading(false);
    }
  };

  const handleFilterChange = (field: keyof FilterFormData, value: string) => {
    setFilters((prev) => ({ ...prev, [field]: value }));
  };

  const handleSearch = () => {
    setCurrentPage(1);
    loadReport(1);
  };

  const handleExport = async () => {
    try {
      setExporting(true);

      const reportFilters: ReportFilters = {
        desde: filters.desde,
        hasta: filters.hasta,
        ...(filters.app_id && { app_id: parseInt(filters.app_id) }),
        ...(filters.cliente_id && { cliente_id: parseInt(filters.cliente_id) }),
        group_by: filters.group_by,
      };

      const blob = await reportsService.exportToCsv(reportFilters);
      const filename = reportsService.generateFilename(reportFilters);

      reportsService.downloadCsv(blob, filename);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Error al exportar CSV");
    } finally {
      setExporting(false);
    }
  };

  const handlePageChange = (page: number) => {
    loadReport(page);
  };

  const renderDetailTable = (data: ReportData[]) => (
    <div className="overflow-x-auto">
      <table className="min-w-full bg-slate-900 border border-slate-800">
        <thead className="bg-slate-800">
          <tr>
            <th className="px-4 py-3 border-b border-slate-700 text-left text-sm font-medium text-slate-300">
              Fecha
            </th>
            <th className="px-4 py-3 border-b border-slate-700 text-left text-sm font-medium text-slate-300">
              Cliente
            </th>
            <th className="px-4 py-3 border-b border-slate-700 text-left text-sm font-medium text-slate-300">
              App
            </th>
            <th className="px-4 py-3 border-b border-slate-700 text-left text-sm font-medium text-slate-300">
              Correo
            </th>
            <th className="px-4 py-3 border-b border-slate-700 text-left text-sm font-medium text-slate-300">
              Meses
            </th>
            <th className="px-4 py-3 border-b border-slate-700 text-right text-sm font-medium text-slate-300">
              Monto
            </th>
            <th className="px-4 py-3 border-b border-slate-700 text-left text-sm font-medium text-slate-300">
              Boleta
            </th>
          </tr>
        </thead>
        <tbody>
          {data.map((row, index) => (
            <tr key={`${row.pago_id}-${index}`} className="hover:bg-slate-800 transition-colors">
              <td className="px-4 py-3 border-b border-slate-800 text-sm text-slate-50">
                {row.pagado_at ? reportsService.formatDate(row.pagado_at) : "-"}
              </td>
              <td className="px-4 py-3 border-b border-slate-800 text-sm text-slate-50">
                {row.cliente_nombre}
              </td>
              <td className="px-4 py-3 border-b border-slate-800 text-sm text-slate-50">
                {row.app}
              </td>
              <td className="px-4 py-3 border-b border-slate-800 text-sm text-slate-400">
                {row.correo}
              </td>
              <td className="px-4 py-3 border-b border-slate-800 text-sm text-slate-50">
                {row.meses}
              </td>
              <td className="px-4 py-3 border-b border-slate-800 text-sm text-right text-slate-50 font-semibold">
                {row.monto ? reportsService.formatCurrency(row.monto) : "-"}
              </td>
              <td className="px-4 py-3 border-b border-slate-800 text-sm text-slate-400 font-mono">
                {row.num_boleta || "-"}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );

  const renderGroupedTable = (data: ReportData[], groupBy: string) => {
    let headers: string[] = [];

    switch (groupBy) {
      case "day":
        headers = ["Fecha", "Registros", "Total"];
        break;
      case "app":
        headers = ["Aplicación", "Registros", "Total"];
        break;
      case "cliente":
        headers = ["Cliente", "Registros", "Total"];
        break;
    }

    return (
      <div className="overflow-x-auto">
        <table className="min-w-full bg-slate-900 border border-slate-800">
          <thead className="bg-slate-800">
            <tr>
              {headers.map((header, index) => (
                <th
                  key={header}
                  className={`px-4 py-3 border-b border-slate-700 text-sm font-medium text-slate-300 ${
                    index === headers.length - 1 ? "text-right" : "text-left"
                  }`}
                >
                  {header}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {data.map((row, index) => (
              <tr key={index} className="hover:bg-slate-800 transition-colors">
                <td className="px-4 py-3 border-b border-slate-800 text-sm text-slate-50">
                  {groupBy === "day" && row.fecha
                    ? reportsService.formatDate(row.fecha)
                    : groupBy === "app"
                    ? row.app
                    : groupBy === "cliente"
                    ? row.cliente_nombre
                    : "-"}
                </td>
                <td className="px-4 py-3 border-b border-slate-800 text-sm text-slate-50">
                  {row.registros}
                </td>
                <td className="px-4 py-3 border-b border-slate-800 text-sm text-right text-slate-50 font-semibold">
                  {row.monto_total ? reportsService.formatCurrency(row.monto_total) : "-"}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    );
  };

  const renderPagination = () => {
    if (!reportData || filters.group_by !== "none" || !reportData.total) return null;

    const totalPages = Math.ceil(reportData.total / (reportData.limit || 20));
    if (totalPages <= 1) return null;

    const startPage = Math.max(1, currentPage - 2);
    const endPage = Math.min(totalPages, startPage + 4);
    const pages = Array.from({ length: endPage - startPage + 1 }, (_, i) => startPage + i);

    return (
      <div className="flex justify-between items-center mt-4">
        <div className="text-sm text-slate-400">
          Mostrando {(currentPage - 1) * (reportData.limit || 20) + 1} a{" "}
          {Math.min(currentPage * (reportData.limit || 20), reportData.total)} de {reportData.total}{" "}
          registros
        </div>
        <div className="flex space-x-1">
          <button
            onClick={() => handlePageChange(currentPage - 1)}
            disabled={currentPage === 1}
            className="px-3 py-2 border border-slate-700 rounded-lg text-sm text-slate-300 bg-slate-800 disabled:opacity-50 disabled:cursor-not-allowed hover:bg-slate-700 transition-colors"
          >
            Anterior
          </button>
          {pages.map((page) => (
            <button
              key={page}
              onClick={() => handlePageChange(page)}
              className={`px-3 py-2 border border-slate-700 rounded-lg text-sm transition-colors ${
                page === currentPage
                  ? "bg-blue-600 text-white border-blue-600"
                  : "text-slate-300 bg-slate-800 hover:bg-slate-700"
              }`}
            >
              {page}
            </button>
          ))}
          <button
            onClick={() => handlePageChange(currentPage + 1)}
            disabled={currentPage === totalPages}
            className="px-3 py-2 border border-slate-700 rounded-lg text-sm text-slate-300 bg-slate-800 disabled:opacity-50 disabled:cursor-not-allowed hover:bg-slate-700 transition-colors"
          >
            Siguiente
          </button>
        </div>
      </div>
    );
  };

  return (
    <div className="space-y-6">
      <div className="flex justify-between items-center">
        <h1 className="text-2xl font-bold text-slate-50">Reportes</h1>
        {activeTab === "ingresos" && (
          <button
            onClick={handleExport}
            disabled={exporting || !reportData}
            className="px-4 py-2 bg-green-600 text-white rounded-xl hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
          >
            {exporting ? "Exportando..." : "Exportar CSV"}
          </button>
        )}
      </div>

      {/* Pestañas */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl overflow-hidden">
        <div className="flex border-b border-slate-800">
          <button
            onClick={() => setActiveTab("ingresos")}
            className={`px-6 py-4 text-sm font-medium transition-colors ${
              activeTab === "ingresos"
                ? "bg-blue-600 text-white border-b-2 border-blue-400"
                : "text-slate-400 hover:text-slate-200 hover:bg-slate-800"
            }`}
          >
            💰 Reporte de Ingresos
          </button>
          <button
            onClick={() => setActiveTab("morosos")}
            className={`px-6 py-4 text-sm font-medium transition-colors ${
              activeTab === "morosos"
                ? "bg-red-600 text-white border-b-2 border-red-400"
                : "text-slate-400 hover:text-slate-200 hover:bg-slate-800"
            }`}
          >
            🚨 Clientes Morosos
          </button>
        </div>

        <div className="p-6">
          {activeTab === "ingresos" && (
            <div className="space-y-6">
              <IngresoReport />
            </div>
          )}

          {activeTab === "morosos" && <MorososReport />}
        </div>
      </div>
    </div>
  );

  // Componente del reporte de ingresos (código actual)
  function IngresoReport() {
    return (
      <div className="space-y-6">
        {/* Filtros */}
        <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-lg shadow-black/10">
          <h2 className="text-lg font-bold text-slate-50 mb-4">Filtros</h2>
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
            <div>
              <label className="block text-sm font-medium text-slate-300 mb-1">Desde</label>
              <input
                type="date"
                value={filters.desde}
                onChange={(e) => handleFilterChange("desde", e.target.value)}
                className="w-full px-3 py-2 bg-slate-800 border border-slate-700 rounded-xl text-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-slate-300 mb-1">Hasta</label>
              <input
                type="date"
                value={filters.hasta}
                onChange={(e) => handleFilterChange("hasta", e.target.value)}
                className="w-full px-3 py-2 bg-slate-800 border border-slate-700 rounded-xl text-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-slate-300 mb-1">ID App</label>
              <input
                type="number"
                value={filters.app_id}
                onChange={(e) => handleFilterChange("app_id", e.target.value)}
                placeholder="Opcional"
                className="w-full px-3 py-2 bg-slate-800 border border-slate-700 rounded-xl text-slate-50 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-slate-300 mb-1">ID Cliente</label>
              <input
                type="number"
                value={filters.cliente_id}
                onChange={(e) => handleFilterChange("cliente_id", e.target.value)}
                placeholder="Opcional"
                className="w-full px-3 py-2 bg-slate-800 border border-slate-700 rounded-xl text-slate-50 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-slate-300 mb-1">Agrupar por</label>
              <select
                value={filters.group_by}
                onChange={(e) => handleFilterChange("group_by", e.target.value)}
                className="w-full px-3 py-2 bg-slate-800 border border-slate-700 rounded-xl text-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
              >
                <option value="none">Sin agrupar</option>
                <option value="day">Por día</option>
                <option value="app">Por aplicación</option>
                <option value="cliente">Por cliente</option>
              </select>
            </div>

            <div className="flex items-end">
              <button
                onClick={handleSearch}
                disabled={loading}
                className="w-full px-4 py-2 bg-blue-600 text-white rounded-xl hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
              >
                {loading ? "Buscando..." : "Buscar"}
              </button>
            </div>
          </div>
        </div>

        {/* Error */}
        {error && (
          <div className="bg-red-900/20 border border-red-800 text-red-400 px-4 py-3 rounded-xl">
            {error}
          </div>
        )}

        {/* Resultados */}
        {reportData && (
          <div className="bg-slate-900 border border-slate-800 rounded-xl shadow-lg shadow-black/10">
            {/* Totales */}
            <div className="p-6 border-b border-slate-800 bg-slate-800/50">
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div className="text-center">
                  <div className="text-3xl font-bold text-blue-400">
                    {reportData.totales.registros.toLocaleString()}
                  </div>
                  <div className="text-sm text-slate-400 mt-1">Total Registros</div>
                </div>
                <div className="text-center">
                  <div className="text-3xl font-bold text-green-400">
                    {reportsService.formatCurrency(reportData.totales.monto_total)}
                  </div>
                  <div className="text-sm text-slate-400 mt-1">Total Ingresos</div>
                </div>
              </div>
            </div>

            {/* Tabla */}
            <div className="p-6">
              {filters.group_by === "none"
                ? renderDetailTable(reportData.data)
                : renderGroupedTable(reportData.data, filters.group_by)}
              {renderPagination()}
            </div>
          </div>
        )}

        {/* Estado vacío */}
        {reportData && reportData.data.length === 0 && (
          <div className="bg-slate-900 border border-slate-800 rounded-xl p-8 text-center shadow-lg shadow-black/10">
            <p className="text-slate-400">No se encontraron registros con los filtros aplicados</p>
          </div>
        )}
      </div>
    );
  }
}
