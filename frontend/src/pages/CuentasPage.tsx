import { AlertCircle, Filter, Plus, Search, TrendingDown, TrendingUp } from "lucide-react";
import { useEffect, useState } from "react";
import AccountCard from "../components/AccountCard";
import AccountFormModal from "../components/AccountFormModal";
import { useAuth } from "../hooks/useAuth.tsx";
import { accountsApi } from "../services/accountsApi";
import { AppAccount, CreateAccountRequest, UpdateAccountRequest } from "../types/accounts";

interface AccountsStats {
  totalAccounts: number;
  totalCost: number;
  totalCapacity: number;
  averageMargin: number;
}

function CuentasPage() {
  const { user } = useAuth();
  const [accounts, setAccounts] = useState<AppAccount[]>([]);
  const [stats, setStats] = useState<AccountsStats>({
    totalAccounts: 0,
    totalCost: 0,
    totalCapacity: 0,
    averageMargin: 0,
  });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [searchTerm, setSearchTerm] = useState("");
  const [filterApp, setFilterApp] = useState<string>("all");
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [editingAccount, setEditingAccount] = useState<AppAccount | null>(null);

  // Cargar cuentas al montar el componente
  useEffect(() => {
    loadAccounts();
  }, []);

  // Recalcular estadísticas cuando cambien las cuentas
  useEffect(() => {
    if (Array.isArray(accounts)) {
      calculateStats();
    }
  }, [accounts]);

  const loadAccounts = async () => {
    try {
      setLoading(true);
      setError(null);
      const response = await accountsApi.getAll();
      console.log("Accounts response:", response); // Debug log

      // El servicio ya normaliza la respuesta, garantizando que response.accounts existe
      const accountsArray = Array.isArray(response.accounts) ? response.accounts : [];
      console.log("Accounts array:", accountsArray); // Debug log

      setAccounts(accountsArray);
    } catch (err: any) {
      console.error("Error loading accounts:", err);
      setError(err.message || "Error al cargar cuentas");
      setAccounts([]); // Asegurar que accounts sea un array vacío en caso de error
    } finally {
      setLoading(false);
    }
  };

  const calculateStats = () => {
    if (accounts.length === 0) {
      setStats({ totalAccounts: 0, totalCost: 0, totalCapacity: 0, averageMargin: 0 });
      return;
    }

    const totalCost = accounts.reduce((sum, acc) => {
      const cost =
        typeof acc.costo_mensual === "number"
          ? acc.costo_mensual
          : parseFloat(acc.costo_mensual) || 0;
      return sum + cost;
    }, 0);

    const totalCapacity = accounts.reduce((sum, acc) => {
      const capacity =
        typeof acc.capacidad_usuarios === "number"
          ? acc.capacidad_usuarios
          : parseInt(acc.capacidad_usuarios) || 0;
      return sum + capacity;
    }, 0);

    setStats({
      totalAccounts: accounts.length,
      totalCost,
      totalCapacity,
      averageMargin: totalCost > 0 ? ((totalCost * 0.3) / totalCost) * 100 : 0, // 30% margen ejemplo
    });
  };

  const handleCreateAccount = async (accountData: Partial<AppAccount>) => {
    try {
      // Convertir a CreateAccountRequest (sin id, owner_id, etc.)
      const createData: CreateAccountRequest = {
        app_id: accountData.app_id!,
        correo: accountData.correo!,
        password_correo: accountData.password_correo,
        password_cuenta: accountData.password_cuenta!,
        terminacion_tarjeta: accountData.terminacion_tarjeta,
        apodo_tarjeta: accountData.apodo_tarjeta,
        capacidad_usuarios: accountData.capacidad_usuarios!,
        costo_mensual: accountData.costo_mensual!,
        precio_venta: accountData.precio_venta,
        ciclo_pago: accountData.ciclo_pago!,
        fecha_proximo_pago: accountData.fecha_proximo_pago!,
      };

      await accountsApi.create(createData);
      await loadAccounts();
      setIsModalOpen(false);
    } catch (err: any) {
      console.error("Error creating account:", err);
      throw err; // El modal manejará el error
    }
  };

  const handleUpdateAccount = async (id: number, accountData: Partial<AppAccount>) => {
    try {
      // Convertir a UpdateAccountRequest (solo campos actualizables)
      const updateData: UpdateAccountRequest = {
        correo: accountData.correo,
        password_correo: accountData.password_correo,
        password_cuenta: accountData.password_cuenta,
        terminacion_tarjeta: accountData.terminacion_tarjeta,
        apodo_tarjeta: accountData.apodo_tarjeta,
        capacidad_usuarios: accountData.capacidad_usuarios,
        costo_mensual: accountData.costo_mensual,
        precio_venta: accountData.precio_venta,
        ciclo_pago: accountData.ciclo_pago,
        fecha_proximo_pago: accountData.fecha_proximo_pago,
        activa: accountData.activa,
      };

      await accountsApi.update(id, updateData);
      await loadAccounts();
      setEditingAccount(null);
      setIsModalOpen(false);
    } catch (err: any) {
      console.error("Error updating account:", err);
      throw err; // El modal manejará el error
    }
  };

  const handleDeleteAccount = async (id: number) => {
    if (!confirm("¿Estás seguro de eliminar esta cuenta?")) return;

    try {
      await accountsApi.delete(id);
      await loadAccounts();
    } catch (err: any) {
      console.error("Error deleting account:", err);
      setError(err.message || "Error al eliminar cuenta");
    }
  };

  const openEditModal = (account: AppAccount) => {
    setEditingAccount(account);
    setIsModalOpen(true);
  };

  const openCreateModal = () => {
    setEditingAccount(null);
    setIsModalOpen(true);
  };

  const closeModal = () => {
    setEditingAccount(null);
    setIsModalOpen(false);
  };

  // Filtrar cuentas por búsqueda y app
  const filteredAccounts = accounts.filter((account) => {
    const matchesSearch =
      account.correo.toLowerCase().includes(searchTerm.toLowerCase()) ||
      account.app_id.toLowerCase().includes(searchTerm.toLowerCase());
    const matchesFilter = filterApp === "all" || account.app_id === filterApp;

    return matchesSearch && matchesFilter;
  });

  // Obtener apps únicas para el filtro
  const uniqueApps = Array.from(new Set(accounts.map((acc) => acc.app_id)));

  if (loading) {
    return (
      <div className="space-y-6">
        <h1 className="text-2xl font-bold text-slate-50">Mis Cuentas</h1>
        <div className="flex justify-center py-8">
          <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-500"></div>
        </div>
      </div>
    );
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex justify-between items-center">
        <h1 className="text-2xl font-bold text-slate-50">Mis Cuentas</h1>
        <button
          onClick={openCreateModal}
          className="px-4 py-2 bg-blue-600 text-white rounded-xl font-medium hover:bg-blue-700 transition-colors flex items-center gap-2"
        >
          <Plus size={20} />
          Agregar Cuenta
        </button>
      </div>

      {/* Error Alert */}
      {error && (
        <div className="bg-red-900/20 border border-red-800 rounded-xl p-4 flex items-center gap-2 text-red-400">
          <AlertCircle size={20} />
          {error}
          <button
            onClick={() => setError(null)}
            className="ml-auto text-red-400 hover:text-red-300"
          >
            ×
          </button>
        </div>
      )}

      {/* Stats Cards */}
      <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-lg shadow-black/10">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-slate-400">Total Cuentas</p>
              <p className="text-2xl font-bold text-slate-50">{stats.totalAccounts}</p>
            </div>
            <div className="bg-blue-500/20 p-3 rounded-xl">
              <TrendingUp className="h-6 w-6 text-blue-400" />
            </div>
          </div>
        </div>

        <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-lg shadow-black/10">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-slate-400">Costo Total</p>
              <p className="text-2xl font-bold text-slate-50">
                ${(stats.totalCost || 0).toFixed(2)}
              </p>
            </div>
            <div className="bg-red-500/20 p-3 rounded-xl">
              <TrendingDown className="h-6 w-6 text-red-400" />
            </div>
          </div>
        </div>

        <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-lg shadow-black/10">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-slate-400">Capacidad Total</p>
              <p className="text-2xl font-bold text-slate-50">
                {stats.totalCapacity || 0} usuarios
              </p>
            </div>
            <div className="bg-green-500/20 p-3 rounded-xl">
              <TrendingUp className="h-6 w-6 text-green-400" />
            </div>
          </div>
        </div>

        <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 shadow-lg shadow-black/10">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-slate-400">Margen Promedio</p>
              <p className="text-2xl font-bold text-slate-50">
                {(stats.averageMargin || 0).toFixed(1)}%
              </p>
            </div>
            <div className="bg-yellow-500/20 p-3 rounded-xl">
              <TrendingUp className="h-6 w-6 text-yellow-400" />
            </div>
          </div>
        </div>
      </div>

      {/* Filters */}
      <div className="flex flex-col sm:flex-row gap-4">
        <div className="flex-1 relative">
          <Search
            className="absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-400"
            size={20}
          />
          <input
            type="text"
            placeholder="Buscar por correo o app..."
            value={searchTerm}
            onChange={(e) => setSearchTerm(e.target.value)}
            className="pl-10 pr-4 py-3 w-full bg-slate-800 border border-slate-700 rounded-xl text-slate-50 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
          />
        </div>

        <div className="relative">
          <Filter
            className="absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-400"
            size={20}
          />
          <select
            value={filterApp}
            onChange={(e) => setFilterApp(e.target.value)}
            className="pl-10 pr-8 py-3 bg-slate-800 border border-slate-700 rounded-xl text-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 appearance-none"
          >
            <option value="all">Todas las apps</option>
            {uniqueApps.map((app) => (
              <option key={app} value={app}>
                {app.charAt(0).toUpperCase() + app.slice(1)}
              </option>
            ))}
          </select>
        </div>
      </div>

      {/* Accounts Grid */}
      {filteredAccounts.length === 0 ? (
        <div className="text-center py-12">
          <div className="text-slate-600 text-6xl mb-4">📱</div>
          <h3 className="text-lg font-medium text-slate-50 mb-2">
            {accounts.length === 0 ? "No tienes cuentas registradas" : "No se encontraron cuentas"}
          </h3>
          <p className="text-slate-400 mb-6">
            {accounts.length === 0
              ? "Comienza agregando tu primera cuenta de streaming"
              : "Intenta con otros filtros de búsqueda"}
          </p>
          {accounts.length === 0 && (
            <button
              onClick={openCreateModal}
              className="px-6 py-3 bg-blue-600 text-white rounded-xl font-medium hover:bg-blue-700 transition-colors"
            >
              Agregar Primera Cuenta
            </button>
          )}
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {filteredAccounts.map((account) => (
            <AccountCard
              key={account.id}
              account={account}
              onEdit={openEditModal}
              onDelete={handleDeleteAccount}
            />
          ))}
        </div>
      )}

      {/* Modal */}
      {isModalOpen && (
        <AccountFormModal
          account={editingAccount}
          isOpen={isModalOpen}
          onClose={closeModal}
          onSubmit={
            editingAccount
              ? (data) => handleUpdateAccount(editingAccount.id, data)
              : handleCreateAccount
          }
        />
      )}
    </div>
  );
}

export default CuentasPage;
