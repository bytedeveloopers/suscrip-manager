// src/components/settings/AppearanceForm.tsx
import { Monitor, Moon, Palette, Sidebar, Sun } from "lucide-react";
import React, { useState } from "react";
import { AppearanceSettings } from "../../services/settingsApi";

interface AppearanceFormProps {
  settings: AppearanceSettings;
  onSave: (settings: Partial<AppearanceSettings>) => Promise<void>;
  loading?: boolean;
}

export const AppearanceForm: React.FC<AppearanceFormProps> = ({
  settings,
  onSave,
  loading = false,
}) => {
  const [formData, setFormData] = useState<AppearanceSettings>(settings);
  const [saving, setSaving] = useState(false);

  const temas = [
    { value: "claro", label: "Tema claro", icon: Sun, description: "Interfaz con colores claros" },
    {
      value: "oscuro",
      label: "Tema oscuro",
      icon: Moon,
      description: "Interfaz con colores oscuros",
    },
    {
      value: "sistema",
      label: "Seguir sistema",
      icon: Monitor,
      description: "Usar preferencia del sistema operativo",
    },
  ];

  const coloresPrimarios = [
    { value: "#3B82F6", label: "Azul", color: "bg-blue-500" },
    { value: "#10B981", label: "Verde", color: "bg-emerald-500" },
    { value: "#8B5CF6", label: "Púrpura", color: "bg-violet-500" },
    { value: "#F59E0B", label: "Ámbar", color: "bg-amber-500" },
    { value: "#EF4444", label: "Rojo", color: "bg-red-500" },
    { value: "#06B6D4", label: "Cian", color: "bg-cyan-500" },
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

  const handleChange = (field: keyof AppearanceSettings, value: any) => {
    setFormData((prev) => ({ ...prev, [field]: value }));
  };

  const handleToggle = (field: keyof AppearanceSettings, value: boolean) => {
    setFormData((prev) => ({ ...prev, [field]: value }));
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-6">
      {/* Tema */}
      <div className="space-y-4">
        <h4 className="font-medium text-slate-900 flex items-center">
          <Palette className="w-4 h-4 mr-2" />
          Tema de la aplicación
        </h4>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          {temas.map((tema) => {
            const Icon = tema.icon;
            const isSelected = formData.tema === tema.value;

            return (
              <label
                key={tema.value}
                className={`relative cursor-pointer rounded-lg border-2 p-4 transition-colors ${
                  isSelected
                    ? "border-blue-500 bg-blue-50"
                    : "border-slate-200 hover:border-slate-300 hover:bg-slate-50"
                }`}
              >
                <input
                  type="radio"
                  name="tema"
                  value={tema.value}
                  checked={isSelected}
                  onChange={(e) => handleChange("tema", e.target.value as any)}
                  className="sr-only"
                />
                <div className="flex items-center gap-3">
                  <Icon className={`w-5 h-5 ${isSelected ? "text-blue-600" : "text-slate-400"}`} />
                  <div>
                    <div
                      className={`font-medium ${isSelected ? "text-blue-900" : "text-slate-900"}`}
                    >
                      {tema.label}
                    </div>
                    <div className={`text-sm ${isSelected ? "text-blue-700" : "text-slate-500"}`}>
                      {tema.description}
                    </div>
                  </div>
                </div>
              </label>
            );
          })}
        </div>
      </div>

      {/* Color primario */}
      <div className="space-y-4">
        <h4 className="font-medium text-slate-900">Color primario</h4>

        <div className="grid grid-cols-3 md:grid-cols-6 gap-3">
          {coloresPrimarios.map((color) => (
            <label key={color.value} className="cursor-pointer">
              <input
                type="radio"
                name="color_primario"
                value={color.value}
                checked={formData.color_primario === color.value}
                onChange={(e) => handleChange("color_primario", e.target.value)}
                className="sr-only"
              />
              <div
                className={`
                relative w-12 h-12 rounded-lg ${color.color}
                ${
                  formData.color_primario === color.value
                    ? "ring-2 ring-offset-2 ring-slate-400 scale-110"
                    : "hover:scale-105"
                }
                transition-transform flex items-center justify-center
              `}
              >
                {formData.color_primario === color.value && (
                  <div className="w-3 h-3 bg-white rounded-full"></div>
                )}
              </div>
              <p className="text-xs text-slate-600 text-center mt-1">{color.label}</p>
            </label>
          ))}
        </div>
      </div>

      {/* Opciones de interfaz */}
      <div className="space-y-4">
        <h4 className="font-medium text-slate-900 flex items-center">
          <Sidebar className="w-4 h-4 mr-2" />
          Opciones de interfaz
        </h4>

        <div className="ml-6">
          <label className="flex items-center justify-between">
            <div>
              <span className="text-sm font-medium text-slate-700">
                Sidebar contraído por defecto
              </span>
              <p className="text-xs text-slate-500">
                La barra lateral se mostrará contraída al cargar la página
              </p>
            </div>
            <input
              type="checkbox"
              checked={formData.sidebar_collapsed}
              onChange={(e) => handleToggle("sidebar_collapsed", e.target.checked)}
              className="toggle"
            />
          </label>
        </div>
      </div>

      {/* Vista previa */}
      <div className="bg-slate-50 p-4 rounded-lg">
        <h4 className="font-medium text-slate-900 mb-3">Vista previa</h4>

        <div className="flex items-center gap-4 mb-3">
          <div
            className="w-8 h-8 rounded-lg flex items-center justify-center text-white"
            style={{ backgroundColor: formData.color_primario }}
          >
            <Palette className="w-4 h-4" />
          </div>
          <div>
            <p className="text-sm font-medium text-slate-700">Color primario seleccionado</p>
            <p className="text-xs text-slate-500">{formData.color_primario}</p>
          </div>
        </div>

        <div className="text-sm text-slate-600 space-y-1">
          <p>🎨 Tema: {temas.find((t) => t.value === formData.tema)?.label}</p>
          <p>
            📐 Sidebar:{" "}
            {formData.sidebar_collapsed ? "Contraído por defecto" : "Expandido por defecto"}
          </p>
        </div>
      </div>

      <div className="flex justify-end">
        <button type="submit" disabled={saving || loading} className="btn-primary">
          {saving ? "Aplicando..." : "Aplicar cambios"}
        </button>
      </div>
    </form>
  );
};
