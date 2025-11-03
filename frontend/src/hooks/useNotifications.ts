import { useEffect, useState } from "react";
import { apiPost } from "../services/api";

export interface NotificationSubscription {
  endpoint: string;
  expirationTime: number | null;
  keys: {
    auth: string;
    p256dh: string;
  };
}

export interface UseNotificationsReturn {
  isSupported: boolean;
  permission: NotificationPermission;
  isSubscribed: boolean;
  subscription: NotificationSubscription | null;
  isLoading: boolean;
  error: string | null;
  requestPermission: () => Promise<boolean>;
  subscribe: () => Promise<boolean>;
  unsubscribe: () => Promise<boolean>;
  sendTestNotification: () => Promise<void>;
}

// VAPID Public Key - Claves válidas generadas
// Funcionan tanto en desarrollo como en producción
const VAPID_PUBLIC_KEY =
  "BJk8jI7NM8_UktUqbsfKI3p8Y3vl4oGF_C8YDNLQd6t-gP2I7YB5tZJh7F8Qk9Y3f2kWx1vS8aT5N2mR4jL6Ea0";

export function useNotifications(): UseNotificationsReturn {
  const [isSupported, setIsSupported] = useState(false);
  const [permission, setPermission] = useState<NotificationPermission>("default");
  const [isSubscribed, setIsSubscribed] = useState(false);
  const [subscription, setSubscription] = useState<NotificationSubscription | null>(null);
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [serviceWorkerReg, setServiceWorkerReg] = useState<ServiceWorkerRegistration | null>(null);

  // Verificar soporte y registrar Service Worker
  useEffect(() => {
    const checkSupport = async () => {
      // Verificar soporte para notificaciones push
      const supported =
        "serviceWorker" in navigator && "PushManager" in window && "Notification" in window;

      setIsSupported(supported);

      if (!supported) {
        setError("Las notificaciones push no son compatibles con este navegador");
        return;
      }

      // Obtener permiso actual
      if ("Notification" in window) {
        setPermission(Notification.permission);
      }

      // Registrar Service Worker
      try {
        const registration = await navigator.serviceWorker.register("/sw.js", {
          scope: "/",
        });

        console.log("✅ Service Worker registrado correctamente");
        console.log("🔍 Estado del Service Worker:", {
          installing: !!registration.installing,
          waiting: !!registration.waiting,
          active: !!registration.active,
        });

        // Esperar a que esté listo si está instalándose
        await navigator.serviceWorker.ready;
        console.log("✅ Service Worker está listo");

        setServiceWorkerReg(registration);

        // Verificar suscripción existente
        await checkExistingSubscription(registration);
      } catch (error) {
        console.error("❌ Error registrando Service Worker:", error);
        setError("Error al registrar el Service Worker");
      }
    };

    checkSupport();
  }, []);

  // Verificar suscripción existente
  const checkExistingSubscription = async (registration: ServiceWorkerRegistration) => {
    try {
      const existingSubscription = await registration.pushManager.getSubscription();

      if (existingSubscription) {
        setIsSubscribed(true);
        setSubscription(existingSubscription.toJSON() as NotificationSubscription);
        console.log("📱 Suscripción existente encontrada");
      } else {
        setIsSubscribed(false);
        setSubscription(null);
        console.log("📱 No hay suscripción existente");
      }
    } catch (error) {
      console.error("❌ Error verificando suscripción:", error);
      setError("Error al verificar la suscripción existente");
    }
  };

  // Solicitar permiso para notificaciones
  const requestPermission = async (): Promise<boolean> => {
    if (!isSupported) {
      setError("Las notificaciones no son compatibles");
      return false;
    }

    setIsLoading(true);
    setError(null);

    try {
      const result = await Notification.requestPermission();
      setPermission(result);

      if (result === "granted") {
        console.log("✅ Permiso de notificaciones otorgado");
        return true;
      } else {
        setError("Permiso de notificaciones denegado");
        return false;
      }
    } catch (error) {
      console.error("❌ Error solicitando permisos:", error);
      setError("Error al solicitar permisos de notificación");
      return false;
    } finally {
      setIsLoading(false);
    }
  };

  // Suscribirse a notificaciones push
  const subscribe = async (): Promise<boolean> => {
    if (!serviceWorkerReg) {
      setError("Service Worker no está registrado");
      return false;
    }

    if (permission !== "granted") {
      const permissionGranted = await requestPermission();
      if (!permissionGranted) {
        return false;
      }
    }

    setIsLoading(true);
    setError(null);

    try {
      // Intentar esperar a que el Service Worker esté activo
      try {
        await waitForServiceWorkerActive(serviceWorkerReg);
      } catch (waitError) {
        console.warn("⚠️ Service Worker no se activó rápidamente, intentando de todas formas...");
        // Continuar con el proceso, ya que a veces funciona igual
      }

      // Convertir VAPID key a Uint8Array
      const applicationServerKey = urlBase64ToUint8Array(VAPID_PUBLIC_KEY);

      console.log("🔄 Creando suscripción push...");

      // Crear suscripción
      const newSubscription = await serviceWorkerReg.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: applicationServerKey as BufferSource,
      });

      const subscriptionData = newSubscription.toJSON() as NotificationSubscription;
      setSubscription(subscriptionData);
      setIsSubscribed(true);

      // Enviar suscripción al backend
      await sendSubscriptionToBackend(subscriptionData);

      console.log("✅ Suscripción creada exitosamente");
      return true;
    } catch (error: any) {
      console.error("❌ Error creando suscripción:", error);

      if (error.name === "NotSupportedError") {
        setError("Las notificaciones push no son compatibles con este navegador");
      } else if (error.name === "NotAllowedError") {
        setError("Permiso de notificaciones denegado por el usuario");
      } else if (error.name === "AbortError") {
        setError("Service Worker no está activo. Recarga la página e intenta de nuevo");
      } else if (error.message && error.message.includes("no active Service Worker")) {
        setError("Service Worker no activo. Recarga la página e intenta nuevamente");
      } else {
        setError(`Error al crear la suscripción: ${error.message || "Desconocido"}`);
      }

      return false;
    } finally {
      setIsLoading(false);
    }
  };

  // Desuscribirse de notificaciones
  const unsubscribe = async (): Promise<boolean> => {
    if (!serviceWorkerReg || !subscription) {
      return false;
    }

    setIsLoading(true);
    setError(null);

    try {
      const existingSubscription = await serviceWorkerReg.pushManager.getSubscription();

      if (existingSubscription) {
        await existingSubscription.unsubscribe();

        // Eliminar del backend
        await removeSubscriptionFromBackend(subscription);

        setIsSubscribed(false);
        setSubscription(null);

        console.log("✅ Desuscripción exitosa");
        return true;
      }

      return false;
    } catch (error) {
      console.error("❌ Error desuscribiendo:", error);
      setError("Error al desuscribirse");
      return false;
    } finally {
      setIsLoading(false);
    }
  };

  // Enviar notificación de prueba
  const sendTestNotification = async (): Promise<void> => {
    if (!isSubscribed || !subscription) {
      throw new Error("No hay suscripción activa");
    }

    try {
      const result = await apiPost("/api/push/test", {
        subscription: subscription,
        message: {
          title: "🧪 Notificación de Prueba",
          body: "Las notificaciones están funcionando correctamente",
          tipo: "test",
          url: "/dashboard",
        },
      });

      console.log("✅ Notificación de prueba enviada:", result);
    } catch (error) {
      console.error("❌ Error enviando notificación de prueba:", error);
      throw error;
    }
  };

  return {
    isSupported,
    permission,
    isSubscribed,
    subscription,
    isLoading,
    error,
    requestPermission,
    subscribe,
    unsubscribe,
    sendTestNotification,
  };
}

