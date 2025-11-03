// src/components/settings/NotificationForm.tsx
import { Calendar, Mail, Smartphone } from "lucide-react";
import React, { useState } from "react";
import { NotificationSettings } from "../../services/settingsApi";

interface NotificationFormProps {
  settings: NotificationSettings;
  onSave: (settings: Partial<NotificationSettings>) => Promise<void>;
  loading?: boolean;
}

export const NotificationForm: React.FC<NotificationFormProps> = ({
  settings,
  onSave,
  loading = false,
}) => {
  const [formData, setFormData] = useState<NotificationSettings>(settings);
  const [saving, setSaving] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setSaving(true);
    try {
      await onSave(formData);
    } finally {
      setSaving(false);
    }
  };

  const handleToggle = (field: keyof NotificationSettings, value: boolean) => {
    setFormData((prev) => ({ ...prev, [field]: value }));
  };

  const handleChange = (field: keyof NotificationSettings, value: number) => {
    setFormData((prev) => ({ ...prev, [field]: value }));
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-6">
      {/* Notificaciones por Email */}
      <div className="space-y-4">
        <h4 className="font-medium text-slate-900 flex items-center">
          <Mail className="w-4 h-4 mr-2" />
          Notificaciones por Email
        </h4>

        <div className="space-y-3 ml-6">
          <label className="flex items-center justify-between">
            <div>
              <span className="text-sm font-medium text-slate-700">Pagos vencidos</span>
              <p className="text-xs text-slate-500">Recibir alertas cuando un pago está vencido</p>
            </div>
            <input
              type="checkbox"
              checked={formData.email_pagos_vencidos}
              onChange={(e) => handleToggle("email_pagos_vencidos", e.target.checked)}
              className="toggle"
            />
          </label>

          <label className="flex items-center justify-between">
            <div>
              <span className="text-sm font-medium text-slate-700">Recordatorios de pago</span>
              <p className="text-xs text-slate-500">Recordatorios antes del vencimiento</p>
            </div>
            <input
              type="checkbox"
              checked={formData.email_recordatorios}
              onChange={(e) => handleToggle("email_recordatorios", e.target.checked)}
              className="toggle"
            />
          </label>
        </div>
      </div>

      {/* Notificaciones Push */}
      <div className="space-y-4">
        <h4 className="font-medium text-slate-900 flex items-center">
          <Smartphone className="w-4 h-4 mr-2" />
          Notificaciones Push
        </h4>

        <div className="ml-6">
          <label className="flex items-center justify-between">
            <div>
              <span className="text-sm font-medium text-slate-700">
                Activar notificaciones push
              </span>
              <p className="text-xs text-slate-500">
                Notificaciones en tiempo real en tu dispositivo
              </p>
            </div>
            <input
              type="checkbox"
              checked={formData.push_notifications}
              onChange={(e) => handleToggle("push_notifications", e.target.checked)}
              className="toggle"
            />
          </label>
        </div>
      </div>

      {/* Configuración de recordatorios */}
      {formData.email_recordatorios && (
        <div className="space-y-4">
          <h4 className="font-medium text-slate-900 flex items-center">
            <Calendar className="w-4 h-4 mr-2" />
            Configuración de Recordatorios
          </h4>

          <div className="ml-6">
            <label className="block text-sm font-medium text-slate-700 mb-2">
              Días de anticipación para recordatorios
            </label>
            <div className="flex items-center gap-4">
              <input
                type="range"
                min="1"
                max="7"
                value={formData.recordatorio_dias_previos}
                onChange={(e) =>
                  handleChange("recordatorio_dias_previos", parseInt(e.target.value))
                }
                className="flex-1"
              />
              <span className="text-sm font-medium text-slate-700 min-w-0">
                {formData.recordatorio_dias_previos} día
                {formData.recordatorio_dias_previos > 1 ? "s" : ""}
              </span>
            </div>
            <p className="text-xs text-slate-500 mt-1">
              Se enviará un recordatorio {formData.recordatorio_dias_previos} día
              {formData.recordatorio_dias_previos > 1 ? "s" : ""} antes del vencimiento
            </p>
          </div>
        </div>
      )}

      {/* Vista previa */}
      <div className="bg-amber-50 p-4 rounded-lg">
        <h4 className="font-medium text-amber-900 mb-2">Resumen de configuración</h4>
        <div className="text-sm text-amber-700 space-y-1">
          <p>
            ✉️ Emails de pagos vencidos:{" "}
            {formData.email_pagos_vencidos ? "Activado" : "Desactivado"}
          </p>
          <p>
            ⏰ Recordatorios:{" "}
            {formData.email_recordatorios
              ? `Activado (${formData.recordatorio_dias_previos} días antes)`
              : "Desactivado"}
          </p>
          <p>📱 Push notifications: {formData.push_notifications ? "Activado" : "Desactivado"}</p>
        </div>
      </div>

      <div className="flex justify-end">
        <button type="submit" disabled={saving || loading} className="btn-primary">
          {saving ? "Guardando..." : "Guardar cambios"}
        </button>
      </div>
    </form>
  );
};
