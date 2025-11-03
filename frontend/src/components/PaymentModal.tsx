import { AlertCircle, X } from "lucide-react";
import React, { useEffect, useState } from "react";
import { CreatePaymentData, PaymentItem, paymentsApi } from "../services/paymentsApi";
import { Cliente, ClienteSuscripcion } from "../types/clientes";

interface PaymentModalProps {
  isOpen: boolean;
  onClose: () => void;
  cliente: Cliente;
  subscriptions: ClienteSuscripcion[];
  onSuccess: () => void;
}

function PaymentModal({ isOpen, onClose, cliente, subscriptions, onSuccess }: PaymentModalProps) {
  console.log("💰 PaymentModal - Recibidos:", { cliente, subscriptions, isOpen });

  // Estados del formulario
  const [selectedSubscriptions, setSelectedSubscriptions] = useState<Set<number>>(new Set());
  const [subscriptionData, setSubscriptionData] = useState<
    Map<number, { meses: number; monto: number; montoEditado: boolean }>
  >(new Map());
  const [numBoleta, setNumBoleta] = useState("");
  const [numAutorizacion, setNumAutorizacion] = useState("");
  const [nota, setNota] = useState("");

  // Estados de UI
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});

  // Efectos
  useEffect(() => {
    if (isOpen) {
      // Reset estado cuando se abre el modal
      setSelectedSubscriptions(new Set());
      setSubscriptionData(new Map());
      setNumBoleta("");
      setNumAutorizacion("");
      setNota("");
      setError(null);
      setFieldErrors({});
    }
  }, [isOpen]);

  if (!isOpen) return null;

  // Manejar selección de suscripción
  const handleSubscriptionToggle = (subscriptionId: number, monthlyPrice: number) => {
    const newSelected = new Set(selectedSubscriptions);
    const newData = new Map(subscriptionData);

    if (newSelected.has(subscriptionId)) {
      newSelected.delete(subscriptionId);
      newData.delete(subscriptionId);
    } else {
      newSelected.add(subscriptionId);
      newData.set(subscriptionId, {
        meses: 1,
        monto: monthlyPrice,
        montoEditado: false,
      });
    }

    setSelectedSubscriptions(newSelected);
    setSubscriptionData(newData);
  };

  // Actualizar meses de una suscripción
  const updateSubscriptionMonths = (
    subscriptionId: number,
    meses: number,
    monthlyPrice: number
  ) => {
    const newData = new Map(subscriptionData);
    const current = newData.get(subscriptionId);

    if (current) {
      newData.set(subscriptionId, {
        meses: Math.max(1, meses),
        monto: current.montoEditado ? current.monto : monthlyPrice * Math.max(1, meses),
        montoEditado: current.montoEditado,
      });
      setSubscriptionData(newData);
    }
  };

  // Actualizar monto de una suscripción (marcado como editado manualmente)
  const updateSubscriptionAmount = (subscriptionId: number, monto: number) => {
    const newData = new Map(subscriptionData);
    const current = newData.get(subscriptionId);

    if (current) {
      newData.set(subscriptionId, {
        ...current,
        monto: Math.max(0, monto),
        montoEditado: true,
      });
      setSubscriptionData(newData);
    }
  };

  // Calcular totales
  const calculateTotals = () => {
    let totalMonto = 0;
    let totalMeses = 0;

    for (const [subscriptionId, data] of subscriptionData) {
      if (selectedSubscriptions.has(subscriptionId)) {
        totalMonto += data.monto;
        totalMeses += data.meses;
      }
    }

    return { totalMonto, totalMeses };
  };

  // Manejar envío del formulario
  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    if (selectedSubscriptions.size === 0) {
      setError("Debes seleccionar al menos una suscripción");
      return;
    }

    setLoading(true);
    setError(null);
    setFieldErrors({});

    try {
      const items: PaymentItem[] = Array.from(selectedSubscriptions).map((subscriptionId) => {
        const data = subscriptionData.get(subscriptionId)!;
        return {
          subscription_id: subscriptionId,
          meses: data.meses,
          monto: data.monto,
        };
      });

      const paymentData: CreatePaymentData = {
        cliente_id: cliente.id!,
        items,
        num_boleta: numBoleta || undefined,
        num_autorizacion: numAutorizacion || undefined,
        nota: nota || undefined,
      };

      const result = await paymentsApi.createPayment(paymentData);
      console.log("✅ Pago creado exitosamente:", result);
      onSuccess();
    } catch (err: any) {
      console.error("Error creating payment:", err);

      if (err.code === "DUPLICATE_BOLETA") {
        setFieldErrors({ num_boleta: "Este número de boleta ya existe" });
      } else if (err.code === "DUPLICATE_AUTORIZACION") {
        setFieldErrors({ num_autorizacion: "Este número de autorización ya existe" });
      } else if (err.code === "VALIDATION_ERROR" && err.details) {
        setFieldErrors(err.details);
      } else {
        setError(err.message || "Error al registrar el pago");
      }
    } finally {
      setLoading(false);
    }
  };

  const { totalMonto, totalMeses } = calculateTotals();

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
      {/* Backdrop */}
      <div className="absolute inset-0 bg-black/50 backdrop-blur-sm" onClick={onClose} />

      {/* Modal */}
      <div className="relative bg-slate-900 border border-slate-800 rounded-2xl shadow-xl max-w-2xl w-full p-6 max-h-[90vh] overflow-y-auto">
        {/* Header */}
        <div className="flex items-center justify-between mb-6">
          <div>
            <h2 className="text-xl font-semibold text-slate-50">Registrar Pago</h2>
            <p className="text-sm text-slate-400 mt-1">Cliente: {cliente.nombre}</p>
          </div>
          <button
            onClick={onClose}
            className="p-2 text-slate-400 hover:text-slate-300 rounded-lg hover:bg-slate-800"
            aria-label="Cerrar modal"
          >
            <X size={20} />
          </button>
        </div>

        {/* Mostrar errores generales */}
        {error && (
          <div className="mb-6 bg-red-900/20 border border-red-800 text-red-400 px-4 py-3 rounded-md flex items-center gap-2">
            <AlertCircle className="w-4 h-4" />
            {error}
          </div>
        )}

        {/* Formulario */}
        <form onSubmit={handleSubmit} className="space-y-6">
          {/* Suscripciones disponibles */}
          <div>
            <label className="block text-sm font-medium text-slate-300 mb-2">
              Suscripciones a pagar
            </label>
            <div className="space-y-3 max-h-60 overflow-y-auto border border-slate-700 bg-slate-800 rounded-lg p-4">
              {subscriptions.length === 0 ? (
                <p className="text-sm text-slate-400 text-center py-4">
                  Este cliente no tiene suscripciones activas
                </p>
              ) : (
                subscriptions.map((subscription) => {
                  const isSelected = selectedSubscriptions.has(subscription.id!);
                  const data = subscriptionData.get(subscription.id!) || {
                    meses: 1,
                    monto: 0,
                    montoEditado: false,
                  };

                  return (
                    <div
                      key={subscription.id}
                      className="flex items-center justify-between p-3 border border-slate-600 bg-slate-700 rounded-lg"
                    >
                      <div className="flex items-center gap-3">
                        <input
                          type="checkbox"
                          checked={isSelected}
                          onChange={() =>
                            handleSubscriptionToggle(
                              subscription.id!,
                              subscription.monthly_price || 0
                            )
                          }
                          className="w-4 h-4 text-blue-500 border-slate-500 bg-slate-700 rounded focus:ring-blue-500 focus:ring-offset-slate-800"
                        />
                        <div>
                          <p className="font-medium text-slate-50">{subscription.app_nombre}</p>
                          <p className="text-sm text-slate-400">
                            Próximo pago:{" "}
                            {new Date(subscription.next_payment_date || "").toLocaleDateString()}
                          </p>
                        </div>
                      </div>

                      {isSelected && (
                        <div className="flex items-center gap-2">
                          <div>
                            <label className="block text-xs text-slate-300">Meses</label>
                            <input
                              type="number"
                              min="1"
                              step="1"
                              value={data.meses}
                              onChange={(e) =>
                                updateSubscriptionMonths(
                                  subscription.id!,
                                  parseInt(e.target.value) || 1,
                                  subscription.monthly_price || 0
                                )
                              }
                              className="w-16 px-2 py-1 text-sm border border-slate-500 bg-slate-600 text-slate-50 rounded focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            />
                          </div>
                          <div>
                            <label className="block text-xs text-slate-300">Monto</label>
                            <input
                              type="number"
                              min="0"
                              step="0.01"
                              value={data.monto}
                              onChange={(e) =>
                                updateSubscriptionAmount(
                                  subscription.id!,
                                  parseFloat(e.target.value) || 0
                                )
                              }
                              className="w-20 px-2 py-1 text-sm border border-slate-500 bg-slate-600 text-slate-50 rounded focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            />
                          </div>
                        </div>
                      )}
                    </div>
                  );
                })
              )}
            </div>
          </div>

          {/* Campos opcionales */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium text-slate-300 mb-2">
                Número de boleta (opcional)
              </label>
              <input
                type="text"
                value={numBoleta}
                onChange={(e) => setNumBoleta(e.target.value)}
                className={`px-3 py-2 bg-slate-800 border rounded-lg text-slate-50 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 w-full ${
                  fieldErrors.num_boleta ? "border-red-500" : "border-slate-600"
                }`}
                placeholder="B001-123456"
              />
              {fieldErrors.num_boleta && (
                <p className="text-xs text-red-400 mt-1">{fieldErrors.num_boleta}</p>
              )}
            </div>

            <div>
              <label className="block text-sm font-medium text-slate-300 mb-2">
                Número de autorización (opcional)
              </label>
              <input
                type="text"
                value={numAutorizacion}
                onChange={(e) => setNumAutorizacion(e.target.value)}
                className={`px-3 py-2 bg-slate-800 border rounded-lg text-slate-50 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 w-full ${
                  fieldErrors.num_autorizacion ? "border-red-500" : "border-slate-600"
                }`}
                placeholder="AUTH789"
              />
              {fieldErrors.num_autorizacion && (
                <p className="text-xs text-red-400 mt-1">{fieldErrors.num_autorizacion}</p>
              )}
            </div>
          </div>

          <div>
            <label className="block text-sm font-medium text-slate-300 mb-2">Nota (opcional)</label>
            <textarea
              value={nota}
              onChange={(e) => setNota(e.target.value)}
              className="px-3 py-2 bg-slate-800 border border-slate-600 rounded-lg text-slate-50 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 w-full"
              rows={3}
              placeholder="Detalles adicionales del pago..."
            />
          </div>

          {/* Resumen de totales */}
          {selectedSubscriptions.size > 0 && (
            <div className="bg-slate-800 border border-slate-600 rounded-lg p-4">
              <div className="flex items-center justify-between mb-2">
                <span className="text-sm text-slate-400">Total de meses:</span>
                <span className="font-medium text-slate-50">{totalMeses}</span>
              </div>
              <div className="flex items-center justify-between">
                <span className="text-sm text-slate-400">Monto total:</span>
                <span className="text-lg font-semibold text-slate-50">
                  {new Intl.NumberFormat("es-GT", {
                    style: "currency",
                    currency: "GTQ",
                  }).format(totalMonto)}
                </span>
              </div>
            </div>
          )}

          {/* Botones */}
          <div className="flex justify-end gap-3 pt-4">
            <button
              type="button"
              onClick={onClose}
              className="px-4 py-2 bg-slate-700 text-slate-300 border border-slate-600 rounded-lg hover:bg-slate-600 hover:text-slate-200 transition-colors"
              disabled={loading}
            >
              Cancelar
            </button>
            <button
              type="submit"
              className="px-4 py-2 bg-blue-600 text-white rounded-lg font-medium hover:bg-blue-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
              disabled={loading || selectedSubscriptions.size === 0}
            >
              {loading ? "Procesando..." : "Registrar Pago"}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}

export default PaymentModal;
