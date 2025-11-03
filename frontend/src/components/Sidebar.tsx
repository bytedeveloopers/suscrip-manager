import {
  BarChart3,
  Bell,
  CreditCard,
  LayoutDashboard,
  LogOut,
  Menu,
  Settings,
  Users,
  Wallet,
  X,
} from "lucide-react";
import { useState } from "react";
import { Link, useLocation } from "react-router-dom";
import { NotificationDropdown } from "./NotificationDropdown";

function Sidebar() {
  const location = useLocation();
  const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false);

  const navigation = [
    { name: "Dashboard", href: "/", icon: LayoutDashboard },
    { name: "Clientes", href: "/clientes", icon: Users },
    { name: "Cuentas", href: "/cuentas", icon: CreditCard },
    { name: "Cobros", href: "/cobros", icon: Wallet },
    { name: "Notificaciones", href: "/notificaciones", icon: Bell },
    { name: "Reportes", href: "/reportes", icon: BarChart3 },
    { name: "Ajustes", href: "/ajustes", icon: Settings },
  ];

  const isActive = (href: string) => {
    if (href === "/") return location.pathname === "/";
    return location.pathname.startsWith(href);
  };

  return (
    <>
      {/* Mobile menu button */}
      <div className="lg:hidden">
        <div className="fixed top-0 left-0 right-0 z-40 bg-slate-950 border-b border-slate-800 px-4 py-3">
          <div className="flex items-center justify-between">
            <h1 className="text-lg font-semibold text-slate-50">Suscripciones</h1>
            <div className="flex items-center space-x-2">
              <NotificationDropdown className="lg:hidden" />
              <button
                onClick={() => setIsMobileMenuOpen(!isMobileMenuOpen)}
                className="p-2 rounded-md text-slate-400 hover:text-slate-50 hover:bg-slate-800 transition-all duration-200"
              >
                {isMobileMenuOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
              </button>
            </div>
          </div>
        </div>
      </div>

      {/* Mobile menu overlay */}
      {isMobileMenuOpen && <div className="fixed inset-0 z-30 bg-black bg-opacity-75 lg:hidden" />}

      {/* Sidebar */}
      <aside
        className={`
        fixed inset-y-0 left-0 z-20 w-64 bg-slate-950 border-r border-slate-800 transform transition-transform duration-300 ease-in-out lg:translate-x-0
        ${isMobileMenuOpen ? "translate-x-0" : "-translate-x-full"}
      `}
      >
        <div className="flex flex-col h-full">
          {/* Logo y Notificaciones - Hidden on mobile since it's in the top bar */}
          <div className="hidden lg:flex lg:items-center lg:justify-between px-6 py-4 border-b border-slate-800">
            <h1 className="text-lg font-semibold text-slate-50">Suscripciones</h1>
            <NotificationDropdown />
          </div>

          {/* Navigation */}
          <nav className="flex-1 px-4 py-4 space-y-2 mt-12 lg:mt-0">
            {navigation.map((item, index) => {
              const Icon = item.icon;
              const active = isActive(item.href);

              return (
                <Link
                  key={item.name}
                  to={item.href}
                  onClick={() => setIsMobileMenuOpen(false)}
                  className={`
                    flex items-center px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-300 hover:scale-105 active:scale-95 animate-in slide-in-from-left-4 fade-in-0
                    ${
                      active
                        ? "bg-blue-600 text-white shadow-lg shadow-blue-600/20 hover:bg-blue-500"
                        : "text-slate-400 hover:text-slate-50 hover:bg-slate-800 hover:shadow-md"
                    }
                  `}
                  style={{ animationDelay: `${index * 100}ms` }}
                >
                  <Icon
                    className={`w-5 h-5 mr-3 transition-transform duration-300 ${
                      active ? "scale-110" : "hover:scale-110 hover:rotate-12"
                    }`}
                  />
                  {item.name}
                </Link>
              );
            })}
          </nav>

          {/* Logout */}
          <div
            className="px-4 py-4 border-t border-slate-800 animate-in slide-in-from-bottom-4 duration-700"
            style={{ animationDelay: "800ms" }}
          >
            <button className="flex items-center w-full px-3 py-2.5 rounded-xl text-sm font-medium text-slate-400 hover:text-red-400 hover:bg-red-900/20 transition-all duration-300 hover:scale-105 active:scale-95 group">
              <LogOut className="w-5 h-5 mr-3 transition-transform duration-300 group-hover:scale-110 group-hover:-rotate-12" />
              Cerrar Sesión
            </button>
          </div>
        </div>
      </aside>
    </>
  );
}

export default Sidebar;
