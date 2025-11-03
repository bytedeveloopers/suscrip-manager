# Frontend - React SPA

## Tecnologías

- React 18
- Vite
- TypeScript
- Tailwind CSS
- React Router

## Desarrollo Local

```bash
# Instalar dependencias
npm install

# Modo desarrollo
npm run dev

# Build para producción
npm run build

# Vista previa del build
npm run preview
```

## Variables de Entorno

Copiar `.env.example` a `.env` y configurar:

- `VITE_API_BASE_URL`: URL del backend PHP
- `VITE_APP_NAME`: Nombre de la aplicación

## Despliegue en Hostinger

1. Ejecutar `npm run build`
2. Subir contenido de `dist/` al directorio raíz del dominio
3. Subir `_deploy/.htaccess` para habilitar rutas SPA

## Estructura de Páginas

- **Dashboard**: Resumen de cobros y alertas
- **Clientes**: Gestión de clientes y asignaciones
- **Cuentas**: Cuentas/correos que pagas (capacidad, costo)
- **Cobros**: Registro de pagos y boletas
- **Reportes**: Filtros y exportación CSV
- **Ajustes**: Configuración de moneda y zona horaria
