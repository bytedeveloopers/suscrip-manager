# Flujos de Autenticación - Gestor de Suscripciones

## Contrato API de Autenticación

### POST /api/auth/login

**Descripción**: Iniciar sesión con email y contraseña

**Request Body**:

```json
{
  "email": "string",
  "password": "string"
}
```

**Responses**:

- **200 OK**: Login exitoso
  ```json
  {
    "user": {
      "id": "<uuid|int>",
      "email": "string"
    }
  }
  ```
- **401 Unauthorized**: Credenciales inválidas
  ```json
  {
    "code": "INVALID_CREDENTIALS",
    "message": "Email o contraseña incorrectos"
  }
  ```

### GET /api/auth/me

**Descripción**: Obtener información del usuario autenticado actual

**Responses**:

- **200 OK**: Usuario autenticado
  ```json
  {
    "user": {
      "id": "<uuid|int>",
      "email": "string"
    }
  }
  ```
- **401 Unauthorized**: No hay sesión activa
  ```json
  {
    "code": "UNAUTHORIZED",
    "message": "No autenticado"
  }
  ```

### POST /api/auth/logout

**Descripción**: Cerrar sesión y destruir cookie de sesión

**Responses**:

- **204 No Content**: Logout exitoso (sin body)

## Reglas de Implementación

### Sesiones

- Guardar `owner_id` en `$_SESSION` al iniciar sesión
- Cookies con configuración:
  - `HttpOnly`: true
  - `SameSite`: Lax
  - `Secure`: false (solo para localhost)
  - `Lifetime`: 0 (sesión del navegador)

### CORS

- **Access-Control-Allow-Origin**: `http://localhost:3000` (específico, no wildcards)
- **Access-Control-Allow-Credentials**: true
- **Access-Control-Allow-Methods**: GET, POST, PATCH, DELETE, OPTIONS
- **Access-Control-Allow-Headers**: Content-Type, X-Requested-With, Authorization
- Responder OPTIONS requests con 204

### Frontend

- Todas las requests con `credentials: 'include'`
- Guard de autenticación: redirect a `/login` si 401 y no estás ya en `/login`
- Al login exitoso: navegar a `/`
- Al logout: destruir sesión y navegar a `/login`

## Flujo de Usuario Esperado

1. **Usuario no autenticado**:

   - Accede a cualquier ruta privada → redirect automático a `/login`
   - GET /api/auth/me → 401 UNAUTHORIZED

2. **Login exitoso**:

   - POST /api/auth/login → 200 con Set-Cookie
   - Frontend recibe user data → navegar a `/`
   - GET /api/auth/me → 200 con user data

3. **Refresh de página**:

   - GET /api/auth/me → 200 (mantiene sesión)
   - Permanece en ruta actual

4. **Logout**:
   - POST /api/auth/logout → 204
   - Cookie destruida
   - Redirect a `/login`
   - GET /api/auth/me → 401

## Credenciales de Prueba

- **Email**: `demo@ejemplo.com`
- **Password**: `demo123`

---

## 0. Flujo de Autenticación (PAR 0) - LEGACY

### Contrato API Auth

**GET /api/auth/me**

- Request: Solo cookies de sesión
- Success: `200 { user: { id: number, email: string } }`
- Error: `401 { code: "NOT_AUTHENTICATED" }`

### Reglas de Sesión

- **Cookies**: HttpOnly + SameSite=Lax + Secure (HTTPS en prod)
- **CORS**: Solo dominio del frontend autorizado
- **Session Storage**: `owner_id` en `$_SESSION['user_id']`
- **Duración**: 2 horas por defecto, renovable

### Flujo Frontend

1. **Carga Inicial**: Llamar `GET /api/auth/me` al iniciar app
2. **Guard de Rutas**: Si no autenticado → redirigir a `/login`
3. **Login**: Form → `POST /api/auth/login` → establecer estado global
4. **Logout**: Button → `POST /api/auth/logout` → limpiar estado → `/login`

### Estados de Autenticación

- `loading`: Verificando sesión inicial
- `authenticated`: Usuario válido en contexto
- `unauthenticated`: Sin sesión → mostrar login

## 1. Gestión de Cuentas/Apps que Pago (PAR 1)

### Contrato API Accounts

**GET /api/accounts**

- Request: Solo headers auth
- Success: `200 { accounts: [{ id, app_id, app_name, correo, costo_ciclo, ciclo, capacidad, proximo_pago, estado }], total, page, limit }`
- Error: `401 NOT_AUTHENTICATED`

**POST /api/accounts**

- Request: `{ app_id: number, correo: string, costo_ciclo: number, ciclo: 'mensual'|'anual', capacidad: number>=1, proximo_pago: 'YYYY-MM-DD', estado: 'activa'|'pausada' }`
- Success: `201 { account: {...}, message: "Cuenta creada exitosamente" }`
- Error: `400 { code: "ACCOUNT_DUPLICATE_EMAIL" | "INVALID_CAPACITY" | "INVALID_CYCLE" | "MISSING_FIELDS" }`

**PATCH /api/accounts/:id**

