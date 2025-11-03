import { BellIcon, CheckIcon, EyeIcon } from "@heroicons/react/24/outline";
import { useEffect, useState } from "react";
import {
  Notification,
  NotificationResponse,
  notificationService,
} from "../services/notificationService";

export default function NotificationsPage() {
  const [notifications, setNotifications] = useState<Notification[]>([]);
  const [loading, setLoading] = useState(true);
  const [pagination, setPagination] = useState({
    page: 1,
    limit: 20,
    total: 0,
    pages: 0,
  });
  const [unreadCount, setUnreadCount] = useState(0);
  const [filter, setFilter] = useState<"all" | "unread" | "read">("all");
  const [selectedNotifications, setSelectedNotifications] = useState<number[]>([]);

  useEffect(() => {
    loadNotifications();
  }, [pagination.page, filter]);

  const loadNotifications = async () => {
    try {
      setLoading(true);
      const response: NotificationResponse = await notificationService.getNotifications(
        pagination.page,
        pagination.limit,
        filter === "unread"
      );

      setNotifications(response.notifications);
      setPagination((prev) => ({
        ...prev,
        total: response.pagination.total,
        pages: response.pagination.pages,
      }));
      setUnreadCount(response.unread_count);
    } catch (error) {
      console.error("Error loading notifications:", error);
    } finally {
      setLoading(false);
    }
  };

  const handleMarkAsRead = async (notificationId: number) => {
    try {
      await notificationService.markAsRead(notificationId);
      setNotifications((prev) =>
        prev.map((n) => (n.id === notificationId ? { ...n, is_read: true } : n))
      );
      setUnreadCount((prev) => Math.max(0, prev - 1));
    } catch (error) {
      console.error("Error marking notification as read:", error);
    }
  };

  const handleMarkAllAsRead = async () => {
    try {
      await notificationService.markAllAsRead();
      setNotifications((prev) => prev.map((n) => ({ ...n, is_read: true })));
      setUnreadCount(0);
    } catch (error) {
      console.error("Error marking all notifications as read:", error);
    }
  };

  const handleBulkMarkAsRead = async () => {
    try {
      for (const id of selectedNotifications) {
        await notificationService.markAsRead(id);
      }
      setNotifications((prev) =>
        prev.map((n) => (selectedNotifications.includes(n.id) ? { ...n, is_read: true } : n))
      );
      setSelectedNotifications([]);
      setUnreadCount((prev) => Math.max(0, prev - selectedNotifications.length));
    } catch (error) {
      console.error("Error marking selected notifications as read:", error);
    }
  };

  const toggleSelection = (notificationId: number) => {
    setSelectedNotifications((prev) =>
      prev.includes(notificationId)
        ? prev.filter((id) => id !== notificationId)
        : [...prev, notificationId]
    );
  };

  const selectAll = () => {
    if (selectedNotifications.length === notifications.length) {
      setSelectedNotifications([]);
    } else {
      setSelectedNotifications(notifications.map((n) => n.id));
    }
  };

  const getPriorityColor = (priority: string) => {
    switch (priority) {
      case "high":
        return "border-red-500 bg-red-50 dark:bg-red-900/20";
      case "medium":
        return "border-yellow-500 bg-yellow-50 dark:bg-yellow-900/20";
      case "low":
        return "border-green-500 bg-green-50 dark:bg-green-900/20";
      default:
        return "border-gray-300 bg-gray-50 dark:bg-gray-700";
    }
  };

  const getPriorityTextColor = (priority: string) => {
    switch (priority) {
      case "high":
        return "text-red-700 dark:text-red-300";
      case "medium":
        return "text-yellow-700 dark:text-yellow-300";
      case "low":
        return "text-green-700 dark:text-green-300";
      default:
        return "text-gray-700 dark:text-gray-300";
    }
  };

  const getNotificationIcon = (type: string) => {
    switch (type) {
      case "payment_overdue":
        return "🚨";
      case "payment_due":
        return "📅";
      case "payment_received":
        return "💰";
      case "system":
        return "⚙️";
      default:
        return "📌";
    }
  };

  const formatDate = (dateString: string) => {
    const date = new Date(dateString);
    return date.toLocaleString();
  };

  return (
    <div className="space-y-6 animate-in fade-in-0 duration-700">
      {/* Header */}
      <div className="flex items-center justify-between animate-in slide-in-from-top-4 duration-500">
        <div>
          <h1 className="text-2xl font-bold text-gray-900 dark:text-white animate-in slide-in-from-left-4 duration-700">
            Notificaciones
          </h1>
          <p
            className="mt-1 text-sm text-gray-500 dark:text-gray-400 animate-in slide-in-from-left-4 duration-700"
            style={{ animationDelay: "200ms" }}
          >
            Gestiona tus notificaciones y alertas del sistema
          </p>
        </div>
        <div
          className="flex items-center space-x-3 animate-in slide-in-from-right-4 duration-700"
          style={{ animationDelay: "300ms" }}
        >
          {unreadCount > 0 && (
            <span className="bg-red-100 text-red-800 text-xs font-medium px-2.5 py-0.5 rounded-full dark:bg-red-900/20 dark:text-red-400 animate-bounce transition-all duration-500">
              {unreadCount} no leídas
            </span>
          )}
        </div>
      </div>

      {/* Filters and Actions */}
      <div
        className="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-4 animate-in slide-in-from-bottom-4 duration-500"
        style={{ animationDelay: "400ms" }}
      >
        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-3 sm:space-y-0">
          {/* Filters */}
          <div className="flex items-center space-x-4">
            <div className="flex bg-gray-100 dark:bg-gray-700 rounded-lg p-1">
              <button
                onClick={() => setFilter("all")}
                className={`px-3 py-1 text-sm font-medium rounded-md transition-colors ${
                  filter === "all"
                    ? "bg-white dark:bg-gray-600 text-gray-900 dark:text-white shadow"
                    : "text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300"
                }`}
              >
                Todas
              </button>
              <button
                onClick={() => setFilter("unread")}
                className={`px-3 py-1 text-sm font-medium rounded-md transition-colors ${
                  filter === "unread"
                    ? "bg-white dark:bg-gray-600 text-gray-900 dark:text-white shadow"
                    : "text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300"
                }`}
              >
                No leídas
              </button>
              <button
                onClick={() => setFilter("read")}
                className={`px-3 py-1 text-sm font-medium rounded-md transition-colors ${
                  filter === "read"
                    ? "bg-white dark:bg-gray-600 text-gray-900 dark:text-white shadow"
                    : "text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300"
                }`}
              >
                Leídas
              </button>
            </div>
          </div>

          {/* Actions */}
          <div className="flex items-center space-x-3">
            {selectedNotifications.length > 0 && (
              <button
                onClick={handleBulkMarkAsRead}
                className="flex items-center space-x-2 px-3 py-2 text-sm font-medium text-blue-700 bg-blue-100 hover:bg-blue-200 dark:bg-blue-900/20 dark:text-blue-400 dark:hover:bg-blue-900/30 rounded-lg transition-colors"
              >
                <CheckIcon className="h-4 w-4" />
                <span>Marcar como leídas ({selectedNotifications.length})</span>
              </button>
            )}

            {unreadCount > 0 && (
              <button
                onClick={handleMarkAllAsRead}
                className="flex items-center space-x-2 px-3 py-2 text-sm font-medium text-green-700 bg-green-100 hover:bg-green-200 dark:bg-green-900/20 dark:text-green-400 dark:hover:bg-green-900/30 rounded-lg transition-colors"
              >
                <EyeIcon className="h-4 w-4" />
                <span>Marcar todas como leídas</span>
              </button>
            )}
          </div>
        </div>
      </div>

      {/* Notifications List */}
      <div className="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
        {loading ? (
          <div className="flex items-center justify-center py-12">
            <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
          </div>
        ) : notifications.length === 0 ? (
          <div className="text-center py-12">
            <BellIcon className="mx-auto h-12 w-12 text-gray-400" />
            <h3 className="mt-2 text-sm font-medium text-gray-900 dark:text-white">
              No hay notificaciones
            </h3>
            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
              {filter === "unread"
                ? "No tienes notificaciones sin leer"
                : filter === "read"
                ? "No hay notificaciones leídas"
                : "Cuando recibas notificaciones aparecerán aquí"}
            </p>
          </div>
        ) : (
          <>
            {/* Select All Header */}
            <div className="px-6 py-3 border-b border-gray-200 dark:border-gray-700">
              <div className="flex items-center">
                <input
                  type="checkbox"
                  checked={
                    selectedNotifications.length === notifications.length &&
                    notifications.length > 0
                  }
                  onChange={selectAll}
                  className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                />
                <label className="ml-3 text-sm font-medium text-gray-900 dark:text-white">
                  Seleccionar todas las notificaciones
                </label>
              </div>
            </div>

            {/* Notifications */}
            <div className="divide-y divide-gray-200 dark:divide-gray-700">
              {notifications.map((notification) => (
                <div
                  key={notification.id}
                  className={`p-6 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors ${
                    !notification.is_read ? "bg-blue-50 dark:bg-blue-900/10" : ""
                  } ${getPriorityColor(notification.priority)} border-l-4`}
                >
                  <div className="flex items-start space-x-4">
                    {/* Checkbox */}
                    <input
                      type="checkbox"
                      checked={selectedNotifications.includes(notification.id)}
                      onChange={() => toggleSelection(notification.id)}
                      className="mt-1 h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                    />

                    {/* Icon */}
                    <div className="flex-shrink-0 mt-1">
                      <span className="text-2xl">{getNotificationIcon(notification.type)}</span>
                    </div>

                    {/* Content */}
                    <div className="flex-1 min-w-0">
                      <div className="flex items-start justify-between">
                        <h3
                          className={`text-sm font-medium ${
                            !notification.is_read
                              ? "text-gray-900 dark:text-white"
                              : "text-gray-700 dark:text-gray-300"
                          }`}
                        >
                          {notification.title}
                        </h3>
                        <div className="flex items-center space-x-2 ml-4">
                          <span
                            className={`text-xs font-medium px-2 py-1 rounded-full ${getPriorityTextColor(
                              notification.priority
                            )}`}
                          >
                            {notification.priority.toUpperCase()}
                          </span>
                          {!notification.is_read && (
                            <button
                              onClick={() => handleMarkAsRead(notification.id)}
                              className="text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300"
                              title="Marcar como leída"
                            >
                              <CheckIcon className="h-4 w-4" />
                            </button>
                          )}
                        </div>
                      </div>
                      <p className="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {notification.message}
                      </p>
                      <p className="mt-2 text-xs text-gray-500 dark:text-gray-500">
                        {formatDate(notification.created_at)}
                      </p>

                      {/* Data Preview */}
                      {notification.data && (
                        <div className="mt-3 p-3 bg-gray-100 dark:bg-gray-700 rounded-md">
                          <pre className="text-xs text-gray-600 dark:text-gray-400 whitespace-pre-wrap">
                            {JSON.stringify(notification.data, null, 2)}
                          </pre>
                        </div>
                      )}
                    </div>
                  </div>
                </div>
              ))}
            </div>

            {/* Pagination */}
            {pagination.pages > 1 && (
              <div className="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                <div className="flex items-center justify-between">
                  <div className="text-sm text-gray-500 dark:text-gray-400">
                    Mostrando {(pagination.page - 1) * pagination.limit + 1} -{" "}
                    {Math.min(pagination.page * pagination.limit, pagination.total)} de{" "}
                    {pagination.total} notificaciones
                  </div>
                  <div className="flex items-center space-x-2">
                    <button
                      onClick={() =>
                        setPagination((prev) => ({ ...prev, page: Math.max(1, prev.page - 1) }))
                      }
                      disabled={pagination.page === 1}
                      className="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed dark:bg-gray-800 dark:border-gray-600 dark:text-gray-400 dark:hover:bg-gray-700"
                    >
                      Anterior
                    </button>
                    <span className="px-3 py-2 text-sm font-medium text-gray-900 dark:text-white">
                      {pagination.page} de {pagination.pages}
                    </span>
                    <button
                      onClick={() =>
                        setPagination((prev) => ({
                          ...prev,
                          page: Math.min(pagination.pages, prev.page + 1),
                        }))
                      }
                      disabled={pagination.page === pagination.pages}
                      className="px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed dark:bg-gray-800 dark:border-gray-600 dark:text-gray-400 dark:hover:bg-gray-700"
                    >
                      Siguiente
                    </button>
                  </div>
                </div>
              </div>
            )}
          </>
        )}
      </div>
    </div>
  );
}
