// src/components/settings/SecurityForm.tsx
import { Clock, Eye, EyeOff, Key, Shield } from "lucide-react";
import React, { useState } from "react";
import { SecuritySettings, settingsApi } from "../../services/settingsApi";

interface SecurityFormProps {
  settings: SecuritySettings;
  onSave: (settings: Partial<SecuritySettings>) => Promise<void>;
  loading?: boolean;
}

export const SecurityForm: React.FC<SecurityFormProps> = ({
  settings,
  onSave,
  loading = false,
}) => {
  const [formData, setFormData] = useState<SecuritySettings>(settings);
  const [saving, setSaving] = useState(false);
  const [showPasswordForm, setShowPasswordForm] = useState(false);
  const [passwordData, setPasswordData] = useState({
    currentPassword: "",
    newPassword: "",
    confirmPassword: "",
  });
  const [showPasswords, setShowPasswords] = useState({
    current: false,
    new: false,
    confirm: false,
  });

  const sessionTimeouts = [
    { value: 15, label: "15 minutos" },
    { value: 30, label: "30 minutos" },
    { value: 60, label: "1 hora" },
    { value: 120, label: "2 horas" },
    { value: 480, label: "8 horas" },
  ];

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setSaving(true);
    try {
      await onSave(formData);
    } finally {
      setSaving(false);
    }
  };

  const handlePasswordChange = async (e: React.FormEvent) => {
    e.preventDefault();

    if (passwordData.newPassword !== passwordData.confirmPassword) {
      alert("Las contraseñas no coinciden");
      return;
    }

    if (passwordData.newPassword.length < 6) {
      alert("La contraseña debe tener al menos 6 caracteres");
      return;
    }

    setSaving(true);
    try {
      await settingsApi.changePassword(passwordData.currentPassword, passwordData.newPassword);
      setPasswordData({ currentPassword: "", newPassword: "", confirmPassword: "" });
      setShowPasswordForm(false);
      alert("Contraseña cambiada exitosamente");
    } catch (error) {
      alert(error instanceof Error ? error.message : "Error al cambiar la contraseña");
    } finally {
      setSaving(false);
    }
  };

  const handleToggle = (field: keyof SecuritySettings, value: boolean) => {
    setFormData((prev) => ({ ...prev, [field]: value }));
  };

  const handleChange = (field: keyof SecuritySettings, value: any) => {
    setFormData((prev) => ({ ...prev, [field]: value }));
  };

  const togglePasswordVisibility = (field: keyof typeof showPasswords) => {
    setShowPasswords((prev) => ({ ...prev, [field]: !prev[field] }));
  };

  const daysSincePasswordChange = Math.floor(
    (new Date().getTime() - new Date(settings.password_last_changed).getTime()) /
      (1000 * 60 * 60 * 24)
  );

  return (
    <div className="space-y-6">
      {/* Configuración de seguridad */}
      <form onSubmit={handleSubmit} className="space-y-6">
        <div className="space-y-4">
          <h4 className="font-medium text-slate-900 flex items-center">
            <Shield className="w-4 h-4 mr-2" />
            Configuración de Seguridad
          </h4>

          <div className="ml-6 space-y-4">
            <label className="flex items-center justify-between">
              <div>
                <span className="text-sm font-medium text-slate-700">
                  Autenticación de dos factores
                </span>
                <p className="text-xs text-slate-500">Agregar una capa adicional de seguridad</p>
              </div>
              <input
                type="checkbox"
                checked={formData.two_factor_enabled}
                onChange={(e) => handleToggle("two_factor_enabled", e.target.checked)}
                className="toggle"
              />
            </label>

            <div>
              <label className="block text-sm font-medium text-slate-700 mb-2">
                <Clock className="w-4 h-4 inline mr-2" />
                Tiempo de sesión
              </label>
              <select
                value={formData.session_timeout}
                onChange={(e) => handleChange("session_timeout", parseInt(e.target.value))}
                className="input w-full max-w-xs"
              >
                {sessionTimeouts.map((timeout) => (
                  <option key={timeout.value} value={timeout.value}>
                    {timeout.label}
                  </option>
                ))}
              </select>
              <p className="text-xs text-slate-500 mt-1">
                Tu sesión se cerrará automáticamente después de este tiempo de inactividad
              </p>
            </div>
          </div>
        </div>

        <div className="flex justify-end">
          <button type="submit" disabled={saving || loading} className="btn-primary">
            {saving ? "Guardando..." : "Guardar cambios"}
          </button>
        </div>
      </form>

      {/* Cambio de contraseña */}
      <div className="border-t pt-6">
        <div className="flex items-center justify-between mb-4">
          <div>
            <h4 className="font-medium text-slate-900 flex items-center">
              <Key className="w-4 h-4 mr-2" />
              Cambiar Contraseña
            </h4>
            <p className="text-sm text-slate-500">
              Última vez cambiada: hace {daysSincePasswordChange} día
              {daysSincePasswordChange !== 1 ? "s" : ""}
            </p>
          </div>
          <button
            type="button"
            onClick={() => setShowPasswordForm(!showPasswordForm)}
            className="btn-secondary"
          >
            {showPasswordForm ? "Cancelar" : "Cambiar contraseña"}
          </button>
        </div>

        {showPasswordForm && (
          <form onSubmit={handlePasswordChange} className="space-y-4 bg-slate-50 p-4 rounded-lg">
            <div>
              <label className="block text-sm font-medium text-slate-700 mb-2">
                Contraseña actual
              </label>
              <div className="relative">
                <input
                  type={showPasswords.current ? "text" : "password"}
                  value={passwordData.currentPassword}
                  onChange={(e) =>
                    setPasswordData((prev) => ({ ...prev, currentPassword: e.target.value }))
                  }
                  className="input w-full pr-10"
                  required
                />
                <button
                  type="button"
                  onClick={() => togglePasswordVisibility("current")}
                  className="absolute right-3 top-1/2 transform -translate-y-1/2 text-slate-400"
                >
                  {showPasswords.current ? (
                    <EyeOff className="w-4 h-4" />
                  ) : (
                    <Eye className="w-4 h-4" />
                  )}
                </button>
              </div>
            </div>

            <div>
              <label className="block text-sm font-medium text-slate-700 mb-2">
                Nueva contraseña
              </label>
              <div className="relative">
                <input
                  type={showPasswords.new ? "text" : "password"}
                  value={passwordData.newPassword}
                  onChange={(e) =>
                    setPasswordData((prev) => ({ ...prev, newPassword: e.target.value }))
                  }
                  className="input w-full pr-10"
                  required
                  minLength={6}
                />
                <button
                  type="button"
                  onClick={() => togglePasswordVisibility("new")}
                  className="absolute right-3 top-1/2 transform -translate-y-1/2 text-slate-400"
                >
                  {showPasswords.new ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                </button>
              </div>
            </div>

            <div>
              <label className="block text-sm font-medium text-slate-700 mb-2">
                Confirmar nueva contraseña
              </label>
              <div className="relative">
                <input
                  type={showPasswords.confirm ? "text" : "password"}
                  value={passwordData.confirmPassword}
                  onChange={(e) =>
                    setPasswordData((prev) => ({ ...prev, confirmPassword: e.target.value }))
                  }
                  className="input w-full pr-10"
                  required
                />
                <button
                  type="button"
                  onClick={() => togglePasswordVisibility("confirm")}
                  className="absolute right-3 top-1/2 transform -translate-y-1/2 text-slate-400"
                >
                  {showPasswords.confirm ? (
                    <EyeOff className="w-4 h-4" />
                  ) : (
                    <Eye className="w-4 h-4" />
                  )}
                </button>
              </div>
            </div>

            <div className="flex justify-end">
              <button type="submit" disabled={saving} className="btn-primary">
                {saving ? "Cambiando..." : "Cambiar contraseña"}
              </button>
            </div>
          </form>
        )}
      </div>
    </div>
  );
};
