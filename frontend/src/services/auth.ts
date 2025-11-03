// src/services/auth.ts
import { apiGet, apiPost } from "./api";

interface LoginCredentials {
  email: string;
  password: string;
}

interface User {
  id: number;
  email: string;
  name?: string;
}

interface BackendLoginResponse {
  // lo que realmente devuelve tu PHP
  user?: User;
  token?: string;
  code?: string;
  message?: string;
}

interface AuthResponse {
  user: User;
}

export const authService = {
  // POST /api/auth/login
  async login(credentials: LoginCredentials): Promise<AuthResponse> {
    const data = await apiPost<BackendLoginResponse>("/api/auth/login", credentials);

    // si el backend devolvió { user: {...} } → todo bien
    if (data && data.user) {
      // si quieres, guarda el token
      if (data.token) {
        localStorage.setItem("auth_token", data.token);
      }

      return { user: data.user };
    }

    // si vino sin user pero con code/message, lo tratamos como error
    throw {
      code: data.code || "INVALID_CREDENTIALS",
      message: data.message || "Credenciales inválidas",
    };
  },

  // POST /api/auth/logout
  async logout(): Promise<void> {
    await apiPost<void>("/api/auth/logout", {});
    localStorage.removeItem("auth_token");
  },

  // GET /api/auth/me
  async me(): Promise<AuthResponse> {
    return apiGet<AuthResponse>("/api/auth/me");
  },
};