- Request: `{ correo?, costo_ciclo?, ciclo?, capacidad?, proximo_pago?, estado? }` (campos opcionales)
- Success: `200 { account: {...}, message: "Cuenta actualizada" }`
- Error: `404 NOT_FOUND` | `400 VALIDATION_ERROR` | `401 NOT_AUTHENTICATED`

**DELETE /api/accounts/:id**

- Request: Solo headers auth
- Success: `204` (sin body)
- Error: `404 NOT_FOUND` | `401 NOT_AUTHENTICATED`

### Reglas de Negocio

- **Unicidad**: (owner_id, app_id, correo) debe ser único
- **Capacidad**: Mínimo 1 usuario
- **Ciclo**: Solo 'mensual' o 'anual' válidos
- **Costo mensual**: Si ciclo='anual' → almacenar costo_ciclo/12 para reportes
- **Próximo pago**: Fecha cuando TÚ debes pagar la cuenta
- **Estado**: 'activa' (disponible para asignar) o 'pausada' (no disponible)

### Flujo Frontend

1. **Lista**: GET /api/accounts al cargar página
2. **Crear**: Modal → POST /api/accounts → actualizar lista
3. **Editar**: Modal → PATCH /api/accounts/:id → actualizar lista
4. **Eliminar**: Confirmación → DELETE /api/accounts/:id → quitar de lista
5. **Validación**: Client-side + mostrar errores del backend

## 2. Gestión de Clientes y Suscripciones (PAR 2)

### Contrato API - Clientes

**GET /api/clients?search=&page=&limit=**

- Request: Query params opcionales (search, page=1, limit=20)
- Success: `200 { data: [{ id, owner_id, name, email, phone, is_active, created_at, suscripciones_count?, proximo_pago? }], page, total, limit }`
- Error: `401 UNAUTHORIZED`

**POST /api/clients**

- Request: `{ name: string, phone?: string, email?: string, is_active: boolean = true }`
- Success: `201 { client: {...}, message: "Cliente creado exitosamente" }`
- Error: `422 { code: "VALIDATION_ERROR", errors: {...} }` | `401 UNAUTHORIZED`

**PATCH /api/clients/:id**

- Request: `{ name?, phone?, email?, is_active? }` (campos opcionales)
- Success: `200 { client: {...}, message: "Cliente actualizado" }`
- Error: `404 CLIENT_NOT_FOUND` | `422 VALIDATION_ERROR` | `401 UNAUTHORIZED`

**DELETE /api/clients/:id**

- Request: Solo headers auth
- Success: `204` (sin body)
- Error: `404 CLIENT_NOT_FOUND` | `409 { code: "CLIENT_HAS_SUBSCRIPTIONS", message: "Cliente tiene suscripciones activas" }` | `401 UNAUTHORIZED`

### Contrato API - Suscripciones

**POST /api/subscriptions**

- Request: `{ cliente_id: number, app_cuenta_id: number, precio_cliente: number, ciclo: 'mensual'|'anual', proximo_pago: 'YYYY-MM-DD', estado: 'al_dia'|'vencido'|'gracia' = 'al_dia' }`
- Success: `201 { subscription: {...}, message: "Suscripción creada exitosamente" }`
- Error:
  - `409 { code: "DUPLICATE_SUBSCRIPTION", message: "Cliente ya tiene suscripción a esta cuenta" }`
  - `422 { code: "CAPACITY_EXCEEDED", message: "Capacidad de la cuenta superada" }`
  - `404 { code: "CLIENT_NOT_FOUND" | "ACCOUNT_NOT_FOUND" }`
  - `422 { code: "VALIDATION_ERROR", errors: {...} }`

**PATCH /api/subscriptions/:id**

- Request: `{ app_cuenta_id?, precio_cliente?, ciclo?, proximo_pago?, estado? }` (campos opcionales)
- Success: `200 { subscription: {...}, message: "Suscripción actualizada" }`
- Error: `404 SUBSCRIPTION_NOT_FOUND` | `409 DUPLICATE_SUBSCRIPTION` | `422 CAPACITY_EXCEEDED` | `422 VALIDATION_ERROR`

**DELETE /api/subscriptions/:id**

- Request: Solo headers auth
- Success: `204` (sin body)
- Error: `404 SUBSCRIPTION_NOT_FOUND` | `401 UNAUTHORIZED`

**GET /api/clients/:id/subscriptions**

- Request: Solo headers auth
- Success: `200 { subscriptions: [{ id, app_cuenta_id, app_name, correo, precio_cliente, ciclo, proximo_pago, estado, created_at }] }`
- Error: `404 CLIENT_NOT_FOUND` | `401 UNAUTHORIZED`

### Reglas de Negocio

#### Clientes

- **name**: Requerido, mínimo 2 caracteres
- **email**: Formato válido si presente (opcional)
- **phone**: Opcional, formato libre
- **is_active**: Boolean, por defecto true

#### Suscripciones

