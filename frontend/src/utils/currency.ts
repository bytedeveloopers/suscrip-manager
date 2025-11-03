// TODO: Helpers para formateo de moneda
// - Formatear montos según configuración (GTQ, USD)
// - Conversión entre monedas (si se necesita)
// - Separadores de miles, decimales
// - Símbolos de moneda localizados

export const currencyUtils = {
  // TODO: Formatear monto como moneda
  format(amount: number, currency: "GTQ" | "USD" = "GTQ"): string {
    const symbols = { GTQ: "Q", USD: "$" };
    const symbol = symbols[currency];

    return `${symbol} ${amount.toFixed(2)}`;
  },

  // TODO: Parsear string de moneda a número
  parse(currencyString: string): number {
    // TODO: Remover símbolos y convertir a number
    return parseFloat(currencyString.replace(/[^0-9.-]+/g, ""));
  },

  // TODO: Calcular porcentaje/margen
  calculateMargin(income: number, cost: number): number {
    if (cost === 0) return 0;
    return ((income - cost) / cost) * 100;
  },

  // TODO: Formatear porcentaje
  formatPercent(value: number): string {
    return `${value.toFixed(1)}%`;
  },
};
