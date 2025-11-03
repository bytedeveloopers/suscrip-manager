// Service Worker para manejar notificaciones push
// Este archivo se ejecuta en segundo plano del navegador

const CACHE_NAME = "suscrip-manager-v1";
// Cache básico - solo la página principal para evitar errores
const urlsToCache = ["/"];

// Instalación del Service Worker
self.addEventListener("install", (event) => {
  console.log("🔧 Service Worker instalado");

  // Forzar activación inmediata
  self.skipWaiting();

  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      console.log("📦 Cache inicializado");
      return cache.addAll(urlsToCache).catch((error) => {
        console.warn("⚠️ Algunos recursos no se pudieron cachear:", error);
        // No fallar la instalación por errores de cache
        return Promise.resolve();
      });
    })
  );
});

// Activación del Service Worker
self.addEventListener("activate", (event) => {
  console.log("✅ Service Worker activado");

  // Tomar control inmediato de todas las pestañas
  event.waitUntil(
    Promise.all([
      self.clients.claim(),
      caches.keys().then((cacheNames) => {
        return Promise.all(
          cacheNames.map((cacheName) => {
            if (cacheName !== CACHE_NAME) {
              console.log("🗑️ Eliminando cache viejo:", cacheName);
              return caches.delete(cacheName);
            }
          })
        );
      }),
    ])
  );
});

// Manejo de notificaciones push
self.addEventListener("push", (event) => {
  console.log("🔔 PUSH EVENT RECEIVED:", event);
  console.log("🔔 Event data:", event.data);
  console.log("🔔 Registration:", self.registration);

  let notificationData = {
    title: "Suscrip Manager",
    body: "Tienes una nueva notificación",
    icon: "/favicon.ico",
    badge: "/favicon.ico",
    tag: "suscrip-notification",
    requireInteraction: true,
  };

  // Si hay datos en la notificación, usar esos
  if (event.data) {
    try {
      const data = event.data.json();
      notificationData = {
        title: data.title || notificationData.title,
        body: data.body || notificationData.body,
        icon: data.icon || notificationData.icon,
        badge: data.badge || notificationData.badge,
        tag: data.tag || notificationData.tag,
        requireInteraction: data.requireInteraction || notificationData.requireInteraction,
        data: {
          url: data.url || "/",
          clienteId: data.clienteId,
          tipo: data.tipo,
          timestamp: Date.now(),
        },
        actions: [],
      };

      // Agregar acciones según el tipo de notificación
      if (data.tipo === "cobro_pendiente") {
        notificationData.actions = [
          { action: "view", title: "👁️ Ver Dashboard", icon: "/favicon.ico" },
          { action: "mark_paid", title: "✅ Marcar Pagado", icon: "/favicon.ico" },
        ];
      } else if (data.tipo === "cliente_atrasado") {
        notificationData.actions = [
          { action: "view", title: "👁️ Ver Cliente", icon: "/favicon.ico" },
          { action: "contact", title: "📞 Contactar", icon: "/favicon.ico" },
        ];
      } else {
        notificationData.actions = [
          { action: "view", title: "👁️ Ver Dashboard", icon: "/favicon.ico" },
        ];
      }
    } catch (error) {
      console.error("❌ Error parseando datos de notificación:", error);
    }
  }

  console.log("🔔 SHOWING NOTIFICATION:", notificationData);

  event.waitUntil(
    self.registration
      .showNotification(notificationData.title, notificationData)
      .then(() => {
        console.log("✅ Notification shown successfully");
      })
      .catch((error) => {
        console.error("❌ Error showing notification:", error);
      })
  );
});

// Manejo de clics en notificaciones
self.addEventListener("notificationclick", (event) => {
  console.log("👆 Click en notificación:", event);

  const notification = event.notification;
  const action = event.action;
  const data = notification.data || {};

  // Cerrar la notificación
  notification.close();

  let urlToOpen = "/";

  // Determinar URL según la acción
  if (action === "view") {
    urlToOpen = data.url || "/";
  } else if (action === "mark_paid" && data.clienteId) {
    urlToOpen = `/clients/${data.clienteId}/payments`;
  } else if (action === "contact" && data.clienteId) {
    urlToOpen = `/clients/${data.clienteId}`;
  } else if (!action) {
    // Click en la notificación (no en botón de acción)
    urlToOpen = data.url || "/";
  }

  // Abrir la URL
  event.waitUntil(
    clients
      .matchAll({
        type: "window",
        includeUncontrolled: true,
      })
      .then((clientList) => {
        // Si ya hay una ventana abierta, enfocarla
        for (const client of clientList) {
          if (client.url.includes(self.location.origin) && "focus" in client) {
            client.navigate(urlToOpen);
            return client.focus();
          }
        }

        // Si no hay ventana abierta, abrir una nueva
        if (clients.openWindow) {
          return clients.openWindow(urlToOpen);
        }
      })
  );
});

// Manejo de cierre de notificaciones
self.addEventListener("notificationclose", (event) => {
  console.log("❌ Notificación cerrada:", event.notification.tag);

  // Opcional: registrar que la notificación fue cerrada
  const data = event.notification.data || {};
  if (data.tipo) {
    console.log(`📊 Notificación tipo "${data.tipo}" cerrada sin acción`);
  }
});

// Manejo de sincronización en segundo plano
self.addEventListener("sync", (event) => {
  if (event.tag === "background-sync") {
    console.log("🔄 Sincronización en segundo plano");
    event.waitUntil(performBackgroundSync());
  }
});

// Función de sincronización (opcional, para futuras mejoras)
async function performBackgroundSync() {
  try {
    // Aquí podrías sincronizar datos pendientes,
    // enviar métricas, etc.
    console.log("✅ Sincronización completada");
  } catch (error) {
    console.error("❌ Error en sincronización:", error);
  }
}

// Enviar mensaje a la aplicación principal
function sendMessageToApp(message) {
  return self.clients.matchAll().then((clients) => {
    clients.forEach((client) => {
      client.postMessage(message);
    });
  });
}