- **Unicidad**: (owner_id, cliente_id, app_cuenta_id) debe ser único
- **Capacidad**: Contar suscripciones activas de app_cuenta_id. Si ocupados >= capacidad → CAPACITY_EXCEEDED
- **precio_cliente**: ≥ 0, puede ser diferente del costo_ciclo de la cuenta (tu margen)
- **ciclo**: 'mensual' o 'anual'
- **proximo_pago**: Fecha válida, timezone America/Guatemala
- **estado**: 'al_dia' (verde), 'vencido' (rojo), 'gracia' (amarillo)

#### Validaciones de Integridad

- **cliente_id**: Debe existir y pertenecer al owner
- **app_cuenta_id**: Debe existir, pertenecer al owner y estar 'activa'
- **Eliminación**: Cliente solo se puede eliminar si no tiene suscripciones activas

### Estados de Suscripción

- **al_dia**: Pago al corriente (badge verde)
- **vencido**: Pago atrasado (badge rojo)
- **gracia**: Período de gracia post-vencimiento (badge amarillo)

### Flujo Frontend

#### Gestión de Clientes

1. **Lista**: GET /api/clients al cargar, con búsqueda y paginación
2. **Crear**: Modal → POST /api/clients → refrescar lista + toast éxito
3. **Editar**: Modal → PATCH /api/clients/:id → actualizar fila + toast
4. **Eliminar**: Confirmar → DELETE /api/clients/:id → quitar de lista + toast

#### Gestión de Suscripciones

1. **Asignar App**:
   - Modal → elegir app_cuenta (correo) → definir precio_cliente, ciclo, próximo_pago
   - POST /api/subscriptions → refrescar chips cliente + toast
2. **Editar Suscripción**:
   - Modal → cambiar cuenta/correo, precio, fechas, estado
   - PATCH /api/subscriptions/:id → actualizar chips + toast
3. **Quitar Suscripción**:
   - Confirmar → DELETE /api/subscriptions/:id → quitar chip + toast

### Errores Estándar

- **UNAUTHORIZED** (401): Sin autenticación
- **VALIDATION_ERROR** (422): Datos inválidos + detalles
- **DUPLICATE_SUBSCRIPTION** (409): Ya existe (owner_id, cliente_id, app_cuenta_id)
- **CAPACITY_EXCEEDED** (422): Capacidad de cuenta superada
- **CLIENT_NOT_FOUND** / **ACCOUNT_NOT_FOUND** (404): Recurso no existe
- **CLIENT_HAS_SUBSCRIPTIONS** (409): No se puede eliminar cliente con suscripciones

## 2. Flujo de Registro de Cliente y Asignación de App - LEGACY

1. **Crear Cliente**

   - Registrar datos básicos: nombre, email, teléfono
   - Cliente queda en estado "sin suscripciones"

2. **Asignar App al Cliente**
   - Seleccionar app del catálogo (Netflix, Spotify, etc.)
   - Elegir cuenta propia que tiene capacidad disponible
   - Definir precio mensual para el cliente
   - Sistema calcula próximo pago (fecha inicio + 1 mes)
   - Suscripción queda activa

## 2. Flujo de Pago Múltiple

1. **Registro de Pago**

   - Seleccionar cliente y suscripción
   - **Elegir cantidad de meses** (1, 2, 3, 6, 12...)
   - Sistema calcula monto total (precio × meses)
   - Generar código de autorización único
   - Opcional: subir boleta/comprobante

2. **Actualización Automática**
   - Crear registro en tabla `payments`
   - Crear detalles por cada mes en `payment_details`
   - **Actualizar `next_payment_date`** sumando los meses pagados
   - Ejemplo: Si paga 3 meses, próximo pago se mueve +3 meses

## 3. Flujo de Vencimientos y Alertas

1. **Detección Diaria (CRON 9:00 AM)**

   - Buscar suscripciones con `next_payment_date` = hoy (COBRAR HOY)
   - Buscar suscripciones venciendo en próximos 7 días
   - Buscar suscripciones atrasadas (`next_payment_date` < hoy)

2. **Generación de Alertas**
   - Crear alertas en dashboard para usuario
   - Enviar email resumen diario con estadísticas
   - Marcar suscripciones vencidas (opcional)

## 4. Flujo de Gestión de Cuentas Propias

1. **Registrar Cuenta que Pagas**

   - App: Netflix, Spotify, etc.
   - Email/usuario de la cuenta
   - Costo mensual que tú pagas
   - Capacidad máxima de clientes
   - Próximo pago de TU cuenta

2. **Control de Capacidad**
   - Sistema controla que no asignes más clientes de los permitidos
   - Ejemplo: Netflix permite 4 usuarios → máximo 4 clientes
   - Dashboard muestra % de utilización por cuenta

## 5. Flujo de Reportes y Análisis

1. **Cálculo de Márgenes**

   - Costo total de tus cuentas por mes
   - Ingresos totales de clientes por mes
   - Margen = (Ingresos - Costos) / Costos × 100

2. **Reportes Filtrados**
   - Por período: mes específico o rango de fechas
   - Por app: solo Netflix, solo Spotify, etc.
   - Por cliente: historial de pagos específico
   - Export CSV para contabilidad externa

