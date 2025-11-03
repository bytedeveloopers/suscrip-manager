import { LucideIcon, Plus } from "lucide-react";

interface EmptyStateProps {
  icon?: LucideIcon;
  title: string;
  description: string;
  actionText?: string;
  onAction?: () => void;
}

function EmptyState({
  icon: Icon = Plus,
  title,
  description,
  actionText,
  onAction,
}: EmptyStateProps) {
  return (
    <div className="flex flex-col items-center justify-center py-12 px-4">
      {/* Icono */}
      <div className="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mb-4">
        <Icon className="w-8 h-8 text-slate-400" />
      </div>

      {/* Título */}
      <h3 className="text-lg font-medium text-slate-900 mb-2 text-center">{title}</h3>

      {/* Descripción */}
      <p className="text-sm text-slate-500 text-center max-w-sm mb-6 leading-relaxed">
        {description}
      </p>

      {/* Botón de acción */}
      {actionText && onAction && (
        <button onClick={onAction} className="btn-primary">
          <Plus className="w-4 h-4 mr-2" />
          {actionText}
        </button>
      )}
    </div>
  );
}

export default EmptyState;
