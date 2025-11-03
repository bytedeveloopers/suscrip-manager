// Componente para mostrar información de una cuenta
import { Calendar, DollarSign, Edit, Eye, EyeOff, Mail, Trash2, Users } from "lucide-react";
import React from "react";
import { AppAccount, getAppInfo } from "../types/accounts";

interface AccountCardProps {
  account: AppAccount;
  onEdit: (account: AppAccount) => void;
  onDelete: (id: number) => void;
}

function AccountCard({ account, onEdit, onDelete }: AccountCardProps) {
  const [showPassword, setShowPassword] = React.useState(false);
  const [showEmailPassword, setShowEmailPassword] = React.useState(false);
  const appInfo = getAppInfo(account.app_id);

  // Calcular días hasta próximo pago
  const nextPaymentDate = new Date(account.fecha_proximo_pago);
  const today = new Date();
  const daysUntilPayment = Math.ceil(
    (nextPaymentDate.getTime() - today.getTime()) / (1000 * 60 * 60 * 24)
  );

  // Calcular margen de ganancia estimado (30% sobre el costo)
  const estimatedRevenue = account.costo_mensual * 1.3;
  const estimatedMargin = estimatedRevenue - account.costo_mensual;

  // Determinar color del status
  const getStatusColor = () => {
    if (!account.activa) return "bg-red-100 text-red-800";
    if (daysUntilPayment <= 3) return "bg-yellow-100 text-yellow-800";
    return "bg-green-100 text-green-800";
  };

  const getStatusText = () => {
    if (!account.activa) return "Inactiva";
    if (daysUntilPayment <= 0) return "Pago vencido";
    if (daysUntilPayment <= 3) return `Pago en ${daysUntilPayment}d`;
    return "Activa";
  };

  // Función para obtener el color del badge según el estado
  const getBadgeClasses = () => {
    if (!account.activa) return "badge-danger";
    if (daysUntilPayment <= 0) return "badge-danger";
    if (daysUntilPayment <= 3) return "badge-warning";
    return "badge-success";
  };

  // Función para verificar si la capacidad está llena
  const isCapacityFull = () => {
    // TODO: Implementar lógica real cuando tengamos clientes asignados
    // Por ahora devolvemos false ya que no hay clientes en el sistema
    return false;
  };

  return (
    <div className="rounded-2xl bg-slate-900 border border-slate-800 p-4 hover:border-slate-700 transition-all shadow-lg shadow-black/10">
      {/* Header con app y acciones */}
      <div className="flex justify-between items-start mb-4">
        <div className="flex items-center gap-3">
          <div
            className={`w-12 h-12 ${appInfo.color} rounded-xl flex items-center justify-center text-white text-xl font-semibold`}
          >
            {appInfo.icon}
          </div>
          <div>
            <h3 className="font-semibold text-slate-50">{appInfo.name}</h3>
            <div className="flex items-center gap-2 mt-1">
              <span
                className={`px-2 py-1 rounded-full text-xs font-medium ${
                  !account.activa
                    ? "bg-red-900/30 border border-red-800 text-red-400"
                    : daysUntilPayment <= 0
                    ? "bg-red-900/30 border border-red-800 text-red-400"
                    : daysUntilPayment <= 3
                    ? "bg-yellow-900/30 border border-yellow-800 text-yellow-400"
                    : "bg-green-900/30 border border-green-800 text-green-400"
                }`}
              >
                {getStatusText()}
              </span>
              {/* Mostrar si hay clientes asignados */}
              {isCapacityFull() && (
                <span className="px-2 py-1 rounded-full text-xs font-medium bg-blue-900/30 border border-blue-800 text-blue-400">
                  Capacidad llena
                </span>
              )}
            </div>
          </div>
        </div>

        <div className="flex gap-1">
          <button
            onClick={() => onEdit(account)}
            className="p-2 text-slate-400 hover:text-blue-400 hover:bg-slate-800 rounded-lg transition-colors"
            title="Editar cuenta"
            aria-label="Editar cuenta"
          >
            <Edit size={16} />
          </button>
          <button
            onClick={() => onDelete(account.id)}
            className="p-2 text-slate-400 hover:text-red-400 hover:bg-slate-800 rounded-lg transition-colors"
            title="Eliminar cuenta"
            aria-label="Eliminar cuenta"
          >
            <Trash2 size={16} />
          </button>
        </div>
      </div>

      {/* Información de la cuenta */}
      <div className="space-y-3">
        {/* Email */}
        <div className="flex items-center gap-2 text-sm">
          <Mail size={16} className="text-slate-400" />
          <span className="text-slate-300 font-mono text-xs break-all">{account.correo}</span>
        </div>

        {/* Password de la cuenta */}
        <div className="flex items-center gap-2 text-sm">
          <button
            onClick={() => setShowPassword(!showPassword)}
            className="p-1 text-slate-400 hover:text-slate-300 rounded focus:ring-2 focus:ring-blue-500"
            aria-label={showPassword ? "Ocultar contraseña" : "Mostrar contraseña"}
          >
            {showPassword ? <EyeOff size={16} /> : <Eye size={16} />}
          </button>
          <span className="text-slate-300 font-mono text-xs">
            {showPassword ? account.password_cuenta : "••••••••"}
          </span>
        </div>

        {/* Password del correo (si existe) */}
        {account.password_correo && (
          <div className="flex items-center gap-2 text-sm">
            <button
              onClick={() => setShowEmailPassword(!showEmailPassword)}
              className="p-1 text-slate-500 hover:text-slate-400 rounded focus:ring-2 focus:ring-blue-500"
              aria-label={
                showEmailPassword
                  ? "Ocultar contraseña del correo"
                  : "Mostrar contraseña del correo"
              }
            >
              {showEmailPassword ? <EyeOff size={16} /> : <Eye size={16} />}
            </button>
            <span className="text-slate-400 font-mono text-xs">
              Correo: {showEmailPassword ? account.password_correo : "••••••••"}
            </span>
          </div>
        )}

        {/* Información de tarjeta (si existe) */}
        {(account.terminacion_tarjeta || account.apodo_tarjeta) && (
          <div className="flex items-center gap-2 text-sm">
            <DollarSign size={16} className="text-slate-400" />
            <span className="text-slate-400 text-xs">
              {account.apodo_tarjeta && `${account.apodo_tarjeta} `}
              {account.terminacion_tarjeta && `(*${account.terminacion_tarjeta})`}
            </span>
          </div>
        )}

        {/* Capacidad y costo */}
        <div className="grid grid-cols-2 gap-4">
          <div className="flex items-center gap-2 text-sm">
            <Users size={16} className="text-slate-400" />
            <span className="text-slate-300">{account.capacidad_usuarios} usuarios</span>
          </div>
          <div className="flex items-center gap-2 text-sm">
            <DollarSign size={16} className="text-slate-400" />
            <span className="text-slate-300 font-medium">
              ${account.costo_mensual}/{account.ciclo_pago}
            </span>
          </div>
        </div>

        {/* Próximo pago */}
        <div className="flex items-center gap-2 text-sm">
          <Calendar size={16} className="text-slate-400" />
          <span className="text-slate-300">
            Próximo pago: {nextPaymentDate.toLocaleDateString("es-ES")}
          </span>
        </div>
      </div>

      {/* Margen estimado */}
      <div className="mt-4 pt-4 border-t border-slate-800">
        <div className="flex justify-between items-center text-sm">
          <span className="text-slate-400">Margen estimado:</span>
          <span
            className={`font-semibold ${estimatedMargin < 0 ? "text-red-400" : "text-green-400"}`}
          >
            {estimatedMargin < 0 ? "-" : "+"}${Math.abs(estimatedMargin).toFixed(2)}/mes
          </span>
        </div>
        <div className="flex justify-between items-center text-xs text-slate-500 mt-1">
          <span>Ingreso estimado:</span>
          <span>${estimatedRevenue.toFixed(2)}/mes</span>
        </div>

        {/* Mostrar precio de venta si existe */}
        {account.precio_venta && Number(account.precio_venta) > 0 && (
          <div className="flex justify-between items-center text-xs text-slate-500 mt-1">
            <span>Precio de venta:</span>
            <span className="text-blue-400 font-medium">
              ${Number(account.precio_venta).toFixed(2)}/mes
            </span>
          </div>
        )}
      </div>

      {/* Indicador de tiempo */}
      <div className="mt-3">
        <div className="flex justify-between text-xs text-slate-500 mb-2">
          <span>Tiempo hasta pago</span>
          <span
            className={
              daysUntilPayment <= 0
                ? "text-red-400 font-medium"
                : daysUntilPayment <= 3
                ? "text-yellow-400 font-medium"
                : "text-slate-400"
            }
          >
            {daysUntilPayment > 0 ? `${daysUntilPayment} días` : "Vencido"}
          </span>
        </div>
        <div className="w-full bg-slate-800 rounded-full h-2">
          <div
            className={`h-2 rounded-full transition-all ${
              daysUntilPayment <= 0
                ? "bg-red-500"
                : daysUntilPayment <= 3
                ? "bg-yellow-500"
                : "bg-green-500"
            }`}
            style={{
              width: `${Math.max(0, Math.min(100, ((30 - daysUntilPayment) / 30) * 100))}%`,
            }}
          />
        </div>
      </div>
    </div>
  );
}

export default AccountCard;
