import { AlertTriangle, Calendar, Clock, CreditCard, DollarSign, Users } from "lucide-react";
import React from "react";

export interface StatsCardsProps {
  kpis: {
    total_cobrar_hoy: number;
    total_prox_7: number;
    total_atrasados: number;
    cuentas_pagar_hoy: number;
    cuentas_pagar_prox_7: number;
    cuentas_pagar_atrasadas: number;
  };
  counts?: {
    cobrar_hoy_count?: number;
    proximos_7_count?: number;
    atrasados_count?: number;
    cuentas_hoy_count?: number;
    cuentas_prox_count?: number;
    cuentas_atrasadas_count?: number;
  };
}

const StatsCards: React.FC<StatsCardsProps> = ({ kpis, counts = {} }) => {
  const formatCurrency = (amount: number) => {
    // Manejar NaN y valores inválidos
    if (isNaN(amount) || !isFinite(amount)) {
      return "Q 0.00";
    }
    return new Intl.NumberFormat("es-GT", {
      style: "currency",
      currency: "GTQ",
    }).format(amount);
  };

  const cards = [
    {
      title: "A cobrar hoy",
      value: formatCurrency(kpis.total_cobrar_hoy),
      count: counts.cobrar_hoy_count,
      icon: DollarSign,
      bgColor: "bg-slate-900/70",
      iconColor: "text-emerald-400",
      borderColor: "border-slate-800",
      iconBg: "bg-emerald-500/20",
    },
    {
      title: "Próximos 7 días",
      value: formatCurrency(kpis.total_prox_7),
      count: counts.proximos_7_count,
      icon: Calendar,
      bgColor: "bg-slate-900/70",
      iconColor: "text-amber-400",
      borderColor: "border-slate-800",
      iconBg: "bg-amber-500/20",
    },
    {
      title: "Atrasados",
      value: formatCurrency(kpis.total_atrasados),
      count: counts.atrasados_count,
      icon: AlertTriangle,
      bgColor: "bg-slate-900/70",
      iconColor: "text-rose-400",
      borderColor: "border-slate-800",
      iconBg: "bg-rose-500/20",
    },
    {
      title: "Tus cuentas por pagar",
      value: formatCurrency(kpis.cuentas_pagar_hoy + kpis.cuentas_pagar_prox_7),
      count: (counts.cuentas_hoy_count || 0) + (counts.cuentas_prox_count || 0),
      icon: CreditCard,
      bgColor: "bg-slate-900/70",
      iconColor: "text-sky-400",
      borderColor: "border-slate-800",
      iconBg: "bg-sky-500/20",
    },
  ];

  return (
    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
      {cards.map((card, index) => {
        const Icon = card.icon;

        return (
          <div
            key={index}
            className={`${card.bgColor} ${card.borderColor} border rounded-xl p-6 shadow-lg shadow-black/10 backdrop-blur-sm transition-all duration-500 hover:scale-105 hover:shadow-xl hover:shadow-black/20 animate-in slide-in-from-bottom-4 fade-in-0 cursor-default`}
            style={{ animationDelay: `${index * 150}ms` }}
          >
            <div className="flex items-center justify-between mb-4">
              <div
                className={`${card.iconColor} p-3 rounded-xl ${card.iconBg} transition-transform duration-300 hover:scale-110`}
              >
                <Icon className="w-6 h-6 transition-transform duration-300 hover:rotate-12" />
              </div>
              {card.count !== undefined && (
                <div className="flex items-center text-sm text-slate-400 transition-all duration-300 hover:text-slate-300">
                  <Users className="w-4 h-4 mr-1 transition-transform duration-300 hover:scale-110" />
                  <span className="font-medium">{card.count}</span>
                </div>
              )}
            </div>

            <div>
              <p className="text-sm font-medium text-slate-400 mb-2 transition-colors duration-300 group-hover:text-slate-300">
                {card.title}
              </p>
              <p className="text-2xl font-bold text-slate-50 transition-all duration-500 hover:text-blue-400 transform hover:scale-110">
                {card.value}
              </p>
            </div>

            {/* Indicadores adicionales para cuentas por pagar */}
            {card.title === "Tus cuentas por pagar" && (
              <div className="mt-4 pt-4 border-t border-slate-800">
                <div className="flex justify-between text-xs text-slate-400">
                  <span>Hoy: {formatCurrency(kpis.cuentas_pagar_hoy)}</span>
                  <span>7 días: {formatCurrency(kpis.cuentas_pagar_prox_7)}</span>
                </div>
                {kpis.cuentas_pagar_atrasadas > 0 && (
                  <div className="flex items-center mt-2 text-xs text-rose-400">
                    <Clock className="w-3 h-3 mr-1" />
                    Atrasadas: {formatCurrency(kpis.cuentas_pagar_atrasadas)}
                  </div>
                )}
              </div>
            )}
          </div>
        );
      })}
    </div>
  );
};

export default StatsCards;
