// TODO: Store para estado de UI (modales, toasts, etc.)
// - Manejo de modales abiertos/cerrados
// - Sistema de notificaciones/toasts
// - Loading states globales
// - Puede usar Zustand, Context o useState simple

import { useState } from "react";

interface UIState {
  isPaymentModalOpen: boolean;
  isClientModalOpen: boolean;
  toasts: Toast[];
  globalLoading: boolean;
}

interface Toast {
  id: string;
  type: "success" | "error" | "info" | "warning";
  message: string;
}

// TODO: Implementar store de UI (puede ser Context + useState)
export function useUIStore() {
  const [state, setState] = useState<UIState>({
    isPaymentModalOpen: false,
    isClientModalOpen: false,
    toasts: [],
    globalLoading: false,
  });

  return {
    ...state,
    // TODO: Funciones para manejar modales
    openPaymentModal: () => setState((s) => ({ ...s, isPaymentModalOpen: true })),
    closePaymentModal: () => setState((s) => ({ ...s, isPaymentModalOpen: false })),

    // TODO: Funciones para toasts
    addToast: (toast: Omit<Toast, "id">) => {
      const id = Math.random().toString(36);
      setState((s) => ({ ...s, toasts: [...s.toasts, { ...toast, id }] }));
    },
    removeToast: (id: string) => {
      setState((s) => ({ ...s, toasts: s.toasts.filter((t) => t.id !== id) }));
    },
  };
}
