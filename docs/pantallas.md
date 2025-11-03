# Pantallas y Campos - Sistema de Suscripciones

## 1. Dashboard Principal

### Tarjetas de Resumen (4 cards superiores)

- **Cobrar Hoy**: Cantidad de suscripciones que vencen hoy + monto total
- **Próximos 7 Días**: Cantidad que vence en próxima semana + monto
- **Atrasados**: Cantidad vencida + días de atraso promedio + monto
- **Cuentas por Pagar**: Tus costos mensuales totales + próximo pago más cercano

### Sección Alertas

- Lista de notificaciones: "Cliente X vence mañana", "Cuenta Netflix vence en 3 días"
- Acciones rápidas: "Cobrar ahora", "Ver detalles", "Marcar como pagado"

## 2. Página Clientes

### Tabla Principal

| Cliente    | Email          | Apps Asignadas   | Próximo Pago | Estado | Acciones            |
| ---------- | -------------- | ---------------- | ------------ | ------ | ------------------- |
| Juan Pérez | juan@email.com | Netflix, Spotify | 15 Oct 2024  | Al día | Editar, Cobrar, Ver |

### Campos por Cliente

- **Datos Básicos**: Nombre completo, email, teléfono
- **Apps Activas**: Chips con iconos (Netflix, Spotify, etc.)
- **Próximo Pago**: Fecha + días restantes (color según urgencia)
- **Estado**: Al día (verde), Próximo (amarillo), Vencido (rojo)

### Modal Nuevo/Editar Cliente

- Nombre completo \*
- Email
- Teléfono
- Botones: Guardar, Cancelar

## 3. Página Mis Cuentas

### Cards de Cuentas

Cada cuenta que pagas mostrada como card:

- **Header**: Logo app + nombre (Netflix Premium)
- **Email**: usuario@netflix.com
- **Costo**: Q99/mes
- **Capacidad**: 3/4 clientes asignados (barra progreso)
- **Próximo Pago**: 25 Oct 2024
- **Margen**: Q201 ingresos - Q99 costo = **102% ganancia**

### Modal Nueva Cuenta

- App (select de catálogo) \*
- Email/usuario de la cuenta \*
- Costo mensual \* (GTQ)
- Capacidad máxima clientes \*
- Próximo pago \*
- Notas (opcional)

## 4. Página Asignaciones (parte de Clientes)

### Modal Asignar App

- Cliente (select) \*
- App (select de catálogo) \*
- Cuenta a usar (select de tus cuentas con capacidad) \*
- Precio para el cliente \* (GTQ)
- Fecha de inicio \*
- Notas (opcional)

## 5. Página Cobros

### Formulario Principal

- **Cliente**: Select con búsqueda
- **Suscripción**: Select de apps activas del cliente
- **Meses a pagar**: Botones 1, 2, 3, 6, 12 + input personalizado
- **Monto total**: Calculado automático (readonly)
- **Nueva fecha vencimiento**: Calculada automática (readonly)
- **Subir boleta**: Input file (opcional)
- **Notas**: Textarea libre

### Vista Previa del Pago

Antes de confirmar, mostrar:

- Cliente: Juan Pérez
- App: Netflix Premium
- Período: Oct 2024 - Dic 2024 (3 meses)
- Monto: Q297 (Q99 × 3)
- Código autorización: (se genera al confirmar)

### Historial Reciente

Tabla de últimos 10 pagos con: cliente, app, monto, fecha, código autorización

## 6. Página Reportes

### Filtros Superiores

- **Período**: Input rango fechas o selects rápidos (Este mes, Último mes, etc.)
- **App**: Multiselect (Netflix, Spotify, Todas)
- **Cliente**: Select con búsqueda (Todos por defecto)
- **Estado**: Pagado, Pendiente, Vencido (checkboxes)

### Tabla de Resultados

| Fecha | Cliente | App     | Monto | Estado | Código Auth |
| ----- | ------- | ------- | ----- | ------ | ----------- |
| 15/10 | Juan    | Netflix | Q99   | Pagado | NF001234    |

### Estadísticas del Período

- **Ingresos Totales**: Q2,450
- **Costos de Cuentas**: Q890
- **Margen Bruto**: Q1,560 (175%)
- **Clientes Activos**: 12
- **Pagos Recibidos**: 25

### Export

- Botón "Exportar CSV" con los filtros aplicados
- Incluye todas las columnas + campos adicionales para contabilidad

## 7. Página Ajustes

### Configuración General

- **Nombre del Negocio**: Input text
- **Moneda**: Radio buttons GTQ/USD
- **Zona Horaria**: Select (America/Guatemala por defecto)
- **Hora Recordatorios**: Time picker (9:00 AM por defecto)

### Configuración Email

- **Email de envío**: Input (usar email del hosting)
- **Nombre remitente**: Input
- **Habilitar recordatorios**: Checkbox

### Datos del Usuario

- **Nombre completo**: Input
- **Email de acceso**: Input
- **Cambiar contraseña**: Link a modal separado
