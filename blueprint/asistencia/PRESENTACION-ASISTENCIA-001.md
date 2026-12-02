# Presentación del módulo de asistencia

**Identificador:** PRESENTACION-ASISTENCIA-001
**Fecha:** 2026-12-01
**Archivo:** `docs/infografia/flujoAsistenciaControlPersonal.html`
**Slug:** `asistencia-control-personal`
**URL:** `/app/planning/diagram/flow/asistencia-control-personal`
**Hub:** `/app/planning/flow`

## Propósito

Infografía navegable (11 diapositivas) que explica el módulo de asistencia en **lenguaje sencillo**, sin identificadores técnicos: quién puede entrar, cómo se cargan las marcaciones, cómo se organizan los horarios, cómo se consultan y se imprimen los resultados, cómo se gestiona el personal y qué sigue pendiente.

Sigue exactamente el mismo patrón que las demás presentaciones de `docs/infografia`: mismo `<head>` (Tailwind precompilado y estilos del deck), misma barra superior, botones laterales, barra de progreso con segmentos, contador, atajos de teclado, vista imprimible y mismo script de navegación.

## Estructura de la presentación

| Diapositiva | Contenido |
|---|---|
| 1 · Portada | "Asistencia del Personal: marcas, horarios y reportes", cifras sencillas y tarjeta del usuario `admon` (gestor de formatos de asistencia), con la nota de que la contraseña se entrega por un canal seguro y que el usuario puede modificar la información de la mayoría de los usuarios del sistema. |
| 2 · Panorama | Qué hace y qué no hace el módulo. |
| 3 · Cómo está organizado | Tres áreas: cargar, organizar horarios y consultar. |
| 4 · Quién puede entrar | Personas autorizadas y página de bienvenida. |
| 5 · Cargar marcaciones | Elegir archivo, revisar, confirmar y ver resultado. |
| 6 · Horarios | Cómo se organizan y cómo se asignan a las personas. |
| 7 · Ver y compartir | Reportes por día, por persona y formato para imprimir. |
| 8 · Gestión del personal | Personas, roles, cargos y listas claras. |
| 9 · Permisos y observaciones | Notas para explicar situaciones, sin cambiar las horas. |
| 10 · Información guardada | Dónde queda cada dato y por qué no se borra nada. |
| 11 · Qué sigue | Lo que está listo y los próximos pasos. |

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
