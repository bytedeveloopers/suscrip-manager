import { Cliente, ClienteSuscripcion } from "../types/clientes";

interface ViewAppsModalProps {
  isOpen: boolean;
  onClose: () => void;
  cliente: Cliente | null;
  suscripciones: ClienteSuscripcion[];
}

export default function ViewAppsModal({
  isOpen,
  onClose,
  cliente,
  suscripciones,
}: ViewAppsModalProps) {
  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div className="bg-white dark:bg-slate-800 rounded-lg w-full max-w-2xl mx-4">
        {/* Header */}
        <div className="p-6 border-b border-slate-200 dark:border-slate-700">
          <div className="flex items-center justify-between">
            <h2 className="text-xl font-semibold text-slate-900 dark:text-white">
              Suscripciones de {cliente?.nombre}
            </h2>
            <button
              onClick={onClose}
              className="text-slate-400 hover:text-slate-500 dark:hover:text-slate-300"
            >
              ✕
            </button>
          </div>
        </div>

        {/* Content */}
        <div className="p-6">
          {suscripciones.length === 0 ? (
            <div className="text-center py-8">
              <p className="text-slate-500 dark:text-slate-400">
                Este cliente no tiene suscripciones activas
              </p>
            </div>
          ) : (
            <div className="space-y-4">
              {suscripciones.map((suscripcion) => (
                <div
                  key={suscripcion.id}
                  className="p-4 border border-slate-200 dark:border-slate-700 rounded-lg"
                >
                  <div className="flex items-center justify-between">
                    <div className="flex items-center space-x-3">
                      <div className="flex-shrink-0">
                        <span className="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-400">
                          {typeof suscripcion?.app_nombre === "string"
                            ? suscripcion.app_nombre.toUpperCase()
                            : "APP"}
                        </span>
                      </div>
                      <div>
                        <p className="text-sm font-medium text-slate-900 dark:text-white">
                          {suscripcion.cuenta_correo || "Sin correo"}
                        </p>
                        <p className="text-xs text-slate-500 dark:text-slate-400">
                          Desde: {new Date(suscripcion.start_date).toLocaleDateString()}
                        </p>
                      </div>
                    </div>
                    <div className="text-right">
                      <p className="text-sm font-medium text-slate-900 dark:text-white">
                        ${Number(suscripcion.monthly_price).toFixed(2)}/mes
                      </p>
                      <p className="text-xs text-slate-500 dark:text-slate-400">
                        Próximo pago: {new Date(suscripcion.next_payment_date).toLocaleDateString()}
                      </p>
                    </div>
                  </div>
                  <div className="mt-2 flex items-center justify-between">
                    <span
                      className={`inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ${
                        suscripcion.is_active
                          ? "bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-400"
                          : "bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-400"
                      }`}
                    >
                      {suscripcion.is_active ? "Activa" : "Inactiva"}
                    </span>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>

        {/* Footer */}
        <div className="p-6 border-t border-slate-200 dark:border-slate-700">
          <div className="flex justify-end">
            <button
              onClick={onClose}
              className="px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-700 border border-slate-300 dark:border-slate-600 rounded-md hover:bg-slate-50 dark:hover:bg-slate-600 focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              Cerrar
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
