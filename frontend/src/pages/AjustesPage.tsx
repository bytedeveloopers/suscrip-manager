import { ArrowLeft, Bell, Globe, Palette, RotateCcw, Shield, Smartphone, User } from "lucide-react";
import { useEffect, useState } from "react";
import { AppearanceForm } from "../components/settings/AppearanceForm";
import { NotificationForm } from "../components/settings/NotificationForm";
import { ProfileForm } from "../components/settings/ProfileForm";
import { RegionalForm } from "../components/settings/RegionalForm";
import { SecurityForm } from "../components/settings/SecurityForm";
import {
  AppearanceSettings,
  AppSettings,
  NotificationSettings,
  RegionalSettings,
  SecuritySettings,
  settingsApi,
  UserProfile,
} from "../services/settingsApi";

type SettingSection =
  | "perfil"
  | "regional"
  | "notificaciones"
  | "seguridad"
  | "apariencia"
  | "movil";

function AjustesPage() {
  const [settings, setSettings] = useState<AppSettings | null>(null);
  const [loading, setLoading] = useState(true);
  const [activeSection, setActiveSection] = useState<SettingSection | null>(null);
  const [error, setError] = useState<string | null>(null);

  const settingSections = [
    {
      id: "perfil" as SettingSection,
      title: "Perfil del Usuario",
      icon: User,
      description: "Información personal y de contacto",
      status: "Activo",
      statusColor: "bg-emerald-500/10 text-emerald-300",
    },
    {
      id: "regional" as SettingSection,
      title: "Configuración Regional",
      icon: Globe,
      description: "Moneda, zona horaria y formato de fecha",
      status: "Activo",
      statusColor: "bg-emerald-500/10 text-emerald-300",
    },
    {
      id: "notificaciones" as SettingSection,
      title: "Notificaciones",
      icon: Bell,
      description: "Recordatorios de pagos y alertas del sistema",
      status: "Activo",
      statusColor: "bg-emerald-500/10 text-emerald-300",
    },
    {
      id: "seguridad" as SettingSection,
      title: "Seguridad",
      icon: Shield,
      description: "Contraseña y autenticación de dos factores",
      status: "Activo",
      statusColor: "bg-emerald-500/10 text-emerald-300",
    },
    {
      id: "apariencia" as SettingSection,
      title: "Apariencia",
      icon: Palette,
      description: "Tema oscuro/claro y personalización",
      status: "Activo",
      statusColor: "bg-emerald-500/10 text-emerald-300",
    },
    {
      id: "movil" as SettingSection,
      title: "Aplicación Móvil",
      icon: Smartphone,
      description: "Sincronización y notificaciones push",
      status: "Próximamente",
      statusColor: "bg-amber-500/10 text-amber-300",
    },
  ];

  // Cargar configuraciones al montar el componente
  useEffect(() => {
    loadSettings();
  }, []);

  const loadSettings = async () => {
    try {
      setLoading(true);
      setError(null);
      const data = await settingsApi.getSettings();
      setSettings(data);
    } catch (err) {
      setError("Error al cargar las configuraciones");
      console.error(err);
    } finally {
      setLoading(false);
    }
  };

  const handleProfileSave = async (profileData: Partial<UserProfile>) => {
    try {
      const updatedProfile = await settingsApi.updateProfile(profileData);
      if (settings) {
        setSettings({ ...settings, perfil: updatedProfile });
      }
      alert("Perfil actualizado exitosamente");
    } catch (error) {
      alert(error instanceof Error ? error.message : "Error al actualizar el perfil");
    }
  };

  const handleRegionalSave = async (regionalData: Partial<RegionalSettings>) => {
    try {
      const updatedRegional = await settingsApi.updateRegionalSettings(regionalData);
      if (settings) {
        setSettings({ ...settings, regional: updatedRegional });
      }
      alert("Configuración regional actualizada exitosamente");
    } catch (error) {
      alert(
        error instanceof Error ? error.message : "Error al actualizar la configuración regional"
      );
    }
  };

  const handleNotificationSave = async (notificationData: Partial<NotificationSettings>) => {
    try {
      const updatedNotifications = await settingsApi.updateNotificationSettings(notificationData);
      if (settings) {
        setSettings({ ...settings, notificaciones: updatedNotifications });
      }
      alert("Configuración de notificaciones actualizada exitosamente");
    } catch (error) {
      alert(error instanceof Error ? error.message : "Error al actualizar las notificaciones");
    }
  };

  const handleSecuritySave = async (securityData: Partial<SecuritySettings>) => {
    try {
      const updatedSecurity = await settingsApi.updateSecuritySettings(securityData);
      if (settings) {
        setSettings({ ...settings, seguridad: updatedSecurity });
      }
      alert("Configuración de seguridad actualizada exitosamente");
    } catch (error) {
      alert(error instanceof Error ? error.message : "Error al actualizar la seguridad");
    }
  };

  const handleAppearanceSave = async (appearanceData: Partial<AppearanceSettings>) => {
    try {
      const updatedAppearance = await settingsApi.updateAppearanceSettings(appearanceData);
      if (settings) {
        setSettings({ ...settings, apariencia: updatedAppearance });
      }
      alert("Configuración de apariencia actualizada exitosamente");
    } catch (error) {
      alert(error instanceof Error ? error.message : "Error al actualizar la apariencia");
    }
  };

  const handleResetSettings = async () => {
    if (
      confirm(
        "¿Estás seguro de que quieres resetear todas las configuraciones a los valores por defecto?"
      )
    ) {
      try {
        const defaultSettings = await settingsApi.resetToDefaults();
        setSettings(defaultSettings);
        alert("Configuraciones reseteadas exitosamente");
      } catch (error) {
        alert("Error al resetear las configuraciones");
      }
    }
  };

  const renderActiveSection = () => {
    if (!settings || !activeSection) return null;

    switch (activeSection) {
      case "perfil":
        return (
          <ProfileForm profile={settings.perfil} onSave={handleProfileSave} loading={loading} />
        );
      case "regional":
        return (
          <RegionalForm
            settings={settings.regional}
            onSave={handleRegionalSave}
            loading={loading}
          />
        );
      case "notificaciones":
        return (
          <NotificationForm
            settings={settings.notificaciones}
            onSave={handleNotificationSave}
            loading={loading}
          />
        );
      case "seguridad":
        return (
          <SecurityForm
            settings={settings.seguridad}
            onSave={handleSecuritySave}
            loading={loading}
          />
        );
      case "apariencia":
        return (
          <AppearanceForm
            settings={settings.apariencia}
            onSave={handleAppearanceSave}
            loading={loading}
          />
        );
      case "movil":
        return (
          <div className="text-center py-8">
            <Smartphone className="w-16 h-16 text-slate-300 mx-auto mb-4" />
            <h3 className="text-lg font-medium text-slate-900 mb-2">Aplicación Móvil</h3>
            <p className="text-slate-600 mb-4">
              La configuración de la aplicación móvil estará disponible en una próxima
              actualización.
            </p>
            <div className="bg-sky-50 p-4 rounded-lg text-sm text-sky-700">
              <p className="font-medium mb-2">Próximamente:</p>
              <ul className="text-left space-y-1">
                <li>• Sincronización automática</li>
                <li>• Notificaciones push</li>
                <li>• Modo offline</li>
                <li>• Biometría para acceso rápido</li>
              </ul>
            </div>
          </div>
        );
      default:
        return null;
    }
  };

  if (loading) {
    return (
      <div className="min-h-screen bg-slate-950 px-4 py-6 md:px-6 lg:px-8">
        <div className="flex items-center justify-center h-64">
          <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-slate-400"></div>
        </div>
      </div>
    );
  }

  if (error) {
    return (
      <div className="min-h-screen bg-slate-950 px-4 py-6 md:px-6 lg:px-8">
        <div className="rounded-xl border border-red-800 bg-red-950/40 text-red-300 px-6 py-4">
          <p>{error}</p>
          <button onClick={loadSettings} className="mt-2 text-sm underline hover:text-red-200">
            Reintentar
          </button>
        </div>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-slate-950 px-4 py-6 md:px-6 lg:px-8">
      <div className="mx-auto max-w-7xl space-y-8">
        {/* Header con navegación */}
        <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div className="flex items-center gap-4">
            {activeSection && (
              <button
                onClick={() => setActiveSection(null)}
                className="inline-flex items-center gap-2 rounded-lg border border-slate-700 bg-slate-800/60 px-4 py-2 text-sm font-medium text-slate-200 hover:border-slate-600 hover:bg-slate-800 transition-all"
              >
                <ArrowLeft className="w-4 h-4" />
                Volver
              </button>
            )}
            <div>
              <h1 className="text-2xl font-semibold text-slate-50">
                {activeSection
                  ? settingSections.find((s) => s.id === activeSection)?.title
                  : "Ajustes"}
              </h1>
              <p className="text-sm text-slate-400 mt-1">
                {activeSection
                  ? settingSections.find((s) => s.id === activeSection)?.description
                  : "Configura tu cuenta y preferencias del sistema"}
              </p>
            </div>
          </div>

          {!activeSection && (
            <button
              onClick={handleResetSettings}
              className="inline-flex items-center gap-2 rounded-lg border border-slate-700 bg-slate-800/60 px-4 py-2 text-sm font-medium text-slate-200 hover:border-slate-600 hover:bg-slate-800 transition-all"
            >
              <RotateCcw className="w-4 h-4" />
              Resetear todo
            </button>
          )}
        </div>

        {activeSection ? (
          /* Mostrar formulario de la sección activa */
          <div className="rounded-xl border border-slate-800 bg-slate-900/60 p-6 shadow-xl">
            {renderActiveSection()}
          </div>
        ) : (
          /* Grid de secciones de configuración */
          <>
            <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
              {settingSections.map((section) => {
                const Icon = section.icon;

                return (
                  <div
                    key={section.id}
                    onClick={() => setActiveSection(section.id)}
                    className="flex items-start gap-4 rounded-xl border border-slate-800 bg-slate-900/60 p-5 hover:border-slate-500 hover:bg-slate-900 transition-all cursor-pointer group shadow-lg"
                  >
                    <div className="flex h-11 w-11 items-center justify-center rounded-full bg-slate-800 text-slate-100 group-hover:scale-105 transition-transform">
                      <Icon className="w-5 h-5" />
                    </div>
                    <div className="flex-1 min-w-0">
                      <div className="flex items-center justify-between mb-2">
                        <h3 className="font-medium text-slate-100 group-hover:text-white transition-colors">
                          {section.title}
                        </h3>
                        <span
                          className={`inline-flex rounded-full px-2 py-0.5 text-xs font-medium ${section.statusColor}`}
                        >
                          {section.status}
                        </span>
                      </div>
                      <p className="text-sm text-slate-400 leading-relaxed">
                        {section.description}
                      </p>
                    </div>
                  </div>
                );
              })}
            </div>

            {/* Información actual */}
            {settings && (
              <div className="rounded-xl border border-slate-800 bg-slate-900/40 p-5 space-y-4">
                <div className="flex items-center gap-3 mb-4">
                  <div className="flex h-8 w-8 items-center justify-center rounded-full bg-slate-800 text-slate-100">
                    <span className="text-xs">ℹ️</span>
                  </div>
                  <h3 className="font-medium text-slate-100">Configuración Actual</h3>
                </div>
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                  <div className="rounded-lg bg-slate-900/40 border border-slate-800 p-3">
                    <p className="text-xs text-slate-500 mb-1">Moneda</p>
                    <p className="text-sm font-medium text-slate-100">
                      {settings.regional.moneda} (
                      {settings.regional.moneda === "GTQ"
                        ? "Quetzal"
                        : settings.regional.moneda === "USD"
                        ? "Dólar"
                        : "Euro"}
                      )
                    </p>
                  </div>
                  <div className="rounded-lg bg-slate-900/40 border border-slate-800 p-3">
                    <p className="text-xs text-slate-500 mb-1">Zona horaria</p>
                    <p className="text-sm font-medium text-slate-100">
                      {settings.regional.zona_horaria}
                    </p>
                  </div>
                  <div className="rounded-lg bg-slate-900/40 border border-slate-800 p-3">
                    <p className="text-xs text-slate-500 mb-1">Tema</p>
                    <p className="text-sm font-medium text-slate-100">
                      {settings.apariencia.tema === "claro"
                        ? "Claro"
                        : settings.apariencia.tema === "oscuro"
                        ? "Oscuro"
                        : "Automático"}
                    </p>
                  </div>
                  <div className="rounded-lg bg-slate-900/40 border border-slate-800 p-3">
                    <p className="text-xs text-slate-500 mb-1">Notificaciones</p>
                    <p className="text-sm font-medium text-slate-100">
                      {settings.notificaciones.email_recordatorios ? "Activadas" : "Desactivadas"}
                    </p>
                  </div>
                </div>
              </div>
            )}
          </>
        )}
      </div>
    </div>
  );
}

export default AjustesPage;