## 6. Estados de Suscripción

- **Activa**: Cliente al día con pagos
- **Próximo a vencer**: Faltan ≤7 días para próximo pago
- **Vencida**: Pasó la fecha de próximo pago
- **Suspendida**: Pausada manualmente por el usuario
- **Cancelada**: Terminada permanentemente

---

## PAR 3 - REGISTRO DE PAGOS

### Contrato API de Pagos

#### GET /api/payments

**Descripción**: Listar pagos del usuario con filtros y paginación

**Query Parameters**:

- `cliente_id` (opcional): ID del cliente para filtrar
- `desde` (opcional): Fecha desde (YYYY-MM-DD)
- `hasta` (opcional): Fecha hasta (YYYY-MM-DD)
- `page` (opcional, default=1): Número de página
- `limit` (opcional, default=20): Elementos por página

**Responses**:

- **200 OK**: Lista de pagos

  ```json
  {
    "data": [
      {
        "id": 1,
        "cliente_id": 2,
        "cliente_nombre": "Juan Pérez",
        "monto_total": 70.0,
        "meses_pagados": 4,
        "num_boleta": "B001-123456",
        "num_autorizacion": "AUTH789",
        "nota": "Pago adelantado",
        "pagado_at": "2025-10-28T18:30:00Z",
        "detalle": [
          {
            "subscription_id": 1,
            "app_nombre": "Netflix",
            "meses": 3,
            "monto": 45.0
          },
          {
            "subscription_id": 2,
            "app_nombre": "Spotify",
            "meses": 1,
            "monto": 25.0
          }
        ]
      }
    ],
    "page": 1,
    "limit": 20,
    "total": 1,
    "pages": 1
  }
  ```

- **401 Unauthorized**: No autenticado
  ```json
  {
    "code": "UNAUTHORIZED",
    "message": "Usuario no autenticado"
  }
  ```

#### POST /api/payments

**Descripción**: Registrar un nuevo pago con múltiples suscripciones

**Request Body**:

```json
{
  "cliente_id": 2,
  "items": [
    {
      "subscription_id": 1,
      "meses": 3,
      "monto": 45.0
    },
    {
      "subscription_id": 2,
      "meses": 1,
      "monto": 25.0
    }
  ],
  "num_boleta": "B001-123456",
  "num_autorizacion": "AUTH789",
  "nota": "Pago adelantado de 3 meses Netflix + 1 mes Spotify"
}
```

**Validaciones**:

- `cliente_id`: Requerido, debe existir y pertenecer al usuario
- `items`: Requerido, array no vacío
- `items[].subscription_id`: Requerido, debe existir, pertenecer al cliente y usuario
- `items[].meses`: Requerido, entero ≥ 1
- `items[].monto`: Requerido, decimal ≥ 0
- `num_boleta`: Opcional, único por usuario (si no es null)
- `num_autorizacion`: Opcional, único por usuario (si no es null)
- `nota`: Opcional, texto libre

**Responses**:

- **201 Created**: Pago registrado exitosamente

  ```json
  {
    "id": 1,
    "cliente_id": 2,
    "cliente_nombre": "Juan Pérez",
    "monto_total": 70.0,
    "meses_pagados": 4,
    "num_boleta": "B001-123456",
    "num_autorizacion": "AUTH789",
    "pagado_at": "2025-10-28T18:30:00Z",
    "message": "Pago registrado exitosamente. Se actualizaron 2 suscripciones."
  }
  ```

- **401 Unauthorized**: No autenticado

  ```json
  {
    "code": "UNAUTHORIZED",
    "message": "Usuario no autenticado"
  }
  ```

- **404 Not Found**: Cliente o suscripción no encontrada

  ```json
  {
    "code": "CLIENT_OR_SUBSCRIPTION_NOT_FOUND",
    "message": "Cliente o una de las suscripciones no fue encontrada"
  }
  ```

- **409 Conflict**: Duplicado de número de boleta

  ```json
  {
    "code": "DUPLICATE_BOLETA",
    "message": "El número de boleta ya existe para este usuario",
    "field": "num_boleta"
  }
  ```

- **409 Conflict**: Duplicado de número de autorización

  ```json
  {
    "code": "DUPLICATE_AUTORIZACION",
    "message": "El número de autorización ya existe para este usuario",
    "field": "num_autorizacion"
  }
  ```

- **422 Validation Error**: Error de validación
  ```json
  {
    "code": "VALIDATION_ERROR",
    "message": "Errores de validación en los datos enviados",
    "details": {
      "items": "Debe incluir al menos una suscripción",
      "items.0.meses": "Los meses deben ser mayor o igual a 1",
      "items.1.monto": "El monto debe ser mayor o igual a 0"
    }
  }
  ```

### Reglas de Negocio de Pagos

#### Unicidad por Usuario

- `(owner_id, num_boleta)` debe ser único en la tabla `pagos`
- `(owner_id, num_autorizacion)` debe ser único en la tabla `pagos`
- Los valores `NULL` no participan en la restricción de unicidad

#### Avance de Fechas por Suscripción

