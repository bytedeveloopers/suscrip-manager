import React, { useEffect, useState } from "react";
import ClientFormModal from "../components/ClientFormModal";
import ConfirmDialog from "../components/ConfirmDialog";
import ViewAppsModal from "../components/ViewAppsModal";
import { clientsApi } from "../services/clientsApi";
import { Cliente, ClienteSuscripcion, CrearClienteData } from "../types/clientes";

function ClientesPage() {
  const [clientes, setClientes] = useState<Cliente[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [searchTerm, setSearchTerm] = useState("");
  const [appFilter, setAppFilter] = useState("");
  const [currentPage, setCurrentPage] = useState(1);
  const [totalPages, setTotalPages] = useState(1);
  const [showClientForm, setShowClientForm] = useState(false);
  const [showAppsModal, setShowAppsModal] = useState(false);
  const [selectedClient, setSelectedClient] = useState<Cliente | null>(null);
  const [clientSubscriptions, setClientSubscriptions] = useState<ClienteSuscripcion[]>([]);
  const [deleteDialog, setDeleteDialog] = useState<{ show: boolean; clientId: number | null }>({
    show: false,
    clientId: null,
  });
  const [formLoading, setFormLoading] = useState(false);

  // Cargar clientes
  const loadClientes = async () => {
    try {
      setLoading(true);
      setError(null);
      const response = await clientsApi.getClientes({
        pagina: currentPage,
        por_pagina: 10,
        buscar: searchTerm || undefined,
        app: appFilter || undefined,
      });
      console.log("API Response:", response); // Debug log - verifica estructura
      setClientes(response.clientes || []);
      setTotalPages(response.total_paginas || 1);
    } catch (err: any) {
      const errorMessage = err?.message || "Error al cargar clientes";
      setError(errorMessage);
      console.error(err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadClientes();
  }, [currentPage, searchTerm, appFilter]);

  // Auto-limpiar errores después de 8 segundos
  useEffect(() => {
    if (error) {
      const timer = setTimeout(() => {
        setError(null);
      }, 8000);
      return () => clearTimeout(timer);
    }
  }, [error]);

  // Manejar búsqueda
  const handleSearch = (e: React.FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    setCurrentPage(1);
    loadClientes();
  };

  // Eliminar cliente
  const handleDeleteClient = async (clientId: number) => {
    try {
      await clientsApi.eliminarCliente(clientId);
      setDeleteDialog({ show: false, clientId: null });
      loadClientes();
    } catch (err: any) {
      const errorMessage = err?.message || "Error al eliminar cliente";
      setError(errorMessage);
      console.error(err);
    }
  };

  // Ver suscripciones de cliente
  const handleViewSubscriptions = async (client: Cliente) => {
    try {
      setSelectedClient(client);

      // Si el cliente ya tiene suscripciones cargadas, usarlas
      if (client.suscripciones) {
        setClientSubscriptions(client.suscripciones);
        setShowAppsModal(true);
      } else {
        // Si no, cargar los datos completos del cliente
        const clienteCompleto = await clientsApi.getCliente(client.id!);
        setSelectedClient(clienteCompleto);
        setClientSubscriptions(clienteCompleto.suscripciones || []);
        setShowAppsModal(true);
      }
    } catch (err) {
      setError("Error al cargar suscripciones");
      console.error(err);
    }
  };

  // Manejar creación/edición de cliente
  const handleClientSubmit = async (data: CrearClienteData) => {
    try {
      setFormLoading(true);

      // Debug: Log de datos recibidos en ClientesPage
      console.log("Datos recibidos en handleClientSubmit:", data);

      if (selectedClient) {
        // Editando cliente existente
        await clientsApi.actualizarCliente(selectedClient.id!, data);
      } else {
        // Creando nuevo cliente
        await clientsApi.crearCliente(data);
      }

      // Recargar lista y cerrar modal
      await loadClientes();
      handleCloseClientForm();
    } catch (err: any) {
      // Capturar mensaje específico del servidor
      const errorMessage = err?.message || "Error al guardar cliente";
      setError(errorMessage);
      console.error("Error detallado:", err);

      // Cerrar modal para que el usuario pueda ver el error en la página principal
      handleCloseClientForm();
    } finally {
      setFormLoading(false);
    }
  };

  // Abrir modal para crear cliente
  const handleCreateClient = () => {
    setSelectedClient(null);
    setShowClientForm(true);
  };

  // Abrir modal para editar cliente
  const handleEditClient = (client: Cliente) => {
    setSelectedClient(client);
    setShowClientForm(true);
  };

  // Cerrar modal de formulario
  const handleCloseClientForm = () => {
    setShowClientForm(false);
    setSelectedClient(null);
  };

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <h1 className="text-2xl font-bold text-slate-50">Mis Clientes</h1>
        <button
          className="px-4 py-2 bg-blue-600 text-white rounded-xl font-medium hover:bg-blue-700 transition-colors"
          onClick={handleCreateClient}
        >
          Agregar Cliente
        </button>
      </div>

      {/* Barra de búsqueda */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-lg shadow-black/10">
        <form onSubmit={handleSearch} className="flex gap-4">
          <input
            type="text"
            placeholder="Buscar por nombre, teléfono o email..."
            value={searchTerm}
            onChange={(e) => setSearchTerm(e.target.value)}
            className="flex-1 px-4 py-3 bg-slate-800 border border-slate-700 rounded-xl text-slate-50 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
          />
          <select
            value={appFilter}
            onChange={(e) => setAppFilter(e.target.value)}
            className="px-4 py-3 bg-slate-800 border border-slate-700 rounded-xl text-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 min-w-[150px]"
          >
            <option value="">Todas las apps</option>
            <option value="Netflix">Netflix</option>
            <option value="Spotify">Spotify</option>
            <option value="Disney+">Disney+</option>
            <option value="Amazon Prime">Amazon Prime</option>
            <option value="HBO Max">HBO Max</option>
            <option value="YouTube Premium">YouTube Premium</option>
            <option value="Apple Music">Apple Music</option>
            <option value="Crunchyroll">Crunchyroll</option>
            <option value="Paramount+">Paramount+</option>
          </select>
          <button
            type="submit"
            className="px-6 py-3 bg-blue-600 text-white rounded-xl font-medium hover:bg-blue-700 transition-colors"
          >
            Buscar
          </button>
          {(searchTerm || appFilter) && (
            <button
              type="button"
              onClick={() => {
                setSearchTerm("");
                setAppFilter("");
                setCurrentPage(1);
              }}
              className="px-4 py-3 bg-slate-700 text-slate-300 rounded-xl font-medium hover:bg-slate-600 transition-colors"
            >
              Limpiar
            </button>
          )}
        </form>
      </div>

      {/* Mostrar errores */}
      {error && (
        <div className="bg-red-900/20 border border-red-800 text-red-400 px-4 py-3 rounded-xl flex justify-between items-start">
          <div className="flex-1 pr-4">{error}</div>
          <button
            onClick={() => setError(null)}
            className="text-red-400 hover:text-red-300 text-lg leading-none"
            title="Cerrar"
          >
            ×
          </button>
        </div>
      )}

      {/* Tabla de clientes */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-lg shadow-black/10">
        {loading ? (
          <div className="flex justify-center py-8">
            <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500"></div>
          </div>
        ) : !clientes || clientes.length === 0 ? (
          <div className="text-center py-8 text-slate-400">No se encontraron clientes</div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead>
                <tr className="border-b border-slate-800">
                  <th className="text-left px-4 py-3 text-sm font-medium text-slate-300">
                    Cliente
                  </th>
                  <th className="text-left px-4 py-3 text-sm font-medium text-slate-300">Apps</th>
                  <th className="text-left px-4 py-3 text-sm font-medium text-slate-300">
                    Teléfono
                  </th>
                  <th className="text-left px-4 py-3 text-sm font-medium text-slate-300">Estado</th>
                  <th className="text-left px-4 py-3 text-sm font-medium text-slate-300">
                    Suscripciones
                  </th>
                  <th className="text-left px-4 py-3 text-sm font-medium text-slate-300">
                    Acciones
                  </th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800">
                {clientes.map((cliente) => (
                  <tr key={cliente.id} className="hover:bg-slate-800 transition-colors">
                    <td className="px-4 py-3 text-sm font-medium text-slate-50">
                      {cliente.nombre}
                    </td>
                    <td className="px-4 py-3 text-sm text-slate-400">
                      {cliente.suscripciones && cliente.suscripciones.length > 0 ? (
                        <div className="flex gap-1 flex-wrap">
                          {cliente.suscripciones.slice(0, 2).map((sub, index) => (
                            <span
                              key={index}
                              className="inline-flex items-center px-2 py-0.5 rounded text-xs bg-blue-500/20 text-blue-400 border border-blue-500/30"
                            >
                              {sub.app_nombre?.toUpperCase()}
                            </span>
                          ))}
                          {cliente.suscripciones.length > 2 && (
                            <span className="text-xs text-slate-500">
                              +{cliente.suscripciones.length - 2} más
                            </span>
                          )}
                        </div>
                      ) : (
                        <span className="text-slate-500">Sin suscripciones</span>
                      )}
                    </td>
                    <td className="px-4 py-3 text-sm text-slate-400">{cliente.telefono || "-"}</td>
                    <td className="px-4 py-3">
                      <span
                        className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                          cliente.estado === "activo"
                            ? "bg-green-500/20 text-green-400 border border-green-500/30"
                            : "bg-yellow-500/20 text-yellow-400 border border-yellow-500/30"
                        }`}
                      >
                        {cliente.estado === "activo" ? "Activo" : "Inactivo"}
                      </span>
                    </td>
                    <td className="px-4 py-3 text-sm text-slate-400">
                      {cliente.suscripciones_activas || 0} activas
                    </td>
                    <td className="px-4 py-3">
                      <div className="flex gap-2">
                        <button
                          className="px-3 py-1 text-xs font-medium text-slate-300 bg-slate-800 border border-slate-700 rounded-lg hover:bg-slate-700 transition-colors"
                          onClick={() => handleViewSubscriptions(cliente)}
                        >
                          Ver Apps
                        </button>
                        <button
                          className="px-3 py-1 text-xs font-medium text-slate-300 bg-slate-800 border border-slate-700 rounded-lg hover:bg-slate-700 transition-colors"
                          onClick={() => handleEditClient(cliente)}
                        >
                          Editar
                        </button>
                        <button
                          className="px-3 py-1 text-xs font-medium text-red-400 hover:text-red-300 hover:bg-red-500/10 rounded-lg transition-colors"
                          onClick={() => setDeleteDialog({ show: true, clientId: cliente.id! })}
                        >
                          Eliminar
                        </button>
                      </div>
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

      {/* Dialog de confirmación para eliminar */}
      <ConfirmDialog
        isOpen={deleteDialog.show}
        title="Eliminar Cliente"
        message="¿Estás seguro de que deseas eliminar este cliente? Esta acción no se puede deshacer."
        type="danger"
        confirmText="Eliminar"
        cancelText="Cancelar"
        onConfirm={() => deleteDialog.clientId && handleDeleteClient(deleteDialog.clientId)}
        onCancel={() => setDeleteDialog({ show: false, clientId: null })}
      />

      {/* Modal de formulario de cliente */}
      <ClientFormModal
        isOpen={showClientForm}
        onClose={handleCloseClientForm}
        onSubmit={handleClientSubmit}
        cliente={selectedClient}
        loading={formLoading}
      />

      {/* Modal para ver suscripciones del cliente */}
      <ViewAppsModal
        isOpen={showAppsModal}
        onClose={() => setShowAppsModal(false)}
        cliente={selectedClient}
        suscripciones={clientSubscriptions}
      />
    </div>
  );
}

export default ClientesPage;
