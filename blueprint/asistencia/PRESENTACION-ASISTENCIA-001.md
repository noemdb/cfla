# Presentación del módulo de asistencia

**Identificador:** PRESENTACION-ASISTENCIA-001
**Fecha:** 2026-12-01
**Archivo:** `docs/infografia/flujoAsistenciaControlPersonal.html`
**Slug:** `asistencia-control-personal`
**URL:** `/app/planning/diagram/flow/asistencia-control-personal`
**Hub:** `/app/planning/flow`

## Propósito

Infografía navegable (11 diapositivas) que explica el módulo de asistencia reimplementado en `cfla`: autorización, importación CSV, horarios, reportes/PDF, gestión de personal, permisos y observaciones, esquema de datos y estado de implementación.

## Estructura de la presentación

| Diapositiva | Contenido |
|---|---|
| 1 · Portada | Alcance, stack y cifras clave (18 horarios, 5 fases, 67 pruebas, 7 rutas). |
| 2 · Panorama | Qué resuelve y qué queda fuera del MVP. |
| 3 · Arquitectura | Capas HTTP/Livewire → servicios → persistencia y mapa de rutas. |
| 4 · Autorización | Gate `manage-attendance`, Concesión del flag y redirecciones de login. |
| 5 · Importación CSV | Flujo subir → previsualizar → confirmar → verificar y defectos corregidos. |
| 6 · Horarios | Jerarquía de cinco niveles, baja lógica y asignación por rol vigente. |
| 7 · Reportes | Formatos grupal, personal y PDF matricial `H.ENT / H.SAL`. |
| 8 · Gestión de personal | Pestañas de trabajadores, roles y cargos; campos mínimos y flags. |
| 9 · Permisos y observaciones | Reglas aprobadas y auditoría. |
| 10 · Datos | Tablas, claves, índices y portabilidad de migraciones. |
| 11 · Estado | Entregado y pendiente de la Fase 6. |

## Convención de publicación

El servicio `App\Services\Planning\FlowDiagramService` descubre automáticamente los archivos `docs/infografia/flujo{Studly}.html`. El nombre `flujoAsistenciaControlPersonal.html` se convierte en el slug `asistencia-control-personal` mediante `Str::kebab`.

Los metadatos de la tarjeta (título, descripción, badge, orden, color, etiquetas, categoría, duración y audiencia) se registran en `describe()` dentro de `FlowDiagramService.php`.

## Navegación

- Botones *Anterior* / *Siguiente* y flechas del teclado.
- Indicadores de progreso y contador de diapositivas.
- Desde `/app/planning/flow` se abre en pestaña nueva; también existe un modal de vista previa con iframe.
- `@media print` muestra todas las diapositivas como páginas.

## Mantenimiento

Al cambiar el módulo, actualizar:

1. Las cifras de la portada (rutas, pruebas, horarios).
2. El mapa de rutas de la diapositiva 3.
3. La tabla de estados de la diapositiva 11.

No requiere `npm run build`: es un documento HTML estático servido por `FlowDiagramController` con cabeceras anti-caché.

## Verificación

- `php8.2 artisan test --filter=FlowDiagramTest` → 29 pruebas, 93 aserciones, verdes.
- Incluye dos pruebas específicas: la tarjeta aparece en el hub y el archivo se sirve con `text/html`.
