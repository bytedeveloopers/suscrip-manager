// TODO: Punto de entrada principal de la aplicación React
// - Configurar React Router con rutas principales
// - Configurar contexto de autenticación
// - Inicializar estado global (si se usa)
// - Manejar carga inicial y redirecciones

import React from "react";
import ReactDOM from "react-dom/client";
import App from "./App.tsx";
import "./styles/animations.css";
import "./styles/tailwind.css";

ReactDOM.createRoot(document.getElementById("root")!).render(
  <React.StrictMode>
    <App />
  </React.StrictMode>
);
