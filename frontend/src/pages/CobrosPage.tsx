import { CheckCircle, Clock, Filter, Plus, Receipt, Search } from "lucide-react";
import { useEffect, useState } from "react";
import PaymentModal from "../components/PaymentModal";
import { Cliente, clientsApi } from "../services/clientsApi";
import { Payment, paymentsApi } from "../services/paymentsApi";
import { ClienteSuscripcion } from "../services/subscriptionsApi";

function CobrosPage() {
  // Estados principales
  const [payments, setPayments] = useState<Payment[]>([]);
  const [clientes, setClientes] = useState<Cliente[]>([]);
  const [selectedClient, setSelectedClient] = useState<Cliente | null>(null);
  const [clientSubscriptions, setClientSubscriptions] = useState<ClienteSuscripcion[]>([]);

  // Estados de UI
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [searchTerm, setSearchTerm] = useState("");
  const [selectedClientId, setSelectedClientId] = useState<number | null>(null);
  const [showPaymentModal, setShowPaymentModal] = useState(false);

  // Estados de paginación
  const [currentPage, setCurrentPage] = useState(1);
  const [totalPages, setTotalPages] = useState(1);

  // Cargar clientes para el selector
  const loadClientes = async () => {
    try {
      const response = await clientsApi.getClientes({ estado: "activo" });
      setClientes(response.clientes);
    } catch (err) {
      console.error("Error loading clients:", err);
    }
  };

  // Cargar pagos con filtros
  const loadPayments = async () => {
    try {
      setLoading(true);
      setError(null);
      const response = await paymentsApi.getPayments({
        cliente_id: selectedClientId || undefined,
        page: currentPage,
        limit: 10,
      });
      setPayments(response.data);
      setTotalPages(response.pages);
    } catch (err) {
      setError("Error al cargar pagos");
      console.error(err);
    } finally {
      setLoading(false);
    }
  };

  // Las suscripciones ya vienen incluidas en el objeto cliente, no necesitamos cargarlas separadamente

  // Efectos
  useEffect(() => {
    loadClientes();
    loadPayments();
  }, []);

  useEffect(() => {
    loadPayments();
  }, [currentPage, selectedClientId]);

  // Handlers
  const handleClientSelect = async (cliente: Cliente) => {
    setSelectedClient(cliente);
    setSelectedClientId(cliente.id!);
    // Las suscripciones ya vienen incluidas en el objeto cliente
    setClientSubscriptions(cliente.suscripciones || []);
    setShowPaymentModal(true);
  };

  const handlePaymentSuccess = () => {
    setShowPaymentModal(false);
    loadPayments();
    // Recargar los clientes para obtener fechas actualizadas de suscripciones
    loadClientes();
  };

  const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat("es-GT", {
      style: "currency",
      currency: "GTQ",
    }).format(amount);
  };

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString("es-GT");
  };

  const getStatusIcon = (estado: string) => {
    switch (estado) {
      case "completado":
        return <CheckCircle className="w-4 h-4" />;
      case "pendiente":
        return <Clock className="w-4 h-4" />;
      default:
        return <Receipt className="w-4 h-4" />;
    }
  };

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-slate-50">Registro de Cobros</h1>
          <p className="text-sm text-slate-400 mt-1">
            Gestiona los pagos y comprobantes de tus clientes
          </p>
        </div>
      </div>

      {/* Selector de cliente para nuevo pago */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-lg shadow-black/10">
        <h3 className="text-lg font-bold text-slate-50 mb-4">Registrar Nuevo Pago</h3>
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {clientes.slice(0, 6).map((cliente) => (
            <div
              key={cliente.id}
              className="p-4 border border-slate-800 rounded-xl hover:border-blue-500 hover:bg-slate-800 cursor-pointer transition-all duration-200"
              onClick={() => handleClientSelect(cliente)}
            >
              <div className="flex items-center justify-between">
                <div>
                  <h4 className="font-medium text-slate-50">{cliente.nombre}</h4>
                  <p className="text-sm text-slate-400">{cliente.telefono || "Sin teléfono"}</p>
                  <p className="text-xs text-slate-500 mt-1">
                    {cliente.suscripciones_activas || 0} suscripción(es) activa(s)
                  </p>
                </div>
                <Plus className="w-5 h-5 text-slate-400" />
              </div>
            </div>
          ))}
        </div>
      </div>

      {/* Filtros para historial */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-lg shadow-black/10">
        <div className="flex flex-col sm:flex-row gap-4">
          <div className="flex-1">
            <div className="relative">
              <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-slate-400" />
              <input
                type="text"
                placeholder="Buscar en historial..."
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                className="w-full pl-10 px-4 py-3 bg-slate-800 border border-slate-700 rounded-xl text-slate-50 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
              />
            </div>
          </div>
          <div className="flex gap-2">
            <select
              value={selectedClientId || ""}
              onChange={(e) =>
                setSelectedClientId(e.target.value ? parseInt(e.target.value) : null)
              }
              className="px-4 py-3 bg-slate-800 border border-slate-700 rounded-xl text-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 min-w-0 sm:w-auto"
            >
              <option value="">Todos los clientes</option>
              {clientes.map((cliente) => (
                <option key={cliente.id} value={cliente.id}>
                  {cliente.nombre}
                </option>
              ))}
            </select>
            <button className="px-4 py-3 bg-slate-800 border border-slate-700 rounded-xl text-slate-300 hover:bg-slate-700 transition-colors">
              <Filter className="w-4 h-4" />
            </button>
          </div>
        </div>
      </div>

      {/* Mostrar errores */}
      {error && (
        <div className="bg-red-900/20 border border-red-800 text-red-400 px-4 py-3 rounded-xl">
          {error}
        </div>
      )}

      {/* Historial de pagos */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-lg shadow-black/10">
        <h2 className="text-lg font-bold text-slate-50 mb-4">Historial de Pagos</h2>

        {loading ? (
          <div className="flex justify-center py-8">
            <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500"></div>
          </div>
        ) : payments.length === 0 ? (
          <div className="text-center py-8 text-slate-400">No se encontraron pagos</div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead>
                <tr className="border-b border-slate-800">
                  <th className="text-left px-4 py-3 text-sm font-medium text-slate-300">
                    Cliente
                  </th>
                  <th className="text-left px-4 py-3 text-sm font-medium text-slate-300">
                    Detalle
                  </th>
                  <th className="text-left px-4 py-3 text-sm font-medium text-slate-300">Monto</th>
                  <th className="text-left px-4 py-3 text-sm font-medium text-slate-300">Meses</th>
                  <th className="text-left px-4 py-3 text-sm font-medium text-slate-300">Fecha</th>
                  <th className="text-left px-4 py-3 text-sm font-medium text-slate-300">Boleta</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800">
                {payments.map((payment) => (
                  <tr key={payment.id} className="hover:bg-slate-800 transition-colors">
                    <td className="px-4 py-3 text-sm font-medium text-slate-50">
                      {payment.cliente_nombre}
                    </td>
                    <td className="px-4 py-3 text-sm text-slate-400">
                      {payment.detalle.map((item, index) => (
                        <div key={index} className="mb-1">
                          {item.app_nombre} ({item.meses} mes{item.meses > 1 ? "es" : ""})
                        </div>
                      ))}
                    </td>
                    <td className="px-4 py-3 text-sm font-semibold text-slate-50">
                      {formatCurrency(payment.monto_total)}
                    </td>
                    <td className="px-4 py-3 text-sm text-slate-400">{payment.meses_pagados}</td>
                    <td className="px-4 py-3 text-sm text-slate-400">
                      {formatDate(payment.pagado_at)}
                    </td>
                    <td className="px-4 py-3 text-sm font-mono text-slate-400">
                      {payment.num_boleta || "-"}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        {/* Paginación */}
        {totalPages > 1 && (
          <div className="flex justify-between items-center mt-4 pt-4 border-t border-slate-800">
            <div className="text-sm text-slate-400">
              Página {currentPage} de {totalPages}
            </div>
            <div className="flex gap-2">
              <button
                className="px-3 py-1 text-xs font-medium text-slate-300 bg-slate-800 border border-slate-700 rounded-lg hover:bg-slate-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                disabled={currentPage <= 1}
                onClick={() => setCurrentPage(currentPage - 1)}
              >
                Anterior
              </button>
              <button
                className="px-3 py-1 text-xs font-medium text-slate-300 bg-slate-800 border border-slate-700 rounded-lg hover:bg-slate-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                disabled={currentPage >= totalPages}
                onClick={() => setCurrentPage(currentPage + 1)}
              >
                Siguiente
              </button>
            </div>
          </div>
        )}
      </div>

      {/* Modal de pago */}
      {showPaymentModal && selectedClient && (
        <PaymentModal
          isOpen={showPaymentModal}
          onClose={() => setShowPaymentModal(false)}
          cliente={selectedClient}
          subscriptions={clientSubscriptions}
          onSuccess={handlePaymentSuccess}
        />
      )}
    </div>
  );
}

export default CobrosPage;
