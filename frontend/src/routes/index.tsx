// PAR 0: Rutas con guard de autenticación según contrato
import { Navigate, Route, Routes as RouterRoutes } from "react-router-dom";
import { useAuth } from "../hooks/useAuth";

// Importar páginas
import AjustesPage from "../pages/AjustesPage";
import ClientesPage from "../pages/ClientesPage";
import CobrosPage from "../pages/CobrosPage";
import CuentasPage from "../pages/CuentasPage";
import DashboardPage from "../pages/DashboardPage";
import LoginPage from "../pages/LoginPage";
import NotificationsPage from "../pages/NotificationsPage";
import ReportesPage from "../pages/ReportesPage";

// Importar componentes del layout
import Sidebar from "../components/Sidebar";
import Topbar from "../components/Topbar";

// Layout con sidebar y topbar
function AuthLayout({ children }: { children: React.ReactNode }) {
  return (
    <div className="min-h-screen bg-slate-950">
      {/* Sidebar */}
      <Sidebar />

      {/* Topbar (fixed) */}
      <Topbar />

      {/* Contenido de la página. Add padding for fixed sidebar and header */}
      <main className="px-4 sm:px-6 lg:px-8 pt-16 pb-8 lg:pl-64">{children}</main>
    </div>
  );
}

export function Routes() {
  const { user, isLoading } = useAuth();
  const isAuthenticated = !!user;

  // Estado loading inicial mientras verifica sesión
  if (isLoading) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-950">
        <div className="text-center">
          <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500 mx-auto"></div>
          <div className="mt-2 text-sm text-slate-400">Verificando sesión...</div>
        </div>
      </div>
    );
  }

  return (
    <RouterRoutes>
      {/* Ruta pública - solo si no está autenticado */}
      <Route
        path="/login"
        element={!isAuthenticated ? <LoginPage /> : <Navigate to="/" replace />}
      />

      {/* Rutas protegidas - guard de autenticación PAR 0 */}
      {isAuthenticated ? (
        <>
          <Route
            path="/"
            element={
              <AuthLayout>
                <DashboardPage />
              </AuthLayout>
            }
          />
          <Route
            path="/clientes"
            element={
              <AuthLayout>
                <ClientesPage />
              </AuthLayout>
            }
          />
          <Route
            path="/cuentas"
            element={
              <AuthLayout>
                <CuentasPage />
              </AuthLayout>
            }
          />
          <Route
            path="/cobros"
            element={
              <AuthLayout>
                <CobrosPage />
              </AuthLayout>
            }
          />
          <Route
            path="/notificaciones"
            element={
              <AuthLayout>
                <NotificationsPage />
              </AuthLayout>
            }
          />
          <Route
            path="/reportes"
            element={
              <AuthLayout>
                <ReportesPage />
              </AuthLayout>
            }
          />
          <Route
            path="/ajustes"
            element={
              <AuthLayout>
                <AjustesPage />
              </AuthLayout>
            }
          />
        </>
      ) : (
        <Route path="*" element={<Navigate to="/login" replace />} />
      )}

      {/* Catch-all */}
      <Route path="*" element={<Navigate to={isAuthenticated ? "/" : "/login"} replace />} />
    </RouterRoutes>
  );
}
