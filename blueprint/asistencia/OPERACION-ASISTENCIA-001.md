# Operación del módulo de asistencia

**Identificador:** OPERACION-ASISTENCIA-001
**Complemento de:** `PLAN-ASISTENCIA-001.md` (fases 1–4 implementadas)
**Fecha:** 2026-11-28
**Público:** administración y personal operativo que carga marcaciones

## 1. Acceso

- La ruta base es `/admon/attendance`.
- Pueden entrar **únicamente** usuarios con `is_attendance = true`. Ser administrador (`is_admin=true`) no basta: debe marcarse también el flag.
- Un usuario con `is_attendance` **no** obtiene acceso a otras funciones administrativas.
- Si el usuario no tiene ningún otro rol (ni admin, ni diagnóstico, ni docente, etc.), el login lo redirige directamente a `/admon/attendance`. Los administradores siguen yendo a `/admin`.
- La misma redirección aplica si un usuario con sesión activa vuelve a visitar `/login` (middleware `guest`). Si aún ves la raíz, cierra sesión y vuelve a entrar.
- Si un usuario autenticado **no tiene ningún rol ni módulo asignado**, el destino por defecto es `/welcome` (ruta `welcome`), una página que explica su situación y ofrece enlaces a su perfil y al cierre de sesión. Antes estos usuarios caían en la raíz `/`.
- El flag se otorga en `Admin > Usuarios > pestaña Asistencia`, solo desde una cuenta administradora. El cambio queda registrado en la bitácora como `attendance_access_changed`.

## 2. Contrato del CSV

El archivo se lee por posición de columna; la primera fila se descarta como encabezado.

| Posición | Contenido | Ejemplo | Observaciones |
|---|---|---|---|
| 0 | Usuario del dispositivo | `'CCORTEZ` | El apóstrofo inicial se elimina |
| 1 | `work_id` | `1024` | Debe ser numérico ≥ 1 y existir en `users.work_id` |
| 2 | Tarjeta | `'T-77` | El apóstrofo inicial se elimina |
| 3 | Fecha | `2026-11-20` | Formato estricto `Y-m-d` |
| 4 | Hora | `08:05:00` o `08:05` | Se normaliza a `H:i:s` |
| 5 | Entrada/salida | `IN` / `OUT` | Define el emparejamiento en reportes |
| 6 | Código de evento | `30038` | `30038` = Huella Dactilar; otro = Otros |

- Delimitadores soportados: `,` y `;`.
- Codificaciones soportadas: UTF-8, ISO-8859-1 y Windows-1252.
- No se aceptan filas incompletas, fechas inválidas ni `work_id` inexistente.
- Si `pescolars.date_work` existe, se rechazan marcaciones anteriores a esa fecha.

## 3. Flujo operativo

1. **Previsualizar.** Seleccionar archivo, delimitador y codificación; pulsar *Previsualizar*. No se escribe nada en la base de datos. El botón llama al método `generatePreview` (no `upload`, que colisiona con la API interna de Livewire 3).
2. **Revisar totales.** El panel muestra total de filas, a registrar, duplicadas y rechazadas, con el motivo por fila.
3. **Confirmar o descartar.** *Confirmar carga* inserta solo las filas aceptadas; *Descartar* elimina el lote temporal sin escribir.
4. **Verificar.** En *Formatos de asistencia* se consulta por rango y filtros, y se abre el PDF.

## 4. Reglas de datos

- **Identidad del evento:** `work_id + fecha/hora normalizadas + event_code`. Dos trabajadores pueden marcar en el mismo segundo sin colisión.
- **Idempotencia:** reimportar el mismo archivo no crea duplicados. Las filas ya existentes se cuentan como duplicadas.
- **Escritura:** por bloques de 200 dentro de una transacción, con `INSERT IGNORE` para resistir cargas concurrentes.
- **Tabla destino:** `attendance_marks`. La tabla histórica `assit_attendances` (con `timestamp` UNIQUE global) se conserva intacta.
- **Retención:** el CSV temporal y su metadata viven en disco privado bajo `attendance-imports/`; se eliminan al confirmar o descartar.

## 5. Reportes

La pantalla `/admon/attendance/report` reproduce los formatos del SAEFL:

- **Grupal:** una tarjeta por fecha con las columnas `N · UNIDAD OPERATIVA · NOMBRE · CÉDULA · CARGO · ENTRADA/SALIDA (Turnos)`.
- **Personal:** un trabajador + rango de fechas, con una fila por día que incluye fecha y nombre del día.
- **Imprimir / PDF:** abre en otra pestaña el formato matricial con membrete, título (cargo/horario/periodo), días en columnas, celdas `H.ENT / H.SAL` y sección `Ausentes`.
- **Excel / CSV:** exporta el formato grupal/personal mostrado.

Reglas aplicadas en los tres formatos:

- El emparejamiento usa el campo `in_out`. Una marcación sin salida se muestra como `--:--`; nunca se inventa una salida.
- La sección *Ausentes* / *Sin marcaciones en el rango* es informativa: **no** declara ausencias automáticamente.
- Los permisos y observaciones se muestran aparte, sin alterar los conteos.
- El PDF se genera con Dompdf 3.1 y respeta los mismos filtros que la pantalla.

## 6. Horarios

- Jerarquía: horario → semana → día → turno → hora.
- La baja de un horario es lógica (`status='false'`), no física, para conservar el histórico.
- La asignación se hace sobre un rol con `status_schedule=true`, `group='imployeds'` y vigencia activa (`finicial`/`ffinal`).
- `number_turn` admite de 1 a 4 turnos; horas válidas `00:00`–`23:59`.

## 7. Monitoreo

Revisar periódicamente:

- Lotes con alta proporción de filas rechazadas (cambio de formato del dispositivo).
- Duplicados inesperados (reintentos o reloj con eventos repetidos).
- Accesos denegados al módulo.
- Consultas lentas en reportes de rangos extensos.

Los cambios de privilegio `is_attendance` se auditan en la bitácora con severidad `warning`.

## 8. Recuperación y reversión

- No se ha ejecutado ninguna destrucción de datos. Las migraciones son aditivas:
  1. `2026_11_28_000001_add_is_attendance_to_users_table`
  2. `2026_11_28_000002_*` (intencionalmente vacía; documenta el hallazgo del esquema legacy)
  3. `2026_11_28_000003_create_attendance_marks_table`
- Para revertir el módulo se revierte el código por git. La columna `is_attendance` y la tabla `attendance_marks` solo se retirarían mediante migraciones reversas explícitas y confirmadas.
- **Nunca** `migrate:fresh`, `db:wipe`, `TRUNCATE` ni `migrate:rollback` masivo sobre `s2627`.

## 9. Permisos y observaciones (Fase 5)

- Pueden registrarlos administradores y usuarios con `is_attendance`.
- Se asocian a un trabajador, una fecha y un rango horario opcional.
- No requieren aprobación previa: el alta y la anulación quedan auditadas en la bitácora (`attendance_note_created` / `attendance_note_annulled`).
- Son **informativos**: aparecen en la consulta y en el PDF como notas, pero no crean marcaciones, no justifican ausencias y no alteran conteos.
- La anulación es lógica (soft delete), conserva el historial.

## 10. Pendiente

- Fase 6: ensayo con CSV anonimizado real y conciliación de conteos antes de operación extendida.