Cuando se registra un pago, se actualiza `proximo_pago` de cada suscripción:

**Cálculo según ciclo**:

- **Mensual**: Sumar `meses` meses a `proximo_pago`
- **Anual**: Sumar `meses * 12` meses a `proximo_pago`

**Regla de fin de mes**:
Si el día resultante no existe en el mes destino (ej: 31 → febrero), usar el último día del mes.

Ejemplos:

- 31 de enero + 1 mes = 28/29 de febrero (según año bisiesto)
- 30 de enero + 1 mes = 28/29 de febrero
- 15 de enero + 1 mes = 15 de febrero (sin cambios)

#### Cálculos Automáticos

- `monto_total` = suma de `monto` de todos los items
- `meses_pagados` = suma de `meses` de todos los items

### Estados de Suscripción después del Pago

Después de registrar un pago exitoso:

- **Activa**: Si `proximo_pago` > fecha actual
- **Próximo a vencer**: Si faltan ≤7 días para `proximo_pago`
- **Vencida**: Si `proximo_pago` < fecha actual (no debería pasar tras pago)

## Contrato API de Resumen (Dashboard)

### GET /api/summary

**Descripción**: Obtener resumen de cobros y cuentas por pagar para Dashboard

**Parámetros de Query** (opcionales):

- `desde`: YYYY-MM-DD - Fecha de inicio del rango
- `hasta`: YYYY-MM-DD - Fecha final del rango

**Nota**: Si no se especifican parámetros, se calculan relativos a HOY en timezone America/Guatemala

**Response 200 OK**:

```json
{
  "tz": "America/Guatemala",
  "hoy": "2025-10-29",
  "cobrar_hoy": [
    {
      "cliente_id": 1,
      "cliente_nombre": "Juan Pérez",
      "app": "Netflix",
      "correo": "cuenta@netflix.com",
      "subscription_id": 10,
      "proximo_pago": "2025-10-29",
      "precio_cliente": 35.0
    }
  ],
  "proximos_7_dias": [
    {
      "cliente_id": 2,
      "cliente_nombre": "Ana García",
      "app": "Amazon Prime",
      "correo": "ana@prime.com",
      "subscription_id": 11,
      "proximo_pago": "2025-10-31",
      "precio_cliente": 30.0
    }
  ],
  "atrasados": [
    {
      "cliente_id": 3,
      "cliente_nombre": "Luis Rodríguez",
      "app": "Netflix",
      "correo": "luis@netflix.com",
      "subscription_id": 12,
      "proximo_pago": "2025-10-20",
      "dias_atraso": 9,
      "precio_cliente": 35.0
    }
  ],
  "cuentas_por_pagar": {
    "hoy": [
      {
        "account_id": 5,
        "app": "Netflix",
        "correo": "admin@netflix.com",
        "proximo_pago": "2025-10-29",
        "costo_mensual": 98.0
      }
    ],
    "proximos_7_dias": [
      {
        "account_id": 7,
        "app": "Spotify",
        "correo": "admin@spotify.com",
        "proximo_pago": "2025-11-02",
        "costo_mensual": 35.0
      }
    ],
    "atrasadas": [
      {
        "account_id": 8,
        "app": "Disney+",
        "correo": "admin@disney.com",
        "proximo_pago": "2025-10-15",
        "dias_atraso": 14,
        "costo_mensual": 45.0
      }
    ]
  },
  "kpis": {
    "total_cobrar_hoy": 70.0,
    "total_prox_7": 95.0,
    "total_atrasados": 35.0,
    "cuentas_pagar_hoy": 98.0,
    "cuentas_pagar_prox_7": 35.0,
    "cuentas_pagar_atrasadas": 45.0
  }
}
```

**Response 401 Unauthorized**:

```json
{
  "code": "UNAUTHORIZED",
  "message": "No autenticado"
}
```

### Reglas de Negocio - Resumen Dashboard

#### Definiciones de Rangos de Fechas

- **HOY**: Fecha del servidor en timezone America/Guatemala
- **Próximos 7 días**: Desde mañana (HOY + 1) hasta HOY + 7 (incluye ambos extremos)
- **Atrasados**: Cualquier fecha anterior a HOY (`proximo_pago < HOY`)

#### Filtros Aplicados

- Siempre filtrar por `owner_id` de la sesión actual
- No incluir clientes con estado 'suspendido' o 'pausado'
- No incluir cuentas con estado 'suspendida' o 'pausada'

#### Cálculos Especiales

- **costo_mensual**: Para cuentas con ciclo anual, prorratear (costo_anual / 12)
- **dias_atraso**: DATEDIFF(HOY, proximo_pago) para registros atrasados

#### Consultas SQL (pistas de implementación)

**Cobrar hoy (cliente_suscripciones)**:

```sql
WHERE owner_id = :owner
  AND estado != 'suspendido'
  AND proximo_pago = :hoy
```

**Próximos 7 días**:

```sql
WHERE owner_id = :owner
  AND estado != 'suspendido'
  AND proximo_pago BETWEEN :maniana AND :hoy_plus_7
```

