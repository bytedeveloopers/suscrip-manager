// src/services/api.ts
import { config } from "../config/env";

interface ApiError {
  code: string;
  message: string;
}

export async function fetchJson<T>(endpoint: string, options: RequestInit = {}): Promise<T> {
  const url = `${config.apiBaseUrl}${endpoint}`;

  // 👇 leer token guardado por authService
  const token = localStorage.getItem("auth_token");

  const defaultHeaders: Record<string, string> = {
    "Content-Type": "application/json",
    ...((options.headers as Record<string, string>) || {}),
  };

  // 👇 si hay token, lo mandamos en Authorization
  if (token) {
    defaultHeaders["Authorization"] = `Bearer ${token}`;
  }

  const defaultOptions: RequestInit = {
    credentials: "include",
    headers: defaultHeaders,
    ...options,
  };

  try {
    const response = await fetch(url, defaultOptions);

    if (response.status === 204) {
      return undefined as T;
    }

    let data;
    try {
      data = await response.json();
    } catch (parseError) {
      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
      }
      return undefined as T;
    }

    if (!response.ok) {
      const error: ApiError = {
        code: data?.code || "UNKNOWN_ERROR",
        message: data?.error || data?.message || `Error ${response.status}`,
      };

      // si es 401 y no estamos en login
      if (response.status === 401 && !window.location.pathname.includes("/login")) {
        window.dispatchEvent(new CustomEvent("auth:unauthorized"));
      }

      throw error;
    }

    return data as T;
  } catch (error) {
    if (error && typeof error === "object" && "code" in error) {
      throw error;
    }

    throw {
      code: "NETWORK_ERROR",
      message: "Error de conexión. Verifica tu conexión a internet.",
    } as ApiError;
  }
}

export function apiGet<T>(endpoint: string): Promise<T> {
  return fetchJson<T>(endpoint, { method: "GET" });
}

export function apiPost<T>(endpoint: string, data?: unknown): Promise<T> {
  return fetchJson<T>(endpoint, {
    method: "POST",
    body: data ? JSON.stringify(data) : undefined,
  });
}

export function apiPatch<T>(endpoint: string, data?: unknown): Promise<T> {
  return fetchJson<T>(endpoint, {
    method: "PATCH",
    body: data ? JSON.stringify(data) : undefined,
  });
}

export function apiPut<T>(endpoint: string, data?: unknown): Promise<T> {
  return fetchJson<T>(endpoint, {
    method: "PUT",
    body: data ? JSON.stringify(data) : undefined,
  });
}

export function apiDelete<T>(endpoint: string): Promise<T> {
  return fetchJson<T>(endpoint, { method: "DELETE" });
}
