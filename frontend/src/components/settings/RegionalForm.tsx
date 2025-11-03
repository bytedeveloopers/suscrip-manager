// src/components/settings/RegionalForm.tsx
import { Calendar, DollarSign, Globe, Languages } from "lucide-react";
import React, { useState } from "react";
import { RegionalSettings } from "../../services/settingsApi";

interface RegionalFormProps {
  settings: RegionalSettings;
  onSave: (settings: Partial<RegionalSettings>) => Promise<void>;
  loading?: boolean;
}

export const RegionalForm: React.FC<RegionalFormProps> = ({
  settings,
  onSave,
  loading = false,
}) => {
  const [formData, setFormData] = useState<RegionalSettings>(settings);
  const [saving, setSaving] = useState(false);

  const monedas = [
    { value: "GTQ", label: "Quetzal Guatemalteco (Q)" },
    { value: "USD", label: "Dólar Estadounidense ($)" },
    { value: "EUR", label: "Euro (€)" },
  ];

  const formatosFecha = [
    { value: "DD/MM/YYYY", label: "31/12/2025 (DD/MM/YYYY)" },
    { value: "MM/DD/YYYY", label: "12/31/2025 (MM/DD/YYYY)" },
    { value: "YYYY-MM-DD", label: "2025-12-31 (YYYY-MM-DD)" },
  ];

  const zonasHorarias = [
    { value: "America/Guatemala", label: "Guatemala (GMT-6)" },
    { value: "America/Mexico_City", label: "México Central (GMT-6)" },
    { value: "America/New_York", label: "Nueva York (GMT-5)" },
    { value: "America/Los_Angeles", label: "Los Ángeles (GMT-8)" },
    { value: "Europe/Madrid", label: "Madrid (GMT+1)" },
  ];

  const idiomas = [
    { value: "es", label: "Español" },
    { value: "en", label: "English" },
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

  const handleChange = (field: keyof RegionalSettings, value: any) => {
    setFormData((prev) => ({ ...prev, [field]: value }));
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-6">
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
          <label className="block text-sm font-medium text-slate-700 mb-2">
            <DollarSign className="w-4 h-4 inline mr-2" />
            Moneda
          </label>
          <select
            value={formData.moneda}
            onChange={(e) => handleChange("moneda", e.target.value as any)}
            className="input w-full"
          >
            {monedas.map((moneda) => (
              <option key={moneda.value} value={moneda.value}>
                {moneda.label}
              </option>
            ))}
          </select>
        </div>

        <div>
          <label className="block text-sm font-medium text-slate-700 mb-2">
            <Languages className="w-4 h-4 inline mr-2" />
            Idioma
          </label>
          <select
            value={formData.idioma}
            onChange={(e) => handleChange("idioma", e.target.value as any)}
            className="input w-full"
          >
            {idiomas.map((idioma) => (
              <option key={idioma.value} value={idioma.value}>
                {idioma.label}
              </option>
            ))}
          </select>
        </div>

        <div>
          <label className="block text-sm font-medium text-slate-700 mb-2">
            <Globe className="w-4 h-4 inline mr-2" />
            Zona horaria
          </label>
          <select
            value={formData.zona_horaria}
            onChange={(e) => handleChange("zona_horaria", e.target.value)}
            className="input w-full"
          >
            {zonasHorarias.map((zona) => (
              <option key={zona.value} value={zona.value}>
                {zona.label}
              </option>
            ))}
          </select>
        </div>

        <div>
          <label className="block text-sm font-medium text-slate-700 mb-2">
            <Calendar className="w-4 h-4 inline mr-2" />
            Formato de fecha
          </label>
          <select
            value={formData.formato_fecha}
            onChange={(e) => handleChange("formato_fecha", e.target.value as any)}
            className="input w-full"
          >
            {formatosFecha.map((formato) => (
              <option key={formato.value} value={formato.value}>
                {formato.label}
              </option>
            ))}
          </select>
        </div>
      </div>

      <div className="bg-blue-50 p-4 rounded-lg">
        <h4 className="font-medium text-blue-900 mb-2">Vista previa</h4>
        <div className="text-sm text-blue-700 space-y-1">
          <p>
            Fecha actual:{" "}
            {new Date().toLocaleDateString("es-GT", {
              timeZone: formData.zona_horaria,
              day: "2-digit",
              month: "2-digit",
              year: "numeric",
            })}
          </p>
          <p>
            Moneda:{" "}
            {formData.moneda === "GTQ"
              ? "Q100.00"
              : formData.moneda === "USD"
              ? "$100.00"
              : "€100.00"}
          </p>
          <p>Idioma: {idiomas.find((i) => i.value === formData.idioma)?.label}</p>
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
