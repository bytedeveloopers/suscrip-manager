# Decisiones Técnicas - Sistema de Suscripciones

## Stack Tecnológico Seleccionado

### Frontend: React + Vite + Tailwind

**¿Por qué React SPA?**

- SPA moderna con excelente UX
- Componentes reutilizables para UI consistente
- Ecosystem maduro con muchas librerías
- Fácil de desplegar como archivos estáticos en Hostinger

**¿Por qué Vite sobre Create React App?**

- Build mucho más rápido
- Hot reload instantáneo en desarrollo
- Bundle size optimizado para producción
- Configuración más simple y flexible

**¿Por qué Tailwind CSS?**

- Desarrollo de UI más rápido
- Consistencia visual automática
- No requiere escribir CSS custom
- Excelente para prototipado rápido
- Bundle final solo incluye clases usadas

### Backend: PHP + MySQL + Sesiones

**¿Por qué PHP en lugar de Node.js?**

- Hostinger tiene soporte PHP nativo y optimizado
- No requiere configuración especial de servidor
- Ecosystem PHP maduro para web tradicional
- Menor costo computacional en hosting compartido
- Fácil debugging en producción

**¿Por qué MySQL sobre PostgreSQL?**

- Hostinger incluye MySQL en todos los planes
- No hay costo adicional por base de datos
- Suficiente para el volumen de datos esperado
- Ecosystem PHP tiene excelente soporte MySQL

**¿Por qué Sesiones PHP sobre JWT?**

- Más seguro para aplicación interna/personal
- No requiere manejo complejo de tokens
- Hostinger maneja sesiones de forma nativa
- Menor complejidad de implementación
- Logout real (no depende de client-side)

### Arquitectura de Despliegue

**¿Por qué Hostinger sobre VPS/Cloud?**

- Costo mínimo: solo hosting + dominio
- Mantenimiento cero del servidor
- MySQL, PHP y CRON incluidos
- SMTP del hosting incluido
- Backup automático incluido
- SSL gratuito con certificado

**¿Por qué CRON sobre WebHooks/Queue?**

- Hostinger tiene CRON jobs incluidos
- No requiere servicios externos (Redis, etc.)
- Suficiente para recordatorios diarios simples
- Configuración directa en hPanel
- Logs integrados en el hosting

## Decisiones de Arquitectura

### Estructura Monorepo

- **Pro**: Codigo frontend y backend en un repositorio
- **Pro**: Fácil de sincronizar cambios entre ambos
- **Pro**: Deploy coordinado de versiones
- **Contra**: Repositorio más grande
- **Decisión**: Los pros superan contras para proyecto personal

### Multi-Tenant con owner_id

- Cada usuario puede tener múltiples clientes
- Filtro automático por owner_id en todas las queries
- Permite escalar a múltiples usuarios del sistema
- Base de datos compartida pero datos aislados

### Pago de Múltiples Meses

- Sistema permite pagar 1, 2, 3... N meses de una vez
- Se actualiza automáticamente next_payment_date
- Se crean registros detallados por cada mes pagado
- Facilita gestión de clientes que prefieren pago trimestral/semestral

### Códigos de Autorización Únicos

- Cada pago genera código alfanumérico único
- Útil para referencia en comunicación con clientes
- Permite búsqueda rápida de pagos específicos
- Profesionaliza el proceso de cobranza

## Limitaciones Aceptadas

### Sin Real-Time

- No hay WebSockets ni actualizaciones en vivo
- El usuario debe refrescar para ver cambios
- **Justificación**: Para uso personal/pequeño negocio es suficiente

### Sin Autenticación Compleja

- No hay roles/permisos granulares
- No hay 2FA ni OAuth
- **Justificación**: Usuario único o pocos usuarios de confianza

### Sin Notificaciones Push

- Solo email y alertas en dashboard
- No hay notificaciones móviles
- **Justificación**: Email es suficiente para recordatorios diarios

### Sin Mobile App Nativa

- Solo web responsiva
- **Justificación**: Funcionalidad principalmente de escritorio

## Optimizaciones para Hostinger

### Frontend Estático

- Build se sube como archivos HTML/JS/CSS estáticos
- Apache sirve directamente sin procesamiento
- Máxima velocidad y mínimo uso de recursos

### Backend Optimizado

- Conexiones PDO reutilizadas
- Queries optimizadas con índices apropiados
- Sesiones en archivos (no base de datos)
- Mínimo uso de memoria por request

### Base de Datos Ligera

- Tablas normalizadas pero no sobre-optimizadas
- Índices solo donde son necesarios
- Sin triggers ni stored procedures complejos
- Tamaño pequeño para planes básicos de hosting

Esta arquitectura balancea funcionalidad, costo, mantenimiento y facilidad de despliegue para un negocio pequeño de suscripciones.
