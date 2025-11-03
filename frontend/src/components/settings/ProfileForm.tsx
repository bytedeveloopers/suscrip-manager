// src/components/settings/ProfileForm.tsx
import { Briefcase, Building, Mail, Phone, User } from "lucide-react";
import React, { useState } from "react";
import { UserProfile } from "../../services/settingsApi";

interface ProfileFormProps {
  profile: UserProfile;
  onSave: (profile: Partial<UserProfile>) => Promise<void>;
  loading?: boolean;
}

export const ProfileForm: React.FC<ProfileFormProps> = ({ profile, onSave, loading = false }) => {
  const [formData, setFormData] = useState<UserProfile>(profile);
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

  const handleChange = (field: keyof UserProfile, value: string) => {
    setFormData((prev) => ({ ...prev, [field]: value }));
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-6">
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
          <label className="block text-sm font-medium text-slate-700 mb-2">
            <User className="w-4 h-4 inline mr-2" />
            Nombre completo *
          </label>
          <input
            type="text"
            value={formData.nombre}
            onChange={(e) => handleChange("nombre", e.target.value)}
            className="input w-full"
            required
          />
        </div>

        <div>
          <label className="block text-sm font-medium text-slate-700 mb-2">
            <Mail className="w-4 h-4 inline mr-2" />
            Correo electrónico *
          </label>
          <input
            type="email"
            value={formData.email}
            onChange={(e) => handleChange("email", e.target.value)}
            className="input w-full"
            required
          />
        </div>

        <div>
          <label className="block text-sm font-medium text-slate-700 mb-2">
            <Phone className="w-4 h-4 inline mr-2" />
            Teléfono
          </label>
          <input
            type="tel"
            value={formData.telefono || ""}
            onChange={(e) => handleChange("telefono", e.target.value)}
            className="input w-full"
            placeholder="+502 1234-5678"
          />
        </div>

        <div>
          <label className="block text-sm font-medium text-slate-700 mb-2">
            <Building className="w-4 h-4 inline mr-2" />
            Empresa
          </label>
          <input
            type="text"
            value={formData.empresa || ""}
            onChange={(e) => handleChange("empresa", e.target.value)}
            className="input w-full"
          />
        </div>

        <div className="md:col-span-2">
          <label className="block text-sm font-medium text-slate-700 mb-2">
            <Briefcase className="w-4 h-4 inline mr-2" />
            Cargo
          </label>
          <input
            type="text"
            value={formData.cargo || ""}
            onChange={(e) => handleChange("cargo", e.target.value)}
            className="input w-full"
          />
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
