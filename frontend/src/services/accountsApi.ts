// API service para gestión de cuentas
import {
  AccountResponse,
  AccountsResponse,
  CreateAccountRequest,
  UpdateAccountRequest,
} from "../types/accounts";
import { apiDelete, apiGet, apiPatch, apiPost } from "./api";

class AccountsApiService {
  // GET /api/accounts - Obtener todas las cuentas del usuario
  async getAll(page: number = 1, limit: number = 20): Promise<AccountsResponse> {
    const response = await apiGet<any>(`/api/accounts?page=${page}&limit=${limit}`);

    // Normalizar la respuesta del backend
    // El backend puede devolver diferentes estructuras:
    // { accounts: [...] } o { data: [...] } o { items: [...] } o directamente [...]
    let accounts = [];

    if (Array.isArray(response)) {
      // Si la respuesta es directamente un array
      accounts = response;
    } else if (response && typeof response === "object") {
      // Si es un objeto, buscar el array en diferentes propiedades
      accounts = response.accounts || response.data || response.items || response.results || [];
    }

    // Asegurarse de que accounts sea siempre un array
    if (!Array.isArray(accounts)) {
      accounts = [];
    }

    // Normalizar información de paginación de manera segura
    const normalizedResponse: AccountsResponse = {
      accounts,
      total:
        response && typeof response === "object" && typeof response.total === "number"
          ? response.total
          : accounts.length,
      page:
        response && typeof response === "object" && typeof response.page === "number"
          ? response.page
          : page,
      limit:
        response && typeof response === "object" && typeof response.limit === "number"
          ? response.limit
          : limit,
    };

    return normalizedResponse;
  }

  // GET /api/accounts/:id - Obtener cuenta específica
  async getById(id: number): Promise<AccountResponse> {
    return apiGet<AccountResponse>(`/api/accounts/${id}`);
  }

  // POST /api/accounts - Crear nueva cuenta
  async create(accountData: CreateAccountRequest): Promise<AccountResponse> {
    return apiPost<AccountResponse>("/api/accounts", accountData);
  }

  // PATCH /api/accounts/:id - Actualizar cuenta
  async update(id: number, accountData: UpdateAccountRequest): Promise<AccountResponse> {
    return apiPatch<AccountResponse>(`/api/accounts/${id}`, accountData);
  }

  // DELETE /api/accounts/:id - Eliminar cuenta
  async delete(id: number): Promise<void> {
    return apiDelete<void>(`/api/accounts/${id}`);
  }
}

export const accountsApi = new AccountsApiService();
