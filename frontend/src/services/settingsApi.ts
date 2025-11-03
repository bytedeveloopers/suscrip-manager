// src/services/settingsApi.ts

export interface UserProfile {
  id: number;
  nombre: string;
  email: string;
  telefono?: string;
  empresa?: string;
  cargo?: string;
  avatar_url?: string;
}

export interface RegionalSettings {
  moneda: "GTQ" | "USD" | "EUR";
  zona_horaria: string;
  formato_fecha: "DD/MM/YYYY" | "MM/DD/YYYY" | "YYYY-MM-DD";
  idioma: "es" | "en";
}

export interface NotificationSettings {
  email_pagos_vencidos: boolean;
  email_recordatorios: boolean;
  push_notifications: boolean;
  recordatorio_dias_previos: number;
}

export interface SecuritySettings {
  two_factor_enabled: boolean;
  session_timeout: number; // en minutos
  password_last_changed: string;
}

export interface AppearanceSettings {
  tema: "claro" | "oscuro" | "sistema";
  color_primario: string;
  sidebar_collapsed: boolean;
}

export interface AppSettings {
  perfil: UserProfile;
  regional: RegionalSettings;
  notificaciones: NotificationSettings;
  seguridad: SecuritySettings;
  apariencia: AppearanceSettings;
}

// Mock de datos por defecto (mientras no hay backend)
const defaultSettings: AppSettings = {
  perfil: {
    id: 1,
    nombre: "Usuario Demo",
    email: "demo@example.com",
    telefono: "+502 1234-5678",
    empresa: "Mi Empresa",
    cargo: "Administrador",
  },
  regional: {
    moneda: "GTQ",
    zona_horaria: "America/Guatemala",
    formato_fecha: "DD/MM/YYYY",
    idioma: "es",
  },
  notificaciones: {
    email_pagos_vencidos: true,
    email_recordatorios: true,
    push_notifications: false,
    recordatorio_dias_previos: 3,
  },
  seguridad: {
    two_factor_enabled: false,
    session_timeout: 60,
    password_last_changed: "2025-10-01",
  },
  apariencia: {
    tema: "claro",
    color_primario: "#3B82F6",
    sidebar_collapsed: false,
  },
};

class SettingsApiService {
  private storageKey = "app_settings";

  // Obtener todas las configuraciones
  async getSettings(): Promise<AppSettings> {
    try {
      // Importar apiGet aquí para evitar dependencias circulares
      const { apiGet } = await import("./api");
      const response = await apiGet<AppSettings>("/api/settings");
      return response;
    } catch (error) {
      console.warn("Error loading settings from backend, using defaults:", error);
      return defaultSettings;
    }
  }

  // Actualizar perfil de usuario
  async updateProfile(profile: Partial<UserProfile>): Promise<UserProfile> {
    try {
      const { apiPut } = await import("./api");
      const response = await apiPut<{ message: string; data: UserProfile }>(
        "/api/settings/perfil",
        profile
      );

      // Obtener configuraciones actualizadas
      const updatedSettings = await this.getSettings();
      return updatedSettings.perfil;
    } catch (error) {
      console.error("Error updating profile:", error);
      throw new Error("No se pudo actualizar el perfil");
    }
  }

  // Actualizar configuración regional
  async updateRegionalSettings(regional: Partial<RegionalSettings>): Promise<RegionalSettings> {
    try {
      const { apiPut } = await import("./api");
      await apiPut("/api/settings/regional", regional);

      // Obtener configuraciones actualizadas
      const updatedSettings = await this.getSettings();
      return updatedSettings.regional;
    } catch (error) {
      console.error("Error updating regional settings:", error);
      throw new Error("No se pudo actualizar la configuración regional");
    }
  }

  // Actualizar configuración de notificaciones
  async updateNotificationSettings(
    notifications: Partial<NotificationSettings>
  ): Promise<NotificationSettings> {
    try {
      const { apiPut } = await import("./api");
      await apiPut("/api/settings/notificaciones", notifications);

      // Obtener configuraciones actualizadas
      const updatedSettings = await this.getSettings();
      return updatedSettings.notificaciones;
    } catch (error) {
      console.error("Error updating notification settings:", error);
      throw new Error("No se pudo actualizar la configuración de notificaciones");
    }
  }

  // Actualizar configuración de seguridad
  async updateSecuritySettings(security: Partial<SecuritySettings>): Promise<SecuritySettings> {
    try {
      const { apiPut } = await import("./api");
      await apiPut("/api/settings/seguridad", security);

      // Obtener configuraciones actualizadas
      const updatedSettings = await this.getSettings();
      return updatedSettings.seguridad;
    } catch (error) {
      console.error("Error updating security settings:", error);
      throw new Error("No se pudo actualizar la configuración de seguridad");
    }
  }

  // Actualizar configuración de apariencia
  async updateAppearanceSettings(
    appearance: Partial<AppearanceSettings>
  ): Promise<AppearanceSettings> {
    try {
      const { apiPut } = await import("./api");
      await apiPut("/api/settings/apariencia", appearance);

      // Obtener configuraciones actualizadas
      const updatedSettings = await this.getSettings();

      // Aplicar tema inmediatamente
      this.applyTheme(updatedSettings.apariencia.tema);

      return updatedSettings.apariencia;
    } catch (error) {
      console.error("Error updating appearance settings:", error);
      throw new Error("No se pudo actualizar la configuración de apariencia");
    }
  }

  // Cambiar contraseña
  async changePassword(currentPassword: string, newPassword: string): Promise<void> {
    try {
      const { apiPost } = await import("./api");
      await apiPost("/api/auth/change-password", {
        current_password: currentPassword,
        new_password: newPassword,
      });

      // Actualizar configuración de seguridad localmente
      await this.updateSecuritySettings({
        password_last_changed: new Date().toISOString(),
      });
    } catch (error) {
      console.error("Error changing password:", error);
      throw error;
    }
  }

  // Solicitar recuperación de contraseña
  async requestPasswordReset(email: string): Promise<void> {
    try {
      const { apiPost } = await import("./api");
      await apiPost("/api/auth/forgot-password", { email });
    } catch (error) {
      console.error("Error requesting password reset:", error);
      throw error;
    }
  }

  // Restablecer contraseña con token
  async resetPassword(token: string, newPassword: string): Promise<void> {
    try {
      const { apiPost } = await import("./api");
      await apiPost("/api/auth/reset-password", {
        token,
        new_password: newPassword,
      });
    } catch (error) {
      console.error("Error resetting password:", error);
      throw error;
    }
  }

  // Aplicar tema inmediatamente
  private applyTheme(tema: "claro" | "oscuro" | "sistema"): void {
    const html = document.documentElement;

    if (tema === "oscuro") {
      html.classList.add("dark");
    } else if (tema === "claro") {
      html.classList.remove("dark");
    } else {
      // Tema sistema - detectar preferencia del OS
      const prefersDark = window.matchMedia("(prefers-color-scheme: dark)").matches;
      if (prefersDark) {
        html.classList.add("dark");
      } else {
        html.classList.remove("dark");
      }
    }
  }

  // Resetear a configuraciones por defecto
  async resetToDefaults(): Promise<AppSettings> {
    try {
      localStorage.removeItem(this.storageKey);
      this.applyTheme(defaultSettings.apariencia.tema);
      return defaultSettings;
    } catch (error) {
      console.error("Error resetting settings:", error);
      throw new Error("No se pudo resetear la configuración");
    }
  }
}

export const settingsApi = new SettingsApiService();
