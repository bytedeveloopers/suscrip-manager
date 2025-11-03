import React, { useEffect, useState } from "react";
import { accountsApi } from "../services/accountsApi";
import { AppAccount } from "../types/accounts";
import { Cliente, CrearClienteData, SuscripcionSeleccionada } from "../types/clientes";

interface ClientFormModalProps {
  isOpen: boolean;
  onClose: () => void;
  onSubmit: (data: CrearClienteData) => void;
  cliente?: Cliente | null;
  loading?: boolean;
}

export default function ClientFormModal({
  isOpen,
  onClose,
  onSubmit,
  cliente,
  loading = false,
}: ClientFormModalProps) {
  const [formData, setFormData] = useState<CrearClienteData>({
    nombre: "",
    telefono: "",
    pin: "",
    fecha_pago: "",
    estado: "activo",
  });

  const [errors, setErrors] = useState<{ [key: string]: string }>({});
  const [cuentas, setCuentas] = useState<AppAccount[]>([]);
  const [loadingCuentas, setLoadingCuentas] = useState(false);
  const [selectedApp, setSelectedApp] = useState<string>("");
  const [suscripciones, setSuscripciones] = useState<SuscripcionSeleccionada[]>([]);
  const [availableApps, setAvailableApps] = useState<string[]>([]);

  // Cargar cuentas cuando se abre el modal
  useEffect(() => {
    if (isOpen) {
      loadCuentas();
    }
  }, [isOpen]);

  // Resetear formulario cuando se abre/cierra o cambia el cliente
  useEffect(() => {
    if (isOpen) {
      if (cliente) {
        // Editando cliente existente
        const fechaPago = cliente.fecha_pago || new Date().toISOString().split("T")[0];
        setFormData({
          nombre: cliente.nombre || "",
          telefono: cliente.telefono || "",
          pin: cliente.pin || "",
          fecha_pago: fechaPago,
          estado: cliente.estado || "activo",
        });
        // Cargar suscripciones existentes del cliente
        setSuscripciones(
          cliente.suscripciones?.map((sub) => ({
            app_id: sub.app_nombre || "",
            app_cuenta_id: sub.app_cuenta_id,
            cuenta_correo: sub.cuenta_correo || "",
          })) || []
        );
      } else {
        // Creando nuevo cliente - fecha por defecto hoy
        const fechaHoy = new Date().toISOString().split("T")[0];
        setFormData({
          nombre: "",
          telefono: "",
          pin: "",
          fecha_pago: fechaHoy,
          estado: "activo",
        });
        setSuscripciones([]);
      }
      setErrors({});
    }
  }, [isOpen, cliente]);

  const loadCuentas = async () => {
    try {
      setLoadingCuentas(true);
      const response = await accountsApi.getAll(1, 100); // Obtener todas las cuentas
      const allCuentas = response.accounts || [];
      setCuentas(allCuentas);

      // Extraer apps únicas
      const apps = [...new Set(allCuentas.map((cuenta) => cuenta.app_id))];
      setAvailableApps(apps);
    } catch (error) {
      console.error("Error al cargar cuentas:", error);
      setCuentas([]);
      setAvailableApps([]);
    } finally {
      setLoadingCuentas(false);
    }
  };

  // Obtener cuentas filtradas por app seleccionada con capacidad disponible
  const getFilteredCuentas = () => {
    if (!selectedApp) return [];

    return cuentas.filter(
      (cuenta) =>
        cuenta.app_id === selectedApp &&
        cuenta.activa === true &&
        // TODO: Verificar capacidad disponible vs usuarios actuales
        cuenta.capacidad_usuarios > 0
    );
  };

  // Agregar suscripción
  const handleAddSuscripcion = (cuentaId: number) => {
    const cuenta = cuentas.find((c) => c.id === cuentaId);
    if (!cuenta) return;

    // Verificar que no esté ya agregada
    const yaExiste = suscripciones.find((s) => s.app_cuenta_id === cuentaId);
    if (yaExiste) return;

    const nuevaSuscripcion: SuscripcionSeleccionada = {
      app_id: cuenta.app_id,
      app_cuenta_id: cuenta.id,
      cuenta_correo: cuenta.correo,
    };

    setSuscripciones([...suscripciones, nuevaSuscripcion]);
    setSelectedApp(""); // Resetear selección
  };

  // Remover suscripción
  const handleRemoveSuscripcion = (cuentaId: number) => {
    setSuscripciones(suscripciones.filter((s) => s.app_cuenta_id !== cuentaId));
  };

  const handleInputChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
    const { name, value } = e.target;

    setFormData((prev) => ({
      ...prev,
      [name]: value,
    }));

    // Limpiar error del campo
    if (errors[name]) {
      setErrors((prev) => {
        const newErrors = { ...prev };
        delete newErrors[name];
        return newErrors;
      });
    }
  };

  const validateForm = (): boolean => {
    const newErrors: { [key: string]: string } = {};

    if (!formData.nombre.trim()) {
      newErrors.nombre = "El nombre es requerido";
    }

    if (suscripciones.length === 0) {
      newErrors.suscripciones = "Debe agregar al menos una suscripción";
    }

    setErrors(newErrors);
    return Object.keys(newErrors).length === 0;
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();

    if (validateForm()) {
      const dataToSubmit: CrearClienteData = {
        ...formData,
        suscripciones: suscripciones.map((sub) => ({
          cliente_id: 0, // Se asignará en el backend
          app_cuenta_id: sub.app_cuenta_id,
          fecha_inicio: new Date().toISOString().split("T")[0],
          estado: "activa" as const,
        })),
      };

      // Debug: Log de datos que se envían
      console.log("Datos que se envían al backend:", dataToSubmit);
      console.log("Suscripciones seleccionadas:", suscripciones);

      onSubmit(dataToSubmit);
    }
  };
  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div className="bg-white dark:bg-slate-800 rounded-lg w-full max-w-md mx-4">
        {/* Header */}
        <div className="p-6 border-b border-slate-200 dark:border-slate-700">
          <h2 className="text-xl font-semibold text-slate-900 dark:text-white">
            {cliente ? "Editar Cliente" : "Crear Cliente"}
          </h2>
        </div>

        {/* Form */}
        <form onSubmit={handleSubmit} className="p-6">
          <div className="space-y-4">
            {/* Nombre */}
            <div>
              <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
                Nombre *
              </label>
              <input
                type="text"
                name="nombre"
                value={formData.nombre}
                onChange={handleInputChange}
                className={`w-full px-3 py-2 border rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-slate-700 dark:border-slate-600 dark:text-white ${
                  errors.nombre ? "border-red-500" : "border-slate-300"
                }`}
                placeholder="Nombre del cliente"
                disabled={loading}
              />
              {errors.nombre && <p className="mt-1 text-sm text-red-600">{errors.nombre}</p>}
            </div>

            {/* Selección de Aplicaciones y Cuentas */}
            <div>
              <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">
                Suscripciones *
              </label>

              {/* Selector de aplicación */}
              <div className="mb-3">
                <select
                  value={selectedApp}
                  onChange={(e) => setSelectedApp(e.target.value)}
                  className="w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-slate-700 dark:border-slate-600 dark:text-white"
                  disabled={loading || loadingCuentas}
                >
                  <option value="">Seleccionar aplicación...</option>
                  {availableApps.map((app) => (
                    <option key={app} value={app}>
                      {app.toUpperCase()}
                    </option>
                  ))}
                </select>
              </div>

              {/* Selector de cuenta para la app seleccionada */}
              {selectedApp && (
                <div className="mb-3">
                  <label className="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">
                    Seleccionar cuenta de {selectedApp.toUpperCase()}:
                  </label>
                  <div className="space-y-1 max-h-32 overflow-y-auto">
                    {getFilteredCuentas().map((cuenta) => (
                      <button
                        key={cuenta.id}
                        type="button"
                        onClick={() => handleAddSuscripcion(cuenta.id)}
                        className="w-full text-left px-2 py-1 text-sm border border-slate-300 dark:border-slate-600 rounded hover:bg-slate-50 dark:hover:bg-slate-700 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        disabled={suscripciones.some((s) => s.app_cuenta_id === cuenta.id)}
                      >
                        <div className="flex justify-between items-center">
                          <span>{cuenta.correo}</span>
                          <span className="text-xs text-slate-500">
                            {cuenta.capacidad_usuarios} usuarios
                          </span>
                        </div>
                      </button>
                    ))}
                  </div>
                  {getFilteredCuentas().length === 0 && (
                    <p className="text-sm text-slate-500 italic">
                      No hay cuentas disponibles para {selectedApp.toUpperCase()}
                    </p>
                  )}
                </div>
              )}

              {/* Lista de suscripciones seleccionadas */}
              {suscripciones.length > 0 && (
                <div>
                  <label className="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-2">
                    Suscripciones agregadas:
                  </label>
                  <div className="space-y-1">
                    {suscripciones.map((sub) => (
                      <div
                        key={sub.app_cuenta_id}
                        className="flex items-center justify-between px-2 py-1 bg-blue-50 dark:bg-blue-900/20 rounded border"
                      >
                        <span className="text-sm">
                          <span className="font-medium">{sub.app_id.toUpperCase()}</span>
                          <span className="text-slate-600 dark:text-slate-400">
                            {" "}
                            - {sub.cuenta_correo}
                          </span>
                        </span>
                        <button
                          type="button"
                          onClick={() => handleRemoveSuscripcion(sub.app_cuenta_id)}
                          className="text-red-500 hover:text-red-700 text-xs px-1"
                        >
                          ✕
                        </button>
                      </div>
                    ))}
                  </div>
                </div>
              )}

              {errors.suscripciones && (
                <p className="mt-1 text-sm text-red-600">{errors.suscripciones}</p>
              )}
              {loadingCuentas && <p className="mt-1 text-sm text-slate-500">Cargando cuentas...</p>}
            </div>

            {/* Teléfono */}
            <div>
              <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
                Teléfono
              </label>
              <input
                type="tel"
                name="telefono"
                value={formData.telefono || ""}
                onChange={handleInputChange}
                className="w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-slate-700 dark:border-slate-600 dark:text-white"
                placeholder="+1234567890"
                disabled={loading}
              />
            </div>

            {/* PIN */}
            <div>
              <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
                PIN de la cuenta
              </label>
              <input
                type="text"
                name="pin"
                value={formData.pin || ""}
                onChange={handleInputChange}
                className="w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-slate-700 dark:border-slate-600 dark:text-white"
                placeholder="PIN del cliente"
                disabled={loading}
              />
            </div>

            {/* Fecha de pago */}
            <div>
              <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
                Fecha de pago
              </label>
              <input
                type="date"
                name="fecha_pago"
                value={formData.fecha_pago || ""}
                onChange={handleInputChange}
                className="w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-slate-700 dark:border-slate-600 dark:text-white"
                disabled={loading}
              />
              <p className="mt-1 text-xs text-slate-500">
                Si no se especifica, se usará la fecha de creación
              </p>
            </div>

            {/* Estado */}
            <div>
              <label className="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
                Estado *
              </label>
              <select
                name="estado"
                value={formData.estado}
                onChange={handleInputChange}
                className="w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-slate-700 dark:border-slate-600 dark:text-white"
                disabled={loading}
              >
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
              </select>
            </div>
          </div>

          {/* Buttons */}
          <div className="flex justify-end space-x-3 mt-6">
            <button
              type="button"
              onClick={onClose}
              disabled={loading}
              className="px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-700 border border-slate-300 dark:border-slate-600 rounded-md hover:bg-slate-50 dark:hover:bg-slate-600 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:opacity-50"
            >
              Cancelar
            </button>
            <button
              type="submit"
              disabled={loading}
              className="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:opacity-50"
            >
              {loading ? "Guardando..." : cliente ? "Actualizar" : "Crear"}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}
