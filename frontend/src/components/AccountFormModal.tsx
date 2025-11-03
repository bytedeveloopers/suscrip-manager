// Modal para crear/editar cuentas
import { Calendar, Loader2, Save, X } from "lucide-react";
import React, { useEffect, useState } from "react";
import {
  AppAccount,
  AVAILABLE_APPS,
  CreateAccountRequest,
  UpdateAccountRequest,
} from "../types/accounts";

interface AccountFormModalProps {
  account?: AppAccount | null; // null para crear, objeto para editar
  isOpen: boolean;
  onClose: () => void;
  onSubmit: (data: CreateAccountRequest | UpdateAccountRequest) => Promise<void>;
}

interface FormData {
  app_id: string;
  correo: string;
  password_correo: string;
  password_cuenta: string;
  terminacion_tarjeta: string;
  apodo_tarjeta: string;
  capacidad_usuarios: number;
  costo_mensual: number;
  precio_venta: number;
  ciclo_pago: "mensual" | "anual";
  fecha_proximo_pago: string;
  activa: boolean;
}

const initialFormData: FormData = {
  app_id: "",
  correo: "",
  password_correo: "",
  password_cuenta: "",
  terminacion_tarjeta: "",
  apodo_tarjeta: "",
  capacidad_usuarios: 1,
  costo_mensual: 0,
  precio_venta: 0,
  ciclo_pago: "mensual",
  fecha_proximo_pago: "",
  activa: true,
};

