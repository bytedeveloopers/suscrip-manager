// TODO: Helpers para manejo de fechas
// - Formatear fechas para mostrar en UI
// - Cálculo de próximos pagos (sumar meses)
// - Comparación de fechas (vencidos, próximos)
// - Conversión entre formatos (ISO, local, etc.)
// - Soporte para zona horaria America/Guatemala

export const dateUtils = {
  // TODO: Formatear fecha para mostrar en UI
  formatDate(date: Date | string): string {
    // TODO: Formatear como "15 Oct 2024"
    return new Date(date).toLocaleDateString();
  },

  // TODO: Calcular fecha de próximo pago (sumar meses)
  addMonths(date: Date, months: number): Date {
    const result = new Date(date);
    result.setMonth(result.getMonth() + months);
    return result;
  },

  // TODO: Verificar si una fecha está vencida
  isOverdue(date: Date | string): boolean {
    return new Date(date) < new Date();
  },

  // TODO: Verificar si una fecha está en los próximos N días
  isUpcoming(date: Date | string, days: number = 7): boolean {
    const targetDate = new Date(date);
    const futureDate = new Date();
    futureDate.setDate(futureDate.getDate() + days);
    return targetDate <= futureDate && targetDate >= new Date();
  },

  // TODO: Obtener días restantes hasta una fecha
  getDaysUntil(date: Date | string): number {
    const diff = new Date(date).getTime() - new Date().getTime();
    return Math.ceil(diff / (1000 * 60 * 60 * 24));
  },
};