**Atrasados**:

```sql
WHERE owner_id = :owner
  AND estado != 'suspendido'
  AND proximo_pago < :hoy
```

**Cuentas por pagar** (similares con app_cuentas)

## Contrato API de Reportes (PAR 6)

### GET /api/reports/ingresos

**Descripción**: Obtener reporte de ingresos filtrado y/o agrupado

**Parámetros de Query**:

- `desde`: YYYY-MM-DD (requerido) - Fecha de inicio del período
- `hasta`: YYYY-MM-DD (requerido) - Fecha de fin del período
- `app_id`: number (opcional) - ID de app para filtrar
- `cliente_id`: number (opcional) - ID de cliente para filtrar
- `group_by`: 'none'|'day'|'app'|'cliente' (default: 'none') - Tipo de agrupación
- `page`: number (opcional, default: 1) - Número de página (solo para group_by=none)
- `limit`: number (opcional, default: 20) - Elementos por página (solo para group_by=none)

**Response 200 OK** (group_by=none):

```json
{
  "filtros": {
    "desde": "2025-10-01",
    "hasta": "2025-10-31",
    "app_id": null,
    "cliente_id": null,
    "group_by": "none"
  },
  "data": [
    {
      "pago_id": 123,
      "pagado_at": "2025-10-05 11:32:00",
      "cliente_id": 7,
      "cliente_nombre": "Juan Pérez",
      "app": "Netflix",
      "correo": "net1@mail.com",
      "meses": 2,
      "monto": 70.0,
      "num_boleta": "B-00123",
      "num_autorizacion": null
    }
  ],
  "totales": {
    "registros": 14,
    "monto_total": 845.0
  },
  "page": 1,
  "limit": 20,
  "total": 14
}
```

**Response 200 OK** (group_by=day):

```json
{
  "filtros": {
    "desde": "2025-10-01",
    "hasta": "2025-10-31",
    "group_by": "day"
  },
  "data": [
    {
      "fecha": "2025-10-05",
      "registros": 3,
      "monto_total": 195.0
    },
    {
      "fecha": "2025-10-12",
      "registros": 8,
      "monto_total": 420.0
    }
  ],
  "totales": {
    "registros": 14,
    "monto_total": 845.0
  }
}
```

**Response 200 OK** (group_by=app):

```json
{
  "filtros": {
    "desde": "2025-10-01",
    "hasta": "2025-10-31",
    "group_by": "app"
  },
  "data": [
    {
      "app": "Netflix",
      "registros": 8,
      "monto_total": 520.0
    },
    {
      "app": "Spotify",
      "registros": 6,
      "monto_total": 325.0
    }
  ],
  "totales": {
    "registros": 14,
    "monto_total": 845.0
  }
}
```

**Response 200 OK** (group_by=cliente):

```json
{
  "filtros": {
    "desde": "2025-10-01",
    "hasta": "2025-10-31",
    "group_by": "cliente"
  },
  "data": [
    {
      "cliente_id": 7,
      "cliente_nombre": "Juan Pérez",
      "registros": 5,
      "monto_total": 285.0
    },
    {
      "cliente_id": 12,
      "cliente_nombre": "Ana García",
      "registros": 9,
      "monto_total": 560.0
    }
  ],
  "totales": {
    "registros": 14,
    "monto_total": 845.0
  }
}
```

**Response 400 Bad Request** - Errores de validación:

```json
{
  "code": "VALIDATION_ERROR",
  "message": "Errores en los filtros",
  "details": {
    "desde": "Fecha de inicio es requerida",
    "hasta": "Fecha de fin debe ser posterior a fecha de inicio"
  }
}
```

**Response 400 Bad Request** - Rango muy amplio:

```json
{
  "code": "RANGE_TOO_WIDE",
  "message": "El rango de fechas no puede ser mayor a 365 días. Selecciona un período más corto."
}
```

**Response 401 Unauthorized**:

```json
{
  "code": "UNAUTHORIZED",
  "message": "No autenticado"
}
```

### GET /api/reports/export.csv

**Descripción**: Exportar reporte de ingresos a CSV con los mismos filtros

**Parámetros de Query**: Los mismos que `/api/reports/ingresos` excepto `page` y `limit`

**Response 200 OK**:

- Content-Type: `text/csv; charset=utf-8`
- Content-Disposition: `attachment; filename="reporte_ingresos_YYYY-MM-DD_a_YYYY-MM-DD.csv"`

**Columnas CSV según agrupación**:

**group_by=none** (detalle):

```
Fecha,Cliente,App,Correo,Meses,Monto,Boleta,Autorizacion
2025-10-05 11:32:00,Juan Pérez,Netflix,net1@mail.com,2,70.00,B-00123,
2025-10-12 09:15:00,Ana García,Spotify,spot1@mail.com,1,25.00,B-00124,AUTH-789
```

**group_by=day**:

```
Fecha,Registros,MontoTotal
2025-10-05,3,195.00
2025-10-12,8,420.00
```

**group_by=app**:

```
App,Registros,MontoTotal
Netflix,8,520.00
Spotify,6,325.00
```

