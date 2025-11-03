import { Bell, LogOut, User } from "lucide-react";
import { useLocation } from "react-router-dom";
import { useAuth } from "../hooks/useAuth";

function Topbar() {
  const location = useLocation();
  const { user, logout } = useAuth();

  const handleLogout = async () => {
    try {
      await logout();
    } catch (error) {
      console.error("Error al cerrar sesión:", error);
    }
  };

  const getPageTitle = () => {
    switch (location.pathname) {
      case "/":
        return "Dashboard";
      case "/clientes":
        return "Clientes";
      case "/cuentas":
        return "Cuentas";
      case "/cobros":
        return "Cobros";
      case "/reportes":
        return "Reportes";
      case "/ajustes":
        return "Ajustes";
      default:
        return "Gestor de Suscripciones";
    }
  };

  return (
    <header className="fixed top-0 left-0 right-0 z-30 bg-slate-950 border-b border-slate-800">
      <div className="px-4 sm:px-6 lg:px-8 lg:pl-72">
        <div className="flex justify-between h-16">
          {/* Título de página */}
          <div className="flex items-center">
            <h1 className="text-xl font-semibold text-slate-50">{getPageTitle()}</h1>
          </div>

          {/* Acciones del usuario */}
          <div className="flex items-center space-x-4">
            {/* Notificaciones */}
            <button className="p-2 rounded-xl text-slate-400 hover:text-slate-50 hover:bg-slate-800 transition-all duration-200">
              <Bell className="w-5 h-5" />
            </button>

            {/* Usuario */}
            <div className="flex items-center space-x-3">
              <div className="w-8 h-8 bg-slate-800 border border-slate-700 rounded-full flex items-center justify-center">
                <User className="w-4 h-4 text-slate-400" />
              </div>
              <span className="hidden sm:block text-sm font-medium text-slate-50">
                {user?.email || "Usuario"}
              </span>

              {/* Botón logout */}
              <button
                onClick={handleLogout}
                className="p-2 rounded-xl text-slate-400 hover:text-red-400 hover:bg-slate-800 transition-all duration-200"
                title="Cerrar sesión"
              >
                <LogOut className="w-4 h-4" />
              </button>
            </div>
          </div>
        </div>
      </div>
    </header>
  );
}

export default Topbar;
