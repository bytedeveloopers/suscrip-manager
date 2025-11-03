// PAR 0: Hook de autenticación según contrato
import { createContext, useContext, useState, useEffect } from "react";
import { authService } from "../services/auth";

interface User {
  id: number;
  email: string;
}

interface AuthContextType {
  user: User | null;
  isAuthenticated: boolean;
  isLoading: boolean;
  login: (credentials: { email: string; password: string }) => Promise<void>;
  logout: () => Promise<void>;
  checkAuth: () => Promise<void>;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [isLoading, setIsLoading] = useState(true);

  // Implementar funciones según contrato PAR 0
  const login = async (credentials: { email: string; password: string }) => {
    try {
      const response = await authService.login(credentials);
      setUser(response.user);
    } catch (error: any) {
      throw error; // Re-throw para manejo en LoginPage
    }
  };

  const logout = async () => {
    try {
      await authService.logout();
    } catch (error) {
      // Ignorar errores de logout
    } finally {
      setUser(null);
    }
  };

  const checkAuth = async () => {
    try {
      const response = await authService.me();
      setUser(response.user);
    } catch (error) {
      // No autenticado - estado normal
      setUser(null);
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    checkAuth();
  }, []);

  const value = {
    user,
    isAuthenticated: !!user,
    isLoading,
    login,
    logout,
    checkAuth,
  };

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const context = useContext(AuthContext);
  if (context === undefined) {
    throw new Error("useAuth debe usarse dentro de AuthProvider");
  }
  return context;
}