function AccountFormModal({ account, isOpen, onClose, onSubmit }: AccountFormModalProps) {
  const [formData, setFormData] = useState<FormData>(initialFormData);
  const [loading, setLoading] = useState(false);
  const [errors, setErrors] = useState<Record<string, string>>({});

  const isEditing = !!account;

  // Cargar datos de la cuenta al abrir modal de edición
  useEffect(() => {
    if (isOpen && account) {
      setFormData({
        app_id: account.app_id,
        correo: account.correo,
        password_correo: account.password_correo || "",
        password_cuenta: account.password_cuenta,
        terminacion_tarjeta: account.terminacion_tarjeta || "",
        apodo_tarjeta: account.apodo_tarjeta || "",
        capacidad_usuarios: account.capacidad_usuarios,
        costo_mensual: account.costo_mensual,
        precio_venta: account.precio_venta || 0,
        ciclo_pago: account.ciclo_pago,
        fecha_proximo_pago: account.fecha_proximo_pago.split("T")[0], // Solo fecha
        activa: account.activa,
      });
    } else if (isOpen) {
      // Resetear para crear nueva cuenta
      const nextMonth = new Date();
      nextMonth.setMonth(nextMonth.getMonth() + 1);
      setFormData({
        ...initialFormData,
        fecha_proximo_pago: nextMonth.toISOString().split("T")[0],
      });
    }
    setErrors({});
  }, [isOpen, account]);

  const handleInputChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
    const { name, value, type } = e.target;

    let processedValue = value;

    // Validaciones especiales para ciertos campos
    if (name === "terminacion_tarjeta") {
      // Solo permitir números y máximo 4 caracteres
      processedValue = value.replace(/[^0-9]/g, "").slice(0, 4);
    }

    setFormData((prev) => ({
      ...prev,
      [name]:
        type === "number"
          ? parseFloat(processedValue) || 0
          : type === "checkbox"
          ? (e.target as HTMLInputElement).checked
          : processedValue,
    }));

    // Limpiar error del campo al modificarlo
    if (errors[name]) {
      setErrors((prev) => ({ ...prev, [name]: "" }));
    }
  };

  const validateForm = (): boolean => {
    const newErrors: Record<string, string> = {};

    if (!formData.app_id) newErrors.app_id = "Selecciona una aplicación";
    if (!formData.correo) newErrors.correo = "El correo es requerido";
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.correo)) {
      newErrors.correo = "Formato de correo inválido";
    }
    if (!formData.password_cuenta) newErrors.password_cuenta = "La contraseña es requerida";
    if (formData.capacidad_usuarios < 1) newErrors.capacidad_usuarios = "Mínimo 1 usuario";
    if (formData.costo_mensual <= 0) newErrors.costo_mensual = "El costo debe ser mayor a 0";
    if (!formData.fecha_proximo_pago) newErrors.fecha_proximo_pago = "La fecha es requerida";

    setErrors(newErrors);
    return Object.keys(newErrors).length === 0;
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    if (!validateForm()) return;

    try {
      setLoading(true);

      const submitData: CreateAccountRequest | UpdateAccountRequest = isEditing
        ? {
            // Para editar, solo enviamos los campos modificables
            correo: formData.correo,
            password_correo: formData.password_correo || undefined,
            password_cuenta: formData.password_cuenta,
            terminacion_tarjeta: formData.terminacion_tarjeta || undefined,
            apodo_tarjeta: formData.apodo_tarjeta || undefined,
            capacidad_usuarios: formData.capacidad_usuarios,
            costo_mensual: formData.costo_mensual,
            precio_venta: formData.precio_venta || undefined,
            ciclo_pago: formData.ciclo_pago,
            fecha_proximo_pago: formData.fecha_proximo_pago,
            activa: formData.activa,
          }
        : {
            // Para crear, enviamos todos los campos
            app_id: formData.app_id,
            correo: formData.correo,
            password_correo: formData.password_correo || undefined,
            password_cuenta: formData.password_cuenta,
            terminacion_tarjeta: formData.terminacion_tarjeta || undefined,
            apodo_tarjeta: formData.apodo_tarjeta || undefined,
            capacidad_usuarios: formData.capacidad_usuarios,
            costo_mensual: formData.costo_mensual,
            precio_venta: formData.precio_venta || undefined,
            ciclo_pago: formData.ciclo_pago,
            fecha_proximo_pago: formData.fecha_proximo_pago,
          };

      await onSubmit(submitData);
    } catch (error: any) {
      // Manejar errores específicos del API
      if (error.message?.includes("ACCOUNT_DUPLICATE_EMAIL")) {
        setErrors({ correo: "Ya existe una cuenta con este correo para esta app" });
      } else if (error.message?.includes("INVALID_CAPACITY")) {
        setErrors({ capacidad_usuarios: "La capacidad debe ser mínimo 1 usuario" });
      } else if (error.message?.includes("INVALID_CYCLE")) {
        setErrors({ ciclo_pago: "Ciclo de pago inválido" });
      } else {
        setErrors({ general: error.message || "Error al guardar cuenta" });
      }
    } finally {
      setLoading(false);
    }
  };

  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50 p-4">
      <div className="bg-slate-900 border border-slate-800 rounded-xl shadow-xl max-w-md w-full max-h-[90vh] overflow-y-auto">
        {/* Header */}
        <div className="flex justify-between items-center p-6 border-b border-slate-800">
          <h2 className="text-xl font-semibold text-slate-50">
            {isEditing ? "Editar Cuenta" : "Nueva Cuenta"}
          </h2>
          <button
            onClick={onClose}
            className="p-2 text-slate-400 hover:text-slate-300 hover:bg-slate-800 rounded-lg transition-colors"
          >
            <X size={20} />
          </button>
        </div>

        {/* Form */}
        <form onSubmit={handleSubmit} className="p-6 space-y-4">
          {/* Error general */}
          {errors.general && (
            <div className="bg-red-900/20 border border-red-800 text-red-400 p-3 rounded-lg text-sm">
              {errors.general}
            </div>
          )}

          {/* App Selection (solo al crear) */}
          {!isEditing && (
            <div>
              <label className="block text-sm font-medium text-slate-300 mb-2">Aplicación *</label>
              <select
                name="app_id"
                value={formData.app_id}
                onChange={handleInputChange}
                className={`w-full p-3 bg-slate-800 border text-slate-100 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent ${
                  errors.app_id ? "border-red-500" : "border-slate-700"
                }`}
              >
                <option value="">Seleccionar aplicación</option>
                {AVAILABLE_APPS.map((app) => (
                  <option key={app.id} value={app.id}>
                    {app.icon} {app.name}
                  </option>
                ))}
              </select>
              {errors.app_id && <p className="text-red-400 text-sm mt-1">{errors.app_id}</p>}
            </div>
          )}

          {/* Correo */}
          <div>
            <label className="block text-sm font-medium text-slate-300 mb-2">
              Correo electrónico *
            </label>
            <input
              type="email"
              name="correo"
              value={formData.correo}
              onChange={handleInputChange}
              className={`w-full p-3 bg-slate-800 border text-slate-100 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-slate-400 ${
                errors.correo ? "border-red-500" : "border-slate-700"
              }`}
              placeholder="ejemplo@correo.com"
            />
            {errors.correo && <p className="text-red-400 text-sm mt-1">{errors.correo}</p>}
          </div>

          {/* Contraseña del Correo */}
          <div>
            <label className="block text-sm font-medium text-slate-300 mb-2">
              Contraseña del correo
            </label>
            <input
              type="password"
              name="password_correo"
              value={formData.password_correo}
              onChange={handleInputChange}
              className="w-full p-3 bg-slate-800 border border-slate-700 text-slate-100 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-slate-400"
              placeholder="Contraseña del correo electrónico"
            />
          </div>

          {/* Contraseña */}
          <div>
            <label className="block text-sm font-medium text-slate-300 mb-2">
              Contraseña de la cuenta *
            </label>
            <input
              type="password"
              name="password_cuenta"
              value={formData.password_cuenta}
              onChange={handleInputChange}
              className={`w-full p-3 bg-slate-800 border text-slate-100 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-slate-400 ${
                errors.password_cuenta ? "border-red-500" : "border-slate-700"
              }`}
              placeholder="Contraseña de la cuenta"
            />
            {errors.password_cuenta && (
              <p className="text-red-400 text-sm mt-1">{errors.password_cuenta}</p>
            )}
          </div>

          {/* Información de Tarjeta */}
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium text-slate-300 mb-2">
                Terminación tarjeta
              </label>
              <input
                type="text"
                name="terminacion_tarjeta"
                value={formData.terminacion_tarjeta}
                onChange={handleInputChange}
                maxLength={4}
                className="w-full p-3 bg-slate-800 border border-slate-700 text-slate-100 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-slate-400"
                placeholder="1234"
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-slate-300 mb-2">
                Apodo de tarjeta
              </label>
              <input
                type="text"
                name="apodo_tarjeta"
                value={formData.apodo_tarjeta}
                onChange={handleInputChange}
                className="w-full p-3 bg-slate-800 border border-slate-700 text-slate-100 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-slate-400"
                placeholder="Mi tarjeta principal"
              />
            </div>
          </div>

          {/* Capacidad, Costo y Precio de Venta */}
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <label className="block text-sm font-medium text-slate-300 mb-2">Capacidad *</label>
              <input
                type="number"
                name="capacidad_usuarios"
                value={formData.capacidad_usuarios}
                onChange={handleInputChange}
                min="1"
                className={`w-full p-3 bg-slate-800 border text-slate-100 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-slate-400 ${
                  errors.capacidad_usuarios ? "border-red-500" : "border-slate-700"
                }`}
                placeholder="4"
              />
              {errors.capacidad_usuarios && (
                <p className="text-red-400 text-sm mt-1">{errors.capacidad_usuarios}</p>
              )}
            </div>

            <div>
              <label className="block text-sm font-medium text-slate-300 mb-2">
                Costo mensual *
              </label>
              <input
                type="number"
                name="costo_mensual"
                value={formData.costo_mensual}
                onChange={handleInputChange}
                step="0.01"
                min="0"
                className={`w-full p-3 bg-slate-800 border text-slate-100 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-slate-400 ${
                  errors.costo_mensual ? "border-red-500" : "border-slate-700"
                }`}
                placeholder="15.99"
              />
              {errors.costo_mensual && (
                <p className="text-red-400 text-sm mt-1">{errors.costo_mensual}</p>
              )}
            </div>

            <div>
              <label className="block text-sm font-medium text-slate-300 mb-2">
                Precio de venta
              </label>
              <input
                type="number"
                name="precio_venta"
                value={formData.precio_venta}
                onChange={handleInputChange}
                step="0.01"
                min="0"
                className="w-full p-3 bg-slate-800 border border-slate-700 text-slate-100 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent placeholder-slate-400"
                placeholder="25.00"
              />
              <p className="text-xs text-slate-500 mt-1">Precio al que vendes la cuenta</p>
            </div>
          </div>

          {/* Ciclo de pago */}
          <div>
            <label className="block text-sm font-medium text-slate-300 mb-2">Ciclo de pago *</label>
            <select
              name="ciclo_pago"
              value={formData.ciclo_pago}
              onChange={handleInputChange}
              className={`w-full p-3 bg-slate-800 border text-slate-100 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent ${
                errors.ciclo_pago ? "border-red-500" : "border-slate-700"
              }`}
            >
              <option value="mensual">Mensual</option>
              <option value="anual">Anual</option>
            </select>
            {errors.ciclo_pago && <p className="text-red-400 text-sm mt-1">{errors.ciclo_pago}</p>}
          </div>

          {/* Próximo pago */}
          <div>
            <label className="block text-sm font-medium text-slate-300 mb-2">Próximo pago *</label>
            <div className="relative">
              <input
                type="date"
                name="fecha_proximo_pago"
                value={formData.fecha_proximo_pago}
                onChange={handleInputChange}
                className={`w-full p-3 pr-10 bg-slate-800 border text-slate-100 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent ${
                  errors.fecha_proximo_pago ? "border-red-500" : "border-slate-700"
                }`}
              />
              <Calendar className="absolute right-3 top-3 text-slate-400" size={20} />
            </div>
            {errors.fecha_proximo_pago && (
              <p className="text-red-400 text-sm mt-1">{errors.fecha_proximo_pago}</p>
            )}
          </div>

          {/* Estado (solo al editar) */}
          {isEditing && (
            <div className="flex items-center gap-2">
              <input
                type="checkbox"
                name="activa"
                checked={formData.activa}
                onChange={handleInputChange}
                className="w-4 h-4 text-blue-600 bg-slate-800 border-slate-700 rounded focus:ring-blue-500 focus:ring-2"
              />
              <label className="text-sm font-medium text-slate-300">Cuenta activa</label>
            </div>
          )}

          {/* Buttons */}
          <div className="flex gap-3 pt-4">
            <button
              type="button"
              onClick={onClose}
              className="flex-1 px-4 py-3 border border-slate-700 text-slate-300 rounded-lg hover:bg-slate-800 transition-colors"
              disabled={loading}
            >
              Cancelar
            </button>
            <button
              type="submit"
              className="flex-1 px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors flex items-center justify-center gap-2"
              disabled={loading}
            >
              {loading ? <Loader2 className="animate-spin" size={20} /> : <Save size={20} />}
              {loading ? "Guardando..." : "Guardar"}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}

export default AccountFormModal;
