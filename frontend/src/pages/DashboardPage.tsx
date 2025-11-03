import {
  AlertTriangle,
  Bell,
  BellOff,
  Calendar,
  Clock,
  CreditCard,
  Plus,
  RefreshCw,
  Users,
} from "lucide-react";
import React, { useEffect, useState } from "react";
import PaymentModal from "../components/PaymentModal";
import StatsCards from "../components/StatsCards";
import { useAuth } from "../hooks/useAuth.tsx";
import { useNotifications } from "../hooks/useNotifications";
import { clientsApi } from "../services/clientsApi";
import { subscriptionsApi } from "../services/subscriptionsApi";
import { summaryApi, SummaryItem, type CuentaItem } from "../services/summaryApi";

function DashboardPage() {
  const { user } = useAuth();

  // Hook de notificaciones
  const {
    permission,
    isSubscribed,
    requestPermission,
    subscribe,
    unsubscribe,
    sendTestNotification,
    isLoading: notifLoading,
    error: notifError,
  } = useNotifications();

  // Estados principales
  const [summaryData, setSummaryData] = useState<any>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [refreshing, setRefreshing] = useState(false);

  // Estados del modal de pago
  const [showPaymentModal, setShowPaymentModal] = useState(false);
  const [selectedClientId, setSelectedClientId] = useState<number | null>(null);
  const [selectedClient, setSelectedClient] = useState<any>(null);
  const [clientSubscriptions, setClientSubscriptions] = useState<any[]>([]);

  // Cargar datos de resumen
  const loadSummary = async () => {
    try {
      setError(null);
      const data: any = await summaryApi.getSummary();
      console.log("📊 Datos del summary recibidos:", data);

      // Debug específico para próximos 7 días
      if (data.proximos_7_dias) {
        console.log("📅 Próximos 7 días - items:", data.proximos_7_dias);
        data.proximos_7_dias.forEach((item: any, index: number) => {
          console.log(`📅 Item ${index}:`, {
            cliente_nombre: item.cliente_nombre,
            precio_cliente: item.precio_cliente,
            proximo_pago: item.proximo_pago,
            tipos: {
              precio_cliente: typeof item.precio_cliente,
              proximo_pago: typeof item.proximo_pago,
            },
            valores_raw: {
              precio_cliente_raw: item.precio_cliente,
              proximo_pago_raw: item.proximo_pago,
            },
          });
        });
      }

      // Debug para ver toda la estructura
      console.log("📊 Estructura completa:", JSON.stringify(data, null, 2));

      // Mapear los datos del backend a la estructura que espera el frontend
      const mappedData: any = {
        ...data,
        por_cobrar: {
          hoy: (data.cobrar_hoy || []).map((item: any) => ({
            cliente_id: item.cliente_id,
            cliente_nombre: item.cliente_nombre,
            app: item.apps,
            correo: item.telefono, // Usando teléfono como fallback
            subscription_id: item.cliente_id, // Usando cliente_id como fallback
            proximo_pago: item.next_payment_date,
            precio_cliente: parseFloat(item.monto_total),
            dias_atraso: item.dias_atraso,
          })),
          proximos_7_dias: (data.proximos_7_dias || []).map((item: any) => ({
            cliente_id: item.cliente_id,
            cliente_nombre: item.cliente_nombre,
            app: item.apps,
            correo: item.telefono, // Usando teléfono como fallback
            subscription_id: item.cliente_id, // Usando cliente_id como fallback
            proximo_pago: item.next_payment_date,
            precio_cliente: parseFloat(item.monto_total),
            dias_restantes: item.dias_restantes,
          })),
          atrasados: (data.atrasados || []).map((item: any) => ({
            cliente_id: item.cliente_id,
            cliente_nombre: item.cliente_nombre,
            app: item.apps,
            correo: item.telefono, // Usando teléfono como fallback
            subscription_id: item.cliente_id, // Usando cliente_id como fallback
            proximo_pago: item.next_payment_date,
            precio_cliente: parseFloat(item.monto_total),
            dias_atraso: item.dias_atraso,
          })),
        },
      };

      // Agregar también estadísticas
      mappedData.total_clientes = data.kpis?.total_clientes || 0;
      mappedData.total_facturado_hoy = data.kpis?.dinero_hoy || 0;
      mappedData.total_por_cobrar_hoy = data.kpis?.dinero_hoy || 0;
      mappedData.total_cuentas_por_pagar = data.kpis?.cuentas_pagar_hoy || 0;

      console.log("🔄 Datos mapeados:", mappedData.por_cobrar);
      console.log("🔄 Datos finales para setSummaryData:", mappedData);
      setSummaryData(mappedData);
    } catch (err) {
      setError("Error al cargar el resumen del dashboard");
      console.error(err);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  };

  // Refrescar datos
  const handleRefresh = () => {
    setRefreshing(true);
    loadSummary();
  };

  // Abrir modal de cobro
  const handleCobrar = async (item: SummaryItem) => {
    console.log("🔵 Botón Cobrar presionado para:", item);
    try {
      // Obtener cliente completo
      console.log("🔵 Obteniendo cliente con ID:", item.cliente_id);

      let cliente;
      try {
        cliente = await clientsApi.getCliente(item.cliente_id);
        console.log("🔵 Cliente obtenido:", cliente);
      } catch (clientError: any) {
        console.error("❌ Error al obtener cliente:", clientError);
        throw new Error(`No se pudo obtener el cliente: ${clientError.message || clientError}`);
      }

      setSelectedClient(cliente);

      // Obtener suscripciones del cliente
      console.log("🔵 Obteniendo suscripciones para cliente:", item.cliente_id);

      let subscriptions;
      try {
        subscriptions = await subscriptionsApi.getSuscripcionesPorCliente(item.cliente_id);
        console.log("🔵 Suscripciones obtenidas:", subscriptions);
      } catch (subsError: any) {
        console.error("❌ Error al obtener suscripciones:", subsError);
        console.log("🧪 Usando datos de prueba temporalmente...");

        // Datos de prueba temporales basados en el item del dashboard
        subscriptions = [
          {
            id: item.cliente_id * 100, // ID único temporal
            cliente_id: item.cliente_id,
            app_cuenta_id: 1,
            monthly_price:
              typeof item.precio_cliente === "number"
                ? item.precio_cliente
                : parseFloat(item.precio_cliente || "0"),
            next_payment_date: item.proximo_pago,
            is_active: true,
            created_at: new Date().toISOString(),
            updated_at: new Date().toISOString(),
            // Datos adicionales para mostrar en el modal
            app_name: item.app || "Aplicación",
            account_email: item.correo || "Sin email",
          },
        ];
        console.log("🧪 Suscripciones simuladas:", subscriptions);
      }

      setClientSubscriptions(subscriptions);

      console.log("🔵 Abriendo modal de pago");
      setShowPaymentModal(true);
    } catch (error: any) {
      console.error("❌ Error al cargar datos del cliente:", error);
      const errorMessage = error?.message || error?.toString() || "Error desconocido";
      alert(`Error al abrir modal de cobro: ${errorMessage}`);
    }
  };

  // Manejar éxito del pago
  const handlePaymentSuccess = () => {
    setShowPaymentModal(false);
    setSelectedClient(null);
    setClientSubscriptions([]);
    // Recargar datos del dashboard
    loadSummary();
  };

  // Formatear moneda
  const formatCurrency = (amount: number | string | null | undefined) => {
    // Convertir a número y manejar casos inválidos
    const numAmount = typeof amount === "string" ? parseFloat(amount) : Number(amount);

    if (isNaN(numAmount) || !isFinite(numAmount) || numAmount === null || numAmount === undefined) {
      return "Q 0.00";
    }

    return new Intl.NumberFormat("es-GT", {
      style: "currency",
      currency: "GTQ",
    }).format(numAmount);
  };

  // Formatear fecha
  const formatDate = (dateString: string | null | undefined) => {
    if (!dateString || dateString === "" || dateString === "null") {
      return "Fecha no disponible";
    }

    const date = new Date(dateString);
    if (isNaN(date.getTime())) {
      return "Fecha inválida";
    }

    return date.toLocaleDateString("es-GT");
  };

  // Efectos
  useEffect(() => {
    loadSummary();
  }, []);

  return (
    <div className="space-y-8 animate-in fade-in-0 duration-700">
      {/* Header */}
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between animate-in slide-in-from-top-4 duration-500">
        <div>
          <h1 className="text-3xl font-bold text-slate-50 animate-in slide-in-from-left-4 duration-700">
            Dashboard
          </h1>
          <p
            className="text-sm text-slate-400 mt-2 animate-in slide-in-from-left-4 duration-700"
            style={{ animationDelay: "200ms" }}
          >
            Resumen de cobros y cuentas -{" "}
            {summaryData?.hoy ? (
              <span className="transition-all duration-300">
                {new Date(summaryData.hoy).toLocaleDateString("es-GT")}
              </span>
            ) : (
              <span className="inline-flex items-center px-2 py-1 rounded-full text-xs bg-blue-500/20 text-blue-400 ml-1 animate-pulse">
                Cargando...
              </span>
            )}
          </p>
        </div>
        <div
          className="mt-4 sm:mt-0 flex items-center gap-3 animate-in slide-in-from-right-4 duration-700"
          style={{ animationDelay: "300ms" }}
        >
          <button
            onClick={handleRefresh}
            disabled={refreshing}
            className="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-slate-50 bg-slate-800 border border-slate-700 rounded-xl hover:bg-slate-700 disabled:opacity-50 transition-all duration-300 hover:scale-105 active:scale-95 hover:shadow-lg hover:shadow-blue-500/20"
          >
            <RefreshCw
              className={`w-4 h-4 transition-transform duration-500 ${
                refreshing ? "animate-spin" : "hover:rotate-180"
              }`}
            />
            {refreshing ? "Actualizando..." : "Actualizar"}
          </button>
        </div>
      </div>

      {/* Error State */}
      {error && (
        <div className="rounded-xl bg-red-900/20 border border-red-800 p-4 animate-in slide-in-from-top-4 fade-in-0 duration-500">
          <div className="flex items-center">
            <AlertTriangle className="w-5 h-5 text-red-400 mr-3 animate-pulse" />
            <div>
              <h3 className="text-sm font-medium text-red-300">Error</h3>
              <p className="text-sm text-red-400">{error}</p>
            </div>
          </div>
        </div>
      )}

      {/* Notificaciones Push */}
      <div className="rounded-xl bg-slate-800/50 border border-slate-700 p-4 animate-in slide-in-from-top-4 duration-500">
        <div className="flex items-center justify-between mb-3">
          <div className="flex items-center gap-2">
            <Bell className="w-5 h-5 text-blue-400" />
            <h3 className="text-lg font-semibold text-slate-50">Notificaciones Push</h3>
          </div>
          <div className="flex items-center gap-2">
            {notifLoading && <RefreshCw className="w-4 h-4 animate-spin text-slate-400" />}
            <span
              className={`px-2 py-1 rounded-full text-xs font-medium ${
                isSubscribed
                  ? "bg-green-500/20 text-green-400 border border-green-500/30"
                  : "bg-slate-500/20 text-slate-400 border border-slate-500/30"
              }`}
            >
              {isSubscribed ? "Activado" : "Inactivo"}
            </span>
          </div>
        </div>

        <div className="space-y-3">
          <div className="text-sm text-slate-400">
            {permission === "granted" && isSubscribed && (
              <p>✅ Recibirás notificaciones de cobros pendientes y recordatorios</p>
            )}
            {permission === "denied" && (
              <p>❌ Las notificaciones están bloqueadas en el navegador</p>
            )}
            {permission === "default" && (
              <p>📝 Las notificaciones requieren permiso para funcionar</p>
            )}
          </div>

          <div className="flex flex-wrap items-center gap-2">
            {permission === "default" && (
              <button
                onClick={requestPermission}
                disabled={notifLoading}
                className="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 disabled:opacity-50 transition-colors"
              >
                <Bell className="w-4 h-4" />
                Activar Notificaciones
              </button>
            )}

            {permission === "granted" && !isSubscribed && (
              <button
                onClick={subscribe}
                disabled={notifLoading}
                className="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 disabled:opacity-50 transition-colors"
              >
                <Bell className="w-4 h-4" />
                Suscribirse
              </button>
            )}

            {isSubscribed && (
              <>
                <button
                  onClick={unsubscribe}
                  disabled={notifLoading}
                  className="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 disabled:opacity-50 transition-colors"
                >
                  <BellOff className="w-4 h-4" />
                  Desactivar
                </button>
                <button
                  onClick={sendTestNotification}
                  disabled={notifLoading}
                  className="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-slate-50 bg-slate-700 rounded-lg hover:bg-slate-600 disabled:opacity-50 transition-colors"
                >
                  <Clock className="w-4 h-4" />
                  Prueba
                </button>
              </>
            )}
          </div>

          {notifError && (
            <div className="mt-2 p-2 bg-red-900/20 border border-red-800 rounded-lg">
              <p className="text-sm text-red-400">{notifError}</p>
            </div>
          )}
        </div>
      </div>

      {/* Loading State */}
      {loading && !summaryData ? (
        <div className="flex items-center justify-center py-12 animate-in fade-in-0 duration-700">
          <div className="text-center">
            <RefreshCw className="w-8 h-8 animate-spin text-slate-400 mx-auto mb-4" />
            <p className="text-sm text-slate-400 animate-pulse">Cargando resumen...</p>
          </div>
        </div>
      ) : summaryData ? (
        <>
          {/* KPIs */}
          <StatsCards
            kpis={
              summaryData?.kpis || {
                total_cobrar_hoy: 0,
                total_prox_7: 0,
                total_atrasados: 0,
                cuentas_pagar_hoy: 0,
                cuentas_pagar_prox_7: 0,
                cuentas_pagar_atrasadas: 0,
              }
            }
            counts={{
              cobrar_hoy_count: summaryData?.cobrar_hoy?.length || 0,
              proximos_7_count: summaryData?.proximos_7_dias?.length || 0,
              atrasados_count: summaryData?.atrasados?.length || 0,
              cuentas_hoy_count: summaryData?.cuentas_por_pagar?.hoy?.length || 0,
              cuentas_prox_count: summaryData?.cuentas_por_pagar?.proximos_7_dias?.length || 0,
              cuentas_atrasadas_count: summaryData?.cuentas_por_pagar?.atrasadas?.length || 0,
            }}
          />

          {/* Secciones de Listas */}
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {/* Cobrar Hoy */}
            <SectionCard
              title="A Cobrar Hoy"
              items={summaryData?.por_cobrar?.hoy || []}
              onCobrar={handleCobrar}
              emptyMessage="No hay cobros programados para hoy"
              color="blue"
            />

            {/* Próximos 7 días */}
            <SectionCard
              title="Próximos 7 Días"
              items={summaryData?.por_cobrar?.proximos_7_dias || []}
              onCobrar={handleCobrar}
              emptyMessage="No hay cobros en los próximos 7 días"
              color="amber"
            />

            {/* Atrasados */}
            <SectionCard
              title="Cobros Atrasados"
              items={summaryData?.por_cobrar?.atrasados || []}
              onCobrar={handleCobrar}
              emptyMessage="¡Excelente! No hay cobros atrasados"
              color="rose"
              showDaysOverdue
            />

            {/* Cuentas por Pagar */}
            <div className="bg-slate-900/70 border border-slate-800 rounded-xl p-6 shadow-lg shadow-black/10 backdrop-blur-sm">
              <h3 className="text-lg font-bold text-slate-50 mb-6">Tus Cuentas por Pagar</h3>

              {/* Tabs para cuentas */}
              <div className="space-y-4">
                {(summaryData?.cuentas_por_pagar?.hoy?.length || 0) > 0 && (
                  <div>
                    <h4 className="text-sm font-medium text-slate-300 mb-2 flex items-center">
                      <Clock className="w-4 h-4 mr-2 text-blue-400" />
                      Hoy ({summaryData?.cuentas_por_pagar?.hoy?.length || 0})
                    </h4>
                    {(summaryData?.cuentas_por_pagar?.hoy || []).map(
                      (cuenta: any, index: number) => (
                        <CuentaItem key={index} cuenta={cuenta} />
                      )
                    )}
                  </div>
                )}

                {(summaryData?.cuentas_por_pagar?.proximos_7_dias?.length || 0) > 0 && (
                  <div>
                    <h4 className="text-sm font-medium text-slate-300 mb-2 flex items-center">
                      <Calendar className="w-4 h-4 mr-2 text-amber-400" />
                      Próximos 7 días (
                      {summaryData?.cuentas_por_pagar?.proximos_7_dias?.length || 0})
                    </h4>
                    {(summaryData?.cuentas_por_pagar?.proximos_7_dias || []).map(
                      (cuenta: any, index: number) => (
                        <CuentaItem key={index} cuenta={cuenta} />
                      )
                    )}
                  </div>
                )}

                {(summaryData?.cuentas_por_pagar?.atrasadas?.length || 0) > 0 && (
                  <div>
                    <h4 className="text-sm font-medium text-slate-300 mb-2 flex items-center">
                      <AlertTriangle className="w-4 h-4 mr-2 text-rose-400" />
                      Atrasadas ({summaryData?.cuentas_por_pagar?.atrasadas?.length || 0})
                    </h4>
                    {(summaryData?.cuentas_por_pagar?.atrasadas || []).map(
                      (cuenta: any, index: number) => (
                        <CuentaItem key={index} cuenta={cuenta} showDaysOverdue />
                      )
                    )}
                  </div>
                )}

                {(summaryData?.cuentas_por_pagar?.hoy?.length || 0) === 0 &&
                  (summaryData?.cuentas_por_pagar?.proximos_7_dias?.length || 0) === 0 &&
                  (summaryData?.cuentas_por_pagar?.atrasadas?.length || 0) === 0 && (
                    <div className="text-center py-8 text-slate-400">
                      <CreditCard className="w-12 h-12 mx-auto mb-3 text-slate-600" />
                      <p>No tienes cuentas por pagar pendientes</p>
                    </div>
                  )}
              </div>
            </div>
          </div>
        </>
      ) : null}

      {/* Payment Modal */}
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

// Componente para secciones de cobros
interface SectionCardProps {
  title: string;
  items: SummaryItem[];
  onCobrar: (item: SummaryItem) => void;
  emptyMessage: string;
  color: "blue" | "amber" | "rose";
  showDaysOverdue?: boolean;
}

const SectionCard: React.FC<SectionCardProps> = ({
  title,
  items,
  onCobrar,
  emptyMessage,
  color,
  showDaysOverdue = false,
}) => {
  const colorClasses = {
    blue: "text-blue-400 bg-blue-500/20",
    amber: "text-amber-400 bg-amber-500/20",
    rose: "text-rose-400 bg-rose-500/20",
  };

  const formatCurrency = (amount: number | string | null | undefined) => {
    const numAmount = typeof amount === "string" ? parseFloat(amount) : Number(amount);
    if (isNaN(numAmount) || !isFinite(numAmount) || numAmount === null || numAmount === undefined) {
      return "Q 0.00";
    }
    return new Intl.NumberFormat("es-GT", {
      style: "currency",
      currency: "GTQ",
    }).format(numAmount);
  };

  const formatDate = (dateString: string | null | undefined) => {
    if (!dateString || dateString === "" || dateString === "null") {
      return "Fecha no disponible";
    }
    const date = new Date(dateString);
    if (isNaN(date.getTime())) {
      return "Fecha inválida";
    }
    return date.toLocaleDateString("es-GT");
  };

  return (
    <div className="bg-slate-900/70 border border-slate-800 rounded-xl p-6 shadow-lg shadow-black/10 backdrop-blur-sm">
      <h3 className="text-lg font-bold text-slate-50 mb-6 flex items-center">
        <div className={`w-3 h-3 rounded-full mr-3 ${colorClasses[color]}`}></div>
        {title} ({items.length})
      </h3>

      {items.length === 0 ? (
        <div className="text-center py-8 text-slate-400">
          <Users className="w-12 h-12 mx-auto mb-3 text-slate-600" />
          <p>{emptyMessage}</p>
        </div>
      ) : (
        <div className="space-y-3">
          {items.slice(0, 5).map((item, index) => (
            <div
              key={index}
              className="flex items-center justify-between p-4 bg-slate-800/50 rounded-xl border border-slate-700 hover:bg-slate-800 hover:border-slate-600 transition-all duration-200 cursor-pointer group"
            >
              <div className="flex-1 min-w-0">
                <div className="flex items-center justify-between mb-2">
                  <p className="text-sm font-medium text-slate-50 truncate group-hover:text-white">
                    {item.cliente_nombre}
                  </p>
                  <span className="text-sm font-bold text-slate-50 group-hover:text-white">
                    {formatCurrency(item.precio_cliente)}
                  </span>
                </div>
                <div className="flex items-center justify-between">
                  <p className="text-xs text-slate-400 group-hover:text-slate-300">
                    {item.app} • {item.correo}
                  </p>
                  <div className="flex items-center text-xs text-slate-400 group-hover:text-slate-300">
                    <Calendar className="w-3 h-3 mr-1" />
                    {formatDate(item.proximo_pago)}
                    {showDaysOverdue && item.dias_atraso && (
                      <span className="ml-2 text-rose-400 font-medium">
                        {item.dias_atraso} día{item.dias_atraso > 1 ? "s" : ""} atrasado
                      </span>
                    )}
                  </div>
                </div>
              </div>
              <div className="ml-3">
                <button
                  onClick={() => onCobrar(item)}
                  className="inline-flex items-center px-3 py-2 text-xs font-medium text-white bg-blue-600 border border-blue-500 rounded-lg hover:bg-blue-700 hover:scale-105 transition-all duration-200 shadow-lg shadow-blue-600/25"
                >
                  <Plus className="w-3 h-3 mr-1" />
                  Cobrar
                </button>
              </div>
            </div>
          ))}

          {items.length > 5 && (
            <div className="text-center pt-2">
              <span className="text-sm text-slate-400">y {items.length - 5} más...</span>
            </div>
          )}
        </div>
      )}
    </div>
  );
};

// Componente para items de cuentas por pagar
interface CuentaItemProps {
  cuenta: CuentaItem;
  showDaysOverdue?: boolean;
}

const CuentaItem: React.FC<CuentaItemProps> = ({ cuenta, showDaysOverdue = false }) => {
  const formatCurrency = (amount: number | string | null | undefined) => {
    const numAmount = typeof amount === "string" ? parseFloat(amount) : Number(amount);
    if (isNaN(numAmount) || !isFinite(numAmount) || numAmount === null || numAmount === undefined) {
      return "Q 0.00";
    }
    return new Intl.NumberFormat("es-GT", {
      style: "currency",
      currency: "GTQ",
    }).format(numAmount);
  };

  const formatDate = (dateString: string | null | undefined) => {
    if (!dateString || dateString === "" || dateString === "null") {
      return "Fecha no disponible";
    }
    const date = new Date(dateString);
    if (isNaN(date.getTime())) {
      return "Fecha inválida";
    }
    return date.toLocaleDateString("es-GT");
  };

  return (
    <div className="flex items-center justify-between p-4 bg-slate-800/50 rounded-xl border border-slate-700 mb-3 hover:bg-slate-800 hover:border-slate-600 transition-all duration-200 cursor-pointer group">
      <div className="flex-1 min-w-0">
        <div className="flex items-center justify-between mb-2">
          <p className="text-sm font-medium text-slate-50 truncate group-hover:text-white">
            {cuenta.app}
          </p>
          <span className="text-sm font-bold text-slate-50 group-hover:text-white">
            {formatCurrency(cuenta.costo_mensual)}
          </span>
        </div>
        <div className="flex items-center justify-between">
          <p className="text-xs text-slate-400 truncate group-hover:text-slate-300">
            {cuenta.correo}
          </p>
          <div className="flex items-center text-xs text-slate-400 group-hover:text-slate-300">
            <Calendar className="w-3 h-3 mr-1" />
            {formatDate(cuenta.proximo_pago)}
            {showDaysOverdue && cuenta.dias_atraso && (
              <span className="ml-2 text-rose-400 font-medium">
                {cuenta.dias_atraso} día{cuenta.dias_atraso > 1 ? "s" : ""} atrasado
              </span>
            )}
          </div>
        </div>
      </div>
      <div className="ml-3">
        <button
          disabled
          className="inline-flex items-center px-3 py-2 text-xs font-medium text-slate-500 bg-slate-700 border border-slate-600 rounded-lg cursor-not-allowed opacity-60"
          title="Funcionalidad disponible en PAR 1/7"
        >
          Marcar Pagada
        </button>
      </div>
    </div>
  );
};

export default DashboardPage;