**group_by=cliente**:

```
Cliente,Registros,MontoTotal
Juan Pérez,5,285.00
Ana García,9,560.00
```

**Response 401 Unauthorized**: Mismo formato que JSON API

### Reglas de Negocio - Reportes

#### Validaciones de Filtros

- **desde/hasta**: Ambas fechas son requeridas y deben ser válidas (YYYY-MM-DD)
- **Orden cronológico**: `desde` ≤ `hasta`
- **Rango máximo**: No más de 365 días entre `desde` y `hasta`
- **app_id/cliente_id**: Si se envían, deben ser enteros válidos y pertenecer al owner
- **group_by**: Solo valores permitidos: 'none', 'day', 'app', 'cliente'

#### Filtros Aplicados

- Siempre filtrar por `owner_id` de la sesión actual
- Fechas: `pagado_at BETWEEN desde 00:00:00 AND hasta 23:59:59` en timezone America/Guatemala
- Si `app_id` especificado: JOIN con app_cuentas y apps para filtrar
- Si `cliente_id` especificado: filtrar directamente por cliente

#### Agrupaciones

- **none**: Registros individuales por cada item de pago (pago_detalle)
- **day**: Agrupar por DATE(pagado_at), sumar montos y contar registros
- **app**: Agrupar por app.name, sumar montos y contar registros
- **cliente**: Agrupar por cliente (id, nombre), sumar montos y contar registros

#### Paginación

- Solo aplica para `group_by=none` (registros detalle)
- Para agrupaciones (day/app/cliente): devolver todos los resultados sin paginación
- Máximo 1000 registros por consulta agrupada (límite de seguridad)

#### Timezone y Formato

- Todas las fechas en timezone America/Guatemala
- Números con precisión de 2 decimales
- CSV con codificación UTF-8 y BOM para compatibilidad con Excel

### Consultas SQL Base (Guías de Implementación)

**Consulta detalle (group_by=none)**:

```sql
SELECT
  p.id as pago_id,
  p.payment_date as pagado_at,
  c.id as cliente_id,
  c.name as cliente_nombre,
  a.name as app,
  ac.email as correo,
  pd.months_paid as meses,
  pd.amount as monto,
  p.num_boleta,
  p.num_autorizacion
FROM pagos p
JOIN pago_detalle pd ON p.id = pd.pago_id
JOIN cliente_suscripciones cs ON pd.cliente_suscripcion_id = cs.id
JOIN clientes c ON p.cliente_id = c.id
JOIN app_cuentas ac ON cs.app_cuenta_id = ac.id
JOIN apps a ON ac.app_id = a.id
WHERE p.owner_id = :owner_id
  AND p.payment_date BETWEEN :desde AND :hasta
  [AND a.id = :app_id]
  [AND c.id = :cliente_id]
ORDER BY p.payment_date DESC, p.id DESC
```

**Consulta agrupada por día**:

```sql
SELECT
  DATE(p.payment_date) as fecha,
  COUNT(pd.id) as registros,
  SUM(pd.amount) as monto_total
FROM pagos p
JOIN pago_detalle pd ON p.id = pd.pago_id
[...JOINs para filtros...]
WHERE p.owner_id = :owner_id
  AND p.payment_date BETWEEN :desde AND :hasta
GROUP BY DATE(p.payment_date)
ORDER BY fecha ASC
```

---

## PAR 7: Job Diario Automatizado

### Descripción
Sistema de procesamiento diario automatizado que clasifica suscripciones, actualiza estados, genera alertas y mantiene cache del dashboard.

### Componentes Principales

#### 1. Script CLI Principal
- **Archivo**: `backend/cron/daily.php`
- **Función**: Ejecutar el flujo completo para todos los owners
- **Horario**: Diario 09:00 America/Guatemala
- **Salida**: JSON con resumen de ejecución

#### 2. Endpoint de Pruebas (Admin)
- **Ruta**: `POST /api/admin/run-daily`
- **Función**: Ejecutar job solo para el owner en sesión
- **Seguridad**: Restringido a localhost o usuarios admin

#### 3. Tablas de Apoyo

##### cron_runs
```sql
CREATE TABLE cron_runs (
  id int NOT NULL AUTO_INCREMENT,
  run_date date NOT NULL,
  started_at datetime NOT NULL,
  finished_at datetime DEFAULT NULL,
  result_json text,
  owner_scope enum('all','single') NOT NULL DEFAULT 'all',
  PRIMARY KEY (id),
  UNIQUE KEY unique_run (run_date, owner_scope)
);
```

