import { config } from "../config/env";

export interface Notification {
  id: number;
  type: string;
  title: string;
  message: string;
  data?: any;
  is_read: boolean;
  priority: "low" | "medium" | "high";
  created_at: string;
  read_at?: string;
}

export interface NotificationResponse {
  notifications: Notification[];
  pagination: {
    page: number;
    limit: number;
    total: number;
    pages: number;
  };
  unread_count: number;
}

class NotificationService {
  private getAuthHeaders(): HeadersInit {
    const token = localStorage.getItem("auth_token");
    return {
      "Content-Type": "application/json",
      Authorization: `Bearer ${token}`,
    };
  }

  async getNotifications(page = 1, limit = 20, unreadOnly = false): Promise<NotificationResponse> {
    const params = new URLSearchParams({
      page: page.toString(),
      limit: limit.toString(),
    });

    if (unreadOnly) {
      params.append("unread_only", "true");
    }

    const response = await fetch(`${config.apiBaseUrl}/api/notifications?${params}`, {
      headers: this.getAuthHeaders(),
    });

    if (!response.ok) {
      throw new Error("Failed to fetch notifications");
    }

    return response.json();
  }

  async markAsRead(notificationId: number): Promise<void> {
    const response = await fetch(
      `${config.apiBaseUrl}/api/notifications/${notificationId}/mark-read`,
      {
        method: "PUT",
        headers: this.getAuthHeaders(),
      }
    );

    if (!response.ok) {
      throw new Error("Failed to mark notification as read");
    }
  }

  async markAllAsRead(): Promise<void> {
    const response = await fetch(`${config.apiBaseUrl}/api/notifications/mark-all-read`, {
      method: "PUT",
      headers: this.getAuthHeaders(),
    });

    if (!response.ok) {
      throw new Error("Failed to mark all notifications as read");
    }
  }

  async getUnreadCount(): Promise<number> {
    const response = await this.getNotifications(1, 1, true);
    return response.unread_count;
  }

  // Polling para obtener nuevas notificaciones
  startPolling(callback: (count: number) => void, intervalMs = 30000) {
    const poll = async () => {
      try {
        const count = await this.getUnreadCount();
        callback(count);
      } catch (error) {
        console.error("Error polling notifications:", error);
      }
    };

    // Poll inmediatamente
    poll();

    // Configurar intervalo
    return setInterval(poll, intervalMs);
  }

  stopPolling(intervalId: number) {
    clearInterval(intervalId);
  }
}

export const notificationService = new NotificationService();