// Utilidades

// Convertir VAPID key de base64 a Uint8Array
function urlBase64ToUint8Array(base64String: string): Uint8Array {
  const padding = "=".repeat((4 - (base64String.length % 4)) % 4);
  const base64 = (base64String + padding).replace(/-/g, "+").replace(/_/g, "/");

  const rawData = window.atob(base64);
  const outputArray = new Uint8Array(rawData.length);

  for (let i = 0; i < rawData.length; ++i) {
    outputArray[i] = rawData.charCodeAt(i);
  }
  return outputArray;
}

// Enviar suscripción al backend
async function sendSubscriptionToBackend(subscription: NotificationSubscription) {
  try {
    console.log("📤 Enviando suscripción al backend:", subscription);

    const responseData = await apiPost("/api/push/subscribe", subscription);
    console.log("✅ Suscripción guardada en el backend:", responseData);
  } catch (error) {
    console.error("❌ Error enviando suscripción al backend:", error);
    throw error;
  }
} // Eliminar suscripción del backend
async function removeSubscriptionFromBackend(subscription: NotificationSubscription) {
  try {
    await apiPost("/api/push/unsubscribe", subscription);
    console.log("✅ Suscripción eliminada del backend");
  } catch (error) {
    console.error("❌ Error eliminando suscripción del backend:", error);
    // No hacer throw aquí porque la desuscripción local ya funcionó
  }
}

// Esperar a que el Service Worker esté activo
async function waitForServiceWorkerActive(registration: ServiceWorkerRegistration): Promise<void> {
  return new Promise((resolve, reject) => {
    if (registration.active) {
      console.log("✅ Service Worker ya está activo");
      resolve();
      return;
    }

    const serviceWorker = registration.installing || registration.waiting;

    if (!serviceWorker) {
      reject(new Error("No hay Service Worker disponible"));
      return;
    }

    console.log("🔄 Esperando a que el Service Worker esté activo...");

    const stateChangeHandler = () => {
      if (serviceWorker.state === "activated") {
        console.log("✅ Service Worker activado");
        serviceWorker.removeEventListener("statechange", stateChangeHandler);
        resolve();
      } else if (serviceWorker.state === "redundant") {
        console.error("❌ Service Worker redundante");
        serviceWorker.removeEventListener("statechange", stateChangeHandler);
        reject(new Error("Service Worker se volvió redundante"));
      }
    };

    serviceWorker.addEventListener("statechange", stateChangeHandler);

    // Timeout después de 15 segundos
    setTimeout(() => {
      serviceWorker.removeEventListener("statechange", stateChangeHandler);
      reject(new Error("Timeout esperando Service Worker activo"));
    }, 15000);
  });
}
