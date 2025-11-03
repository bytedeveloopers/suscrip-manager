// TODO: Componente raíz de la aplicación
// - Configurar BrowserRouter para SPA
// - Layout principal con Sidebar + Topbar
// - Contexto de autenticación
// - Rutas protegidas vs. públicas
// - Manejo de estado de carga y errores

import { BrowserRouter as Router } from "react-router-dom";
import { AuthProvider } from "./hooks/useAuth";
import { Routes } from "./routes";

function App() {
  return (
    <Router>
      <AuthProvider>
        <div className="min-h-screen bg-slate-950">
          <Routes />
        </div>
      </AuthProvider>
    </Router>
  );
}

export default App;