##### alerts
```sql
CREATE TABLE alerts (
  id int NOT NULL AUTO_INCREMENT,
  owner_id int NOT NULL,
  type enum('LOSS','CAPACITY','DUE') NOT NULL,
  ref_id int DEFAULT NULL,
  message text NOT NULL,
  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_owner_type_date (owner_id, type, created_at),
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### Reglas de Negocio

#### 1. Zona Horaria
- **Todas las fechas**: America/Guatemala
- **"HOY"**: Medianoche GT del día actual
- **Próximos 7 días**: [HOY+1, HOY+7]

#### 2. Estados de Suscripciones
```php
// Actualización de estados en cliente_suscripciones
'vencido'  => proximo_pago < HOY
'al_dia'   => proximo_pago >= HOY  
'gracia'   => proximo_pago = AYER AND dias_gracia = 1 (opcional)
```

#### 3. Alertas de Rentabilidad
- **LOSS**: Cuentas con margen < 0 o breakeven > capacidad
- **CAPACITY**: seats_ocupados == capacidad
- **DUE**: Suscripciones próximas a vencer (opcional)

#### 4. Idempotencia
- **Verificación**: `cron_runs` con `UNIQUE(run_date, owner_scope)`
- **Comportamiento**: Si ya ejecutó para HOY, retorna "already ran"
- **Override**: CLI con flag `--force` permite re-ejecutar

### API Endpoints

#### POST /api/admin/run-daily
Ejecutar job diario para owner en sesión (solo pruebas).

**Request**:
```json
{
  "force": false
}
```

**Response 200**:
```json
{
  "ok": true,
  "date": "2025-10-29",
  "owner_id": 1,
  "suscripciones_actualizadas": 25,
  "alerts_creadas": 3,
  "email_enviado": true,
  "execution_time": "1.2s",
  "already_ran": false
}
```

**Response 403**:
```json
{
  "error": "Acceso denegado - Solo admin o localhost"
}
```

### Flujo de Procesamiento

#### 1. Clasificación de Suscripciones
```php
// Para cada owner_id
$today = Dates::todayGT();

// Actualizar estados
UPDATE cliente_suscripciones 
SET estado = 'vencido' 
WHERE owner_id = :owner AND proximo_pago < :today;

UPDATE cliente_suscripciones 
SET estado = 'al_dia' 
WHERE owner_id = :owner AND proximo_pago >= :today;
```

#### 2. Generación de Alertas
```php
// Alertas de pérdida (PAR 5)
foreach ($cuentas_en_perdida as $cuenta) {
    INSERT INTO alerts (owner_id, type, ref_id, message) 
    VALUES (:owner, 'LOSS', :cuenta_id, :mensaje);
}

// Alertas de capacidad
foreach ($cuentas_limite as $cuenta) {
    INSERT INTO alerts (owner_id, type, ref_id, message) 
    VALUES (:owner, 'CAPACITY', :cuenta_id, :mensaje);
}
```

#### 3. Cache del Dashboard (Opcional)
- Actualizar totales pre-calculados para PAR 4
- O mantener cálculo en tiempo real (decisión documentada)

#### 4. Notificación Email (Opcional)
```php
// Solo si SMTP configurado
if ($smtp_enabled) {
    $resumen = [
        'cobrar_hoy' => $counts['hoy'],
        'proximos_7' => $counts['proximos'],
        'atrasados' => $counts['atrasados'],
        'cuentas_perdida' => $alerts['LOSS']
    ];
    
    EmailService::sendDailyReport($owner_id, $resumen);
}
```

### Salida del CLI

#### Ejecución Normal
```json
{
  "date": "2025-10-29",
  "owners": 3,
  "suscripciones_actualizadas": 142,
  "alerts": 7,
  "emails_enviados": 2,
  "execution_time": "3.4s",
  "already_ran": false
}
```

#### Ya Ejecutado
```json
{
  "date": "2025-10-29",
  "message": "Job already ran today",
  "last_run": "2025-10-29 09:00:15",
  "already_ran": true
}
```

#### Error
```json
{
  "date": "2025-10-29",
  "error": "Database connection failed",
  "execution_time": "0.1s",
  "success": false
}
```

### Configuración de Despliegue

#### Hostinger (Producción)
```bash
# Crontab entry
0 9 * * * /usr/bin/php /home/USER/domains/DOMAIN/public_html/suscrip-manager/backend/cron/daily.php >> /home/USER/cron.log 2>&1

# Verificar timezone
php -r "echo date_default_timezone_get();" # Debe ser America/Guatemala
```

#### Windows (Desarrollo)
```batch
# Programador de tareas - Diario 09:00
Programa: C:\xampp\php\php.exe
Argumentos: C:\xampp\htdocs\suscrip-manager\backend\cron\daily.php
```

### Comandos de Prueba

#### Ejecución Manual
```bash
# Normal
php backend/cron/daily.php

# Forzar re-ejecución
php backend/cron/daily.php --force

# Debug verbose
php backend/cron/daily.php --debug
```

#### Verificación de Resultados
```sql
-- Estados actualizados
SELECT estado, COUNT(*) 
FROM cliente_suscripciones 
WHERE owner_id = 1 
GROUP BY estado;

-- Alertas del día
SELECT type, COUNT(*) 
FROM alerts 
WHERE owner_id = 1 AND DATE(created_at) = CURDATE() 
GROUP BY type;

-- Última ejecución
SELECT * 
FROM cron_runs 
WHERE run_date = CURDATE() 
ORDER BY started_at DESC 
LIMIT 1;
```
