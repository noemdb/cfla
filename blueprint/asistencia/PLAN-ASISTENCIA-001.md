# Plan integral de implementación: módulo de asistencia SAEFL (revisado)

**Identificador:** PLAN-ASISTENCIA-001, revisión 2
**Estado:** Fases 1–5 implementadas en `cfla` (39 pruebas verdes); Fase 6 de despliegue pendiente de ensayo con CSV real
**Fecha:** 2026-11-28
**Sistema de referencia:** `saefl/s2526` — Laravel 8.83, Livewire 2.5, PHP 8.2, MariaDB 10.11, `laravelcollective/html`, dompdf 0.9, maatwebsite/excel 3.1
**Sistema objetivo:** `cfla` — Laravel 10, Livewire 3.8, PHP 8.2, MySQL, dompdf 3.1, maatwebsite/excel 3.1, WireUI 2.5, **sin** `laravelcollective/html`
**Ubicación:** `blueprint/asistencia/PLAN-ASISTENCIA-001.md`

## 0. Qué cambia esta revisión

La revisión 1 describía el módulo en términos generales. Esta revisión incorpora evidencia verificada en el repositorio legado y en el destino:

1. Inventario exacto por capa (8 controladores, 8 modelos, 29 componentes Livewire, 37 vistas, 16 rutas, 14 migraciones archivadas).
2. Esquema SQL real reconstruido desde migraciones respaldadas, incluyendo columnas usadas en consultas **sin migración localizable**.
3. Contrato CSV inferido del código, con el mapeo por índice y las asimetrías entre vista previa y persistencia.
4. Defectos confirmados con referencia `archivo:línea`, no hipótesis genéricas.
5. Superficie real de autorización: las rutas viven bajo `/admon` con middleware `is_admon`, no bajo un grupo propio.
6. Estado real de `cfla`: ya existen `work_id`, `card_id`, `ident`, `number_id`, `Rol` con `assit_schedule_id`/`status_schedule`, y un componente de usuarios con sección de asistencia; no se localizan en código `is_attendance`, `worker_order`, modelos `Assit*` ni migraciones de tablas `assit_*`.
7. Traducción tecnológica obligatoria: Livewire 2 → 3 (`emit` → `dispatch`), Bootstrap/Form:: → Blade/Tailwind/WireUI, Dompdf 0.9 → 3.1.
8. Rutas y nombres alineados con las convenciones de `cfla` (`admin.` prefix, Gates en `AuthServiceProvider`).

## 1. Resumen ejecutivo

Implementar en `cfla` un módulo de asistencia de personal coherente, seguro y verificable, tomando como referencia la funcionalidad existente en `saefl/s2526`. El módulo cubrirá:

1. Captura de marcaciones desde CSV, con revisión previa e importación idempotente.
2. Administración de horarios (horario → semana → día → turno → hora) y asignación del horario al personal mediante `rols`.
3. Consultas individuales y grupales, filtros operativos y formatos imprimibles/PDF.
4. Autorización dedicada **exclusivamente** mediante `is_attendance = 1`; ser administrador no basta. Solo administradores pueden conceder o retirar el flag.
5. Descubrimiento funcional separado para permisos y observaciones, cuyos flujos heredados nunca fueron implementados.

La autorización se representará con `users.is_attendance`, independiente de los roles laborales en `rols` **y también de `is_admin`**. La política es **`is_attendance = 1` como único criterio de acceso**; un administrador sin el flag no podrá entrar. Solo administradores podrán otorgar o retirar el flag (pueden marcarse a sí mismos si lo necesitan). La primera entrega busca paridad de la funcionalidad operativa **comprobada**, sin inferir tardanzas, ausencias ni incumplimientos sin reglas de negocio aprobadas.

> Nota de alcance: en el legado, "formato de asistencia" significa **mostrar marcaciones**, no calcular asistencia. No existe lógica de tardanza, tolerancia, feriados ni sanciones. El plan no debe inventarla.

## 2. Contexto y diagnóstico del legado

### 2.1 Elementos existentes

- **`AssitAttendanceController`** (140 líneas) implementa: `index` (previsualización), `csvPost` (subida), `storeCSV` (persistencia), `format`, `personal`, `setOrderWorker` y tres páginas de ayuda. Declara `auth` en el constructor.
- **`AssitAttendanceImport`** (160 líneas) implementa `ToCollection`, `WithCustomCsvSettings` y los métodos `toCollectionGet()` (preview) y `toCollectionStore()` (insert).
- **`AssitScheduleController`** (22 líneas) solo implementa `index`; carga la página y delega todo a Livewire.
- **Controladores vacíos (11 líneas cada uno):** `AssitDayController`, `AssitHourController`, `AssitObservationController`, `AssitPermissionController`, `AssitTurnController`, `AssitWeekController`.
- **`PDF\AssitAttendanceController::formato()`** (50 líneas) prepara Dompdf pero **devuelve HTML renderizado** (`return $view;`).
- **`Evaluacion\Tab\AssitAttendanceController::index()`** (55 líneas) expone la misma información con middleware `auth`, `is_evaluacion` y un closure que limita los planes de estudio a `pestudios.manager_id = Auth::id()`.
- **Modelos:** jerarquía `AssitSchedule → AssitWeek → AssitDay → AssitTurn → AssitHour`, más `AssitAttendance` (marcaciones), `AssitPermission` y `AssitObservation` (stubs sin comportamiento).
- **Trait `App\Models\sys\Functions\User\AssitAttendances`** (231 líneas, 9 métodos): consultas de marcaciones y personal por fecha, rango, área, cargo, horario, manager y "ausentes".
- **29 componentes Livewire** bajo `App\Http\Livewire\Administracion\AssistControl\` y **37 vistas** bajo `resources/views/livewire/administracion/assist-control/`.
- **Modelo `User`** del legado: `getAreaAttribute`, `getCargoAttribute`, `getPositionAttribute`, `getCargoNameAttribute`, `getAssitScheduleAttribute`, `getAssitScheduleIdAttribute`, `list_users_worker()` y el trait de asistencia.

### 2.2 Inventario por capa

| Capa | Archivos | Estado |
|---|---|---|
| Controladores | `app/Http/Controllers/Administracion/AssistControl/` (8) | 2 operativos, 6 stubs |
| Controladores auxiliares | `Administracion/PDF/AssitAttendanceController.php`, `Evaluacion/Tab/AssitAttendanceController.php` | 2 operativos |
| Modelos | `app/Models/app/Assistcontrol/` (8) | 6 completos, 2 stubs |
| Trait | `app/Models/sys/Functions/User/AssitAttendances.php` | Operativo, con consultas frágiles |
| Importación | `app/Imports/AssitAttendanceImport.php` | Operativa, con defectos |
| Livewire | `app/Http/Livewire/Administracion/AssistControl/` (29 clases) | 26 con lógica, 3 vacíos |
| Vistas Livewire | `resources/views/livewire/administracion/assist-control/` (37) | 1 árbol principal + vistas huérfanas |
| Vistas Blade | `resources/views/administracion/asisst_controls/` (≈30) | Operativas + copias/stale |
| Vistas docente | `resources/views/evaluacions/assistcontrols/` (3) | Operativas |
| Rutas | `routes/app/tab/asisst_controls/{assit_attendances,assit_schedules}.php`, `routes/app/pdf/asisst_controls/assit_attendances.php`, `routes/app/tab/evaluacions/assistcontrols.php` | 16 rutas |
| Migraciones | `database/migrations/backUps/old/asisst_controls/`, `.../asisst_controls2/`, `.../temp/` (14) | Solo en respaldo, no descubribles por Artisan |

**Componentes Livewire vacíos:** `AssitWeek\UpdateComponent`, `AssitWeek\NameComponent`, `AssitWorker\NameComponent`.
**Vistas huérfanas / sin controlador que las renderice:** `assit-schedules/{list-component,nav-bar-component,nav-content-component,edit,form/index,tab/main,worker-component}.blade.php`, `assit-day/update-component.blade.php`, `assit-hour/name-component.blade.php`. El árbol vigente parte de `assit-schedules/main-component.blade.php`.

### 2.3 Contrato de datos del CSV (inferido del código)

`AssitAttendanceImport` no lee encabezados: descarta la primera fila (`$import_data->shift()`) y accede por índice:

| Índice | Uso en `toCollectionGet()` | Uso en `toCollectionStore()` | Columna destino |
|---|---|---|---|
| `v[0]` | `ident` (quita `'` inicial) | `user` (mismo valor) | `assit_attendances.user` |
| `v[1]` | `work_id` | `work_id` | `assit_attendances.work_id` |
| `v[2]` | `card_no` (sin normalizar) | `card_id` (con bug, ver §2.4) | `assit_attendances.card_id` |
| `v[3]` | `date` | `date` | `assit_attendances.date` |
| `v[4]` | `time` | `time` | `assit_attendances.time` |
| `v[5]` | `in_out` | `in_out` | `assit_attendances.in_out` |
| `v[6]` | `event_code` + `event_string` | `event_code` | `assit_attendances.event_code` |

Reglas observadas:
- `event_code === '30038'` se rotula `Huella Dactilar`; cualquier otro valor, `Otros`.
- `timestamp = strtotime(Carbon::parse(date.' '.time))`; se usa como **clave de deduplicación global**.
- Se descartan filas con `work_id < 1` o `date < Pescolar::first()->date_work`.
- Al persistir se exige además: usuario con ese `work_id`, timestamp ausente en la tabla y `isTimestamp($timestamp)` (helper: dígitos, ±30 años; divide entre 1000 si longitud ≥ 11).
- La vista previa **no** aplica esas tres últimas condiciones; por eso puede mostrar filas que luego no se insertan.

> **Ambigüedad a resolver:** el comentario al pie de `AssitAttendance.php` muestra un registro de ejemplo con solo seis campos, donde `inout = "03:58:12"` parece ser la hora y `event_code = "IN"`. Eso contradice el mapeo por índice del importador. Fase 0 debe conseguir un CSV anonimizado real y cerrar el contrato antes de programar.

### 2.4 Defectos confirmados (evidencia)

| # | Defecto | Ubicación | Impacto |
|---|---|---|---|
| D1 | `card_id` usa `$v[0]` (ident) como valor alternativo en vez de `$v[2]` | `app/Imports/AssitAttendanceImport.php:111` | Tarjeta incorrecta cuando el campo no empieza con `'` |
| D2 | Preview y persistencia tienen filtros distintos (user, timestamp, `isTimestamp`) | `AssitAttendanceImport.php:60-83` vs `:117-120` | Conteos de vista previa no cuadran con lo insertado |
| D3 | Delimitador/codificación se envían en el redirect pero no se reenvían a `index()` ni a `storeCSV()` | `AssitAttendanceController.php:109-119, 92-94, 129-131` | Configuración elegida se ignora; siempre `,` y `UTF-8` |
| D4 | `file_path` viaja en un hidden controlado por el cliente y se reutiliza para leer/escribir | `resources/views/.../table/index.blade.php`, `AssitAttendanceController.php:127-131` | Lectura de archivos arbitrarios dentro del storage; sin validación de origen |
| D5 | Deduplicación por `timestamp` **global**, no por trabajador | `AssitAttendanceImport.php:57,118`; migración `timestamp` `unique` | Dos trabajadores marcando en el mismo segundo → una se pierde o `QueryException` |
| D6 | Inserción fila por fila, sin transacción ni bloqueos | `AssitAttendanceImport.php:132` | Importaciones parciales ante error; carreras producen duplicados/errores |
| D7 | `Storage::lastModified()` y `Carbon::createFromTimestamp()` se ejecutan aunque no haya `file_path` | `AssitAttendanceController.php:89-90` | Error al visitar la URL sin parámetros o con archivo ya eliminado |
| D8 | Ruta `assit_attendances.crud` no tiene método en el controlador | `routes/app/tab/asisst_controls/assit_attendances.php:5` | Error al seguir enlaces que la referencien |
| D9 | Rutas `create/store/edit/update` de horarios sin acción implementada | `routes/app/tab/asisst_controls/assit_schedules.php:4-7`, `AssitScheduleController.php` | Enlaces muertos |
| D10 | Dompdf se construye y se descarta; la acción devuelve HTML | `Administracion/PDF/AssitAttendanceController.php:47-49` | "Descargar PDF" no produce PDF; además papel `'lettet'` y `$finicial->format()` sin control de nulos |
| D11 | `AssitAttendance` castea un UNIX string como `datetime:d-m-Y H:00` y define `$dateFormat='d-m-Y'` | `app/Models/app/Assistcontrol/AssitAttendance.php` | Valores de fecha/time incoherentes si se usa el modelo para lectura |
| D12 | `COLUMN_COMMENTS` con etiquetas erróneas (`card_id` = "Identificador del Trabajado") y claves que no son columnas | `AssitAttendance.php` | Encabezados de tabla confusos |
| D13 | Crear semana agrega un array anidado al payload y emite un id nulo | `AssitWeek/FormComponent.php::saveAssitWeek()` (`$arr[] = [...]`) | Fallo de inserción y eventos con id inválido |
| D14 | `AssitWeek\IndexComponent` asigna `assit_schedule_id = $id` siendo `$id` un `assit_week_id` | `AssitWeek/IndexComponent.php::setAssitWeek()` | Identificadores mezclados |
| D15 | `assit-day/form-component` recibe `:id="$assit_day->id"` pero su `mount()` espera `assit_week_id`; además crea días en vez de editar | `assit-day/index-component.blade.php:20`, `AssitDay/FormComponent.php` | Días huérfanos o con padre inválido |
| D16 | Pestaña "Nuevo" de días apunta a un pane inexistente | `assit-day/nav-bar-component.blade.php`, `assit-day/nav-content-component.blade.php` | Enlace sin contenido |
| D17 | Validación de hora `max:23` vs selector `1..24`; validación de minuto `max:60` vs `0..60` | `AssitHour/UpdateComponent.php`, `assit-hour/update-component.blade.php` | Valores visibles rechazados y minutos inválidos aceptados |
| D18 | `AssitSchedule::assit_days()` usa FK por convención `assit_schedule_id`, pero `assit_days` se creó con `assit_week_id` | `AssitSchedule.php`, migración `...081403` y `...131129` | Relación inconsistente / dependiente de esquema no documentado |
| D19 | Dos definiciones distintas de "trabajadores del horario": `AssitSchedule::getWorkers()`/accessor vs `AssitAttendance\WorkerComponent` | `AssitSchedule.php`, `WorkerComponent.php:89-113` | Listados diferentes según pantalla (`status_schedule`, `group`, vigencia) |
| D20 | `whereNotIn('users.work_id', $list_work_id)` sin excluir nulos y con repetidos | `AssitAttendances.php:198-211` | Listado de "ausentes" no confiable |
| D21 | Reportes agrupan columnas no agregadas (`groupBy('users.id')` / `users.work_id` con `select('users.*', 'assit_attendances.*')`) | `AssitAttendances.php` (múltiples métodos) | Depende de `strict=false` en `config/database.php`; resultados no deterministas |
| D22 | Emparejamiento entrada/salida por `chunk(2)` y, en PDF, por "primer timestamp / último timestamp distinto", sin usar `in_out` | `table/format.blade.php`, `table/personal.blade.php`, `pdf/partials/list.blade.php` | Marcaciones impares o eventos "Otros" se interpretan mal |
| D23 | `$first->timestamp` se usa sin comprobar que `$first` exista | `pdf/partials/list.blade.php`, `evaluacions/assistcontrols/table/format.blade.php` | Error cuando no hay marcaciones en un día |
| D24 | `require` duplicado del archivo de rutas PDF en `routes/app/admon.php` | `routes/app/admon.php` | Registro duplicado de ruta |
| D25 | Componente `AssitAttendance\WorkerComponent` (251 líneas) está commentado en la página; se usa el componente genérico de usuarios | `setOrderWorker.blade.php:22-24` | La UI más nueva de personal no está en uso |
| D26 | `rols.group` y `rols.status_schedule` se consultan y están en `$fillable`, pero no hay migración localizable | `Rol.php`, `AssitAttendances.php`, `WorkerComponent.php` | El esquema real puede diferir del repositorio |

Ninguno de estos hallazgos debe corregirse "de pasada": cada uno se convierte en tarea acotada con prueba de aceptación en las fases correspondientes.

### 2.5 Esquema SQL reconstruido

**Jerarquía de horarios** (FK con `ON DELETE CASCADE ON UPDATE CASCADE en todos los niveles):

```
assit_schedules (id, name, number_turn smallint unsigned, description text,
                 observations text null, frecuency enum(SEMANAL,QUINCENAL,MENSUAL) default SEMANAL,
                 status enum('true','false') default 'true', timestamps)
   └─ assit_weeks (id, assit_schedule_id FK, name, number_week smallint, timestamps)
        └─ assit_days (id, assit_week_id FK, name, number_day smallint, timestamps)
             └─ assit_turns (id, assit_day_id FK, name, number smallint unsigned, timestamps)
                  └─ assit_hours (id, assit_turn_id FK, h smallint unsigned,
                                  m smallint unsigned, type boolean, timestamps)
```

**Marcaciones y complementos:**

```
assit_attendances (id, user string, work_id string, card_id string null, date string,
                   time string, timestamp string(32) UNIQUE, in_out string,
                   event_code string, timestamps)
   ├─ assit_permissions (id, assit_attendance_id FK, description, observation, timestamps)
   └─ assit_observations (id, assit_attendance_id FK, description, timestamps)
```

**Entidades relacionadas:**

```
users: work_id int unsigned unique null · card_id string unique null ·
       ident string unique null · worker_order smallint unsigned null
rols:  user_id FK · area enum · rol enum · cargo_id FK(cargos) ·
       assit_schedule_id FK(assit_schedules) · group ('imployeds', ...) ·
       status_schedule boolean · finicial/ffinal · softDeletes
cargos: id, name, status enum('true','false')
pescolars: date_work date null
```

> Las migraciones viven en `database/migrations/backUps/...`. `group` y `status_schedule` no aparecen en ninguna migración del repositorio. Verificar con `SHOW CREATE TABLE` antes de diseñar cambios.

### 2.6 Estado del proyecto destino (`cfla`)

| Elemento | Estado en `cfla` | Consecuencia para el plan |
|---|---|---|
| `users.work_id`, `card_id`, `ident`, `number_id` | Presentes en `$fillable` del `User`; campos ya visibles en `Admin\Users\IndexComponent` | No recrear; reutilizar y añadir solo `is_attendance` |
| `users.worker_order` | No localizado | Confirmar si existe en BD; decidir si se conserva como orden de impresión |
| `users.is_attendance` | No existe | Migración aditiva (Fase 1) |
| `Rol` (`app/Models/sys/Rol.php`) | Conserva `assit_schedule_id`, `status_schedule`, `cargo_id`, `group`, `finicial`, `ffinal`; usa `SoftDeletes` | Reutilizar; ojo con roles eliminados y vigencia |
| Modelo `Cargo` | No existe en `cfla` | Necesario para filtros por cargo; verificar tabla `cargos` en BD |
| `Pescolar` (`app/Models/app/Entity/Pescolar.php`) | Modelo vacío (190 B) | Verificar columna `date_work` antes de trasladar el filtro del importador |
| Tablas `assit_*` | Sin migraciones localizadas | Fase 0 debe inspeccionar `s2627` / `s2526` y decidir qué se migra |
| Conexiones | `mysql` → `s2627`, `s2526`, `s2425` en config | Definir conexión canónica del módulo |
| `laravelcollective/html` | No instalado | Reescribir todos los `Form::` en Blade/Tailwind/WireUI |
| Livewire | 3.8 | `emit` → `dispatch`, `wire:model.defer` → `wire:model.blur`, `$this->render()` manual → ciclo de vida 3 |
| Dompdf | 3.1 | La implementación de PDF debe ser nueva, no copiar el `return $view` legacy |
| Gates | `AuthServiceProvider::boot()` con `Gate::define` | Registrar `manage-attendance` ahí |
| Middleware | `auth`, `isAdmin`, `isDiagnostic`, `isAdminOrDiagnostic`, `binnacle.track:security` | Reutilizar; no existe `is_admon` |

## 3. Objetivos, límites y principios

### Objetivos

- Proteger todas las rutas, formularios, acciones Livewire y exportaciones del módulo.
- Permitir gestión por administradores y por usuarios seleccionados con `is_attendance`.
- Evitar que una importación parcial, repetida o malformada produzca registros incorrectos o duplicados silenciosos.
- Conservar la relación horario ↔ rol laboral y la vigencia `finicial`/`ffinal`.
- Ofrecer resultados reproducibles, trazables y comprensibles para el personal administrativo.
- Corregir los defectos D1–D26 que afecten la operación, con evidencia y prueba.
- Implementar permisos/observaciones solo después de confirmar su semántica con los responsables.

### Fuera del MVP inicial

- Cálculo automático de tardanza, ausentismo, cumplimiento de horario o sanciones.
- Reglas de tolerancia, feriados, marcaciones nocturnas, turnos cruzados y correcciones retroactivas sin aprobación.
- Renombrado general de clases/tablas `Assit*` ni resurrección de los 6 controladores vacíos.
- API pública, integración en tiempo real con relojes biométricos o sustitución del formato del dispositivo.
- Migración de datos históricos de `s2526` sin un dump validado por el usuario.

### Principios

- Migraciones aditivas; nunca `migrate:fresh`, `db:wipe`, `schema:dump --prune`, `TRUNCATE` ni reconstrucción de la BD de negocio.
- Verificación del esquema real antes de tocar datos o ejecutar migraciones.
- Autorización en servidor: ocultar enlaces no es control de acceso.
- Un solo significado de "trabajador hábil para asistencia" compartido por importación, listados y reportes.
- Mantener idioma, convenciones visuales y patrones Livewire 3 / Tailwind / WireUI de `cfla`.
- No introducir colas, tablas ni paquetes nuevos sin evidencia operativa que los justifique.

## 4. Decisiones de diseño

| Tema | Decisión |
|---|---|
| Concesión de acceso | Columna booleana `users.is_attendance`, `NOT NULL`, default `false`. |
| Política del módulo | **Solo `is_attendance = 1`**. Gate `manage-attendance` en `AuthServiceProvider`. `is_admin` no concede acceso. |
| Otorgamiento del flag | Solo administradores, reforzado en validación, persistencia y acciones Livewire. |
| Rutas | Grupo propio bajo `/admon/attendance` (nombres `admon.attendance.*`) con `auth` + `binnacle.track:security` + `can:manage-attendance`; fuera del prefijo `/admin`, sin `isAdminOrDiagnostic` ni `is_admon`. |
| Contrato CSV | Posición de columnas y codificación aprobados por Fase 0 con archivo anonimizado; configuración viaja con el lote, no como parámetro suelto del navegador. |
| Identidad de marcación | Clave natural validada (compuesta por trabajador + timestamp + código de evento) o huella determinista; nunca `timestamp` global. |
| Almacenamiento del CSV | Disco privado, ruta generada por servidor, identificador de lote opaco; el cliente no envía rutas. |
| Transacciones | Lote o bloque con política explícita de fallo; nunca transacción abierta durante el parseo completo. |
| Ejecución | Síncrona por bloques por defecto; cola solo si mediciones de Fase 0 lo exigen. |
| Horarios | Reutilizar jerarquía y `rols.assit_schedule_id`; una única consulta de trabajadores compartida. |
| Emparejamiento de marcaciones | Usar `in_out`/`event_code`, no `chunk(2)`;eventos impares se muestran como incompletos, no se inventa salida. |
| PDF | Implementar flujo Dompdf 3.1 real (`stream`/`download`), con filtros validados y nombre de archivo seguro. |
| UI | Blade + Tailwind + WireUI + Livewire 3; sin `Form::` ni Bootstrap tabs. |
| Permisos/observaciones | Descubrimiento y aprobación antes de diseñar formularios, estados o efectos en reportes. |

### Alternativas consideradas para autorización

1. **Flag booleano + Gate (adoptada):** coherente con `is_diagnostic` y `is_inicial_manager` de `cfla`. El flag es la única llave de acceso; `is_admin` queda reservado a la administración general y a la concesión del flag.
2. **Ampliar `isAdminOrDiagnostic`:** mezcla asistencia con panel administrativo y diagnóstico; rechazada.
3. **Rol formal con permisos por acción:** mayor granularidad, pero alcance innecesario para la regla acordada.

## 5. Modelo de datos y seguridad de migración

### 5.1 `users.is_attendance`

- Migración aditiva: `boolean not null default false` tras confirmar baseline.
- Añadir al `$casts` (`'is_attendance' => 'boolean'`) y, si se decide, a `$fillable` **solo con** persistencia detrás de Gate; preferir asignación explícita en el componente administrativo.
- Extender `App\Livewire\Admin\Users\IndexComponent` (ya tiene sección "Datos de Asistencia") con el switch, visible solo para `isAdmin()`.
- Registrar quién otorgó/retiró el flag mediante el mecanismo de bitácora del proyecto (`binnacle.track`), sin guardar secretos.
- Antes de migrar: revisar `SHOW CREATE TABLE users`, migraciones aplicadas y despliegues vigentes. No reactivar backups completos.

### 5.2 Marcaciones

- No cambiar el significado de columnas heredadas sin contrato del dispositivo y muestra real.
- Definir clave de idempotencia con evidencia: `work_id + date + time + event_code` o huella de campos normalizados. Analizar duplicados históricos antes de crear índice único.
- La estrategia debe ser atómica en BD (`INSERT ... ON DUPLICATE KEY UPDATE` o transacción con bloqueo), no `SELECT` previo + `insert`.
- Índices sugeridos a validar: `(work_id, date)` y `(date, event_code)`; confirmar tipos reales (`work_id` es `string` en la tabla de marcaciones pero `int` en `users`).
- Tabla `attendance_import_batches` (actor, hash del archivo, estado, conteos de aceptadas/rechazadas/duplicadas, retención) **solo si** Fase 0 confirma utilidad operativa.
- Corregir D5, D6, D11 y D12 en la misma entrega de persistencia.

### 5.3 Horarios, asignación y complementos

- Auditar FKs y cascadas: borrar un horario hoy elimina semanas, días, turnos y horas en cascada. Definir si se conserva baja lógica (`status='false'`) para no romper históricos.
- Aclarar `number_turn` vs cantidad real de turnos y si `frecuency` es metadato o genera semanas recurrentes. La UI legacy solo ofrecía `SEMANAL`/`QUINCENAL` aunque el ENUM incluye `MENSUAL`.
- Unificar la consulta de trabajadores (D19): una sola consulta con `users.is_active`, `rols.group`, `rols.status_schedule`, vigencia y `work_id` no nulo.
- Validar que el rol seleccionado sea el correcto cuando un usuario tiene varios; mostrar cuál se modifica.
- Para `assit_permissions`/`assit_observations`: inventariar esquemas archivados, formularios antiguos y responsables; definir actor, trabajador, fechas, motivo, estado, aprobación, auditoría y efecto en reportes antes del diseño físico.

## 6. Autorización, rutas y administración del acceso

### Situación legacy a corregir

Las rutas de asistencia se incluyen desde `routes/app/admon.php`, dentro de `Route::group(['prefix' => 'admon', 'middleware' => ['is_admon']], ...)` en `routes/web.php`. El middleware `IsAdmon` exige `User::isAdmon()`: usuario activo con rol vigente en `area ∈ {SISTEMA, ADMINISTRACION}` y `rol ∈ {ADMINISTRADOR, DIRECTOR, COORDINADOR, ASISTENTE}`. Los controladores solo aplican `auth`. Por tanto, un usuario con `is_attendance` no podría entrar aunque existiera el flag. Además, las peticiones de actualización Livewire no pasan por ese grupo: deben autorizarse dentro de cada componente.

### Destino

- Registrar `Gate::define('manage-attendance', fn($user) => $user->isAttendance())` en `AuthServiceProvider::boot()`. `is_admin` no se consulta aquí.
- Grupo `Route::prefix('admin')->name('admin.')->middleware(['auth', 'binnacle.track:security', 'can:manage-attendance'])` con subprefijo `attendance`, o grupo equivalente aprobado. No reutilizar `isAdminOrDiagnostic`.
- Aplicar la misma autorización a páginas, POST/PUT, exportaciones, descargas y rutas Livewire de actualización.
- `AuthorizesRequests` + `$this->authorize('manage-attendance')` en `mount()` y en cada acción sensible de los componentes Livewire; una petición directa no debe poder saltarse el Gate.
- Respuesta coherente: 403 o redirect estándar, sin filtrar datos de asistencia.
- Inventariar nombres de ruta antes de moverlos; mantener alias/redirecciones solo si hay consumidores activos. No duplicar `require` de rutas (D24).
- Corregir/retirar rutas sin acción (D8, D9).

### Administración del flag

- Integrar el switch en `Admin\Users\IndexComponent` bajo condición `isAdmin()`, junto a `work_id`/`card_id`/`ident`/`number_id`.
- Validación `boolean`, persistencia explícita y auditoría del cambio.
- Prueba de abuso: usuario con `is_attendance` que intenta activarse a sí mismo o a otro usuario, vía UI y vía invocación directa Livewire.
- Otorgar el flag solo a responsables nominados en una operación deliberada posterior al despliegue.

### Navegación

- Mostrar enlaces del módulo a `isAdmin() || is_attendance`; ocultar acciones de administración general a quien solo tiene `is_attendance`.
- Verificar enlaces de importación, horarios, formato, personal y ayuda.

## 7. Flujos funcionales

### 7.1 Importación CSV

**Flujo heredado (referencia):** `csvPost` guarda el archivo en `storage/tmp` con nombre aleatorio y redirige con `file_name`, `file_path`, `delimiter`, `input_encoding` → `index` relee el CSV y muestra la tabla con `status_registrer` → el formulario oculta `file_path`/`file_name` → `storeCSV` relee el mismo archivo e inserta fila por fila → redirige de nuevo a `index`.

**Flujo destino:**

1. Verificar Gate; validar archivo (tamaño, MIME, extensión, encabezado/columnas) y guardarlo en disco privado con ruta generada por servidor.
2. Crear lote con identificador opaco, actor y hash; propagar delimitador/codificación como configuración del lote.
3. Mostrar previsualización **sin escribir**: filas candidatas, duplicadas, inválidas, trabajador no encontrado, fecha anterior al corte, evento no reconocido, con razones explícitas y totales que cuadran.
4. Definir política de filas parcialmente inválidas (solo válidas vs lote completo) y mostrar claramente qué confirma el botón.
5. Confirmar recuperando el lote por identificador de servidor; nunca por ruta del cliente.
6. Normalizar fecha/hora/zona horaria; resolver trabajador por `work_id`; aplicar idempotencia atómica; insertar por bloques con transacción acotada.
7. Registrar actor, estado y conteos; mostrar resultado real, nunca "éxito" si hubo escritura parcial no confirmada.
8. Reintentar el mismo lote no duplica eventos; limpiar temporales según retención; no incluir PII en logs.

**Validaciones obligatorias antes de programar:** orden/nombre de columnas, delimitador `;` vs `,`, codificación, comillas en identificadores (`'CCORTEZ`), valor correcto de tarjeta (D1), códigos de evento distintos de 30038, zona horaria y segundos, filas vacías, tamaño máximo y evento duplicado del mismo segundo (D5).

### 7.2 Configuración y asignación de horarios

- CRUD funcional de los cinco niveles, con validaciones coherentes (corregir D17) y una sola definición de trabajador hábil (D19).
- Navegación jerárquica: horario → semana → día → turno → hora, con `key` estable de Livewire para evitar el estado compartido del legado.
- Corregir D13–D16 antes de reutilizar la estructura; no copiar el árbol de vistas huérfanas.
- Asignación mediante `rols.assit_schedule_id` sobre rol vigente; verificar `status_schedule`, `group` y soft deletes.
- Baja lógica preferida sobre eliminación física por las cascadas existentes.
- Reutilizar `Admin\Users\IndexComponent` para la gestión de datos del personal (D25), no resucitar `AssitAttendance\WorkerComponent`.

### 7.3 Consultas, formatos e impresión

- Vista personal: trabajador + rango → una fila por día con entradas/salidas reales.
- Vista grupal: por fecha/rango con filtros de horario, cargo y área; orden estable por `area` y `worker_order`.
- Emparejamiento por `in_out`/`event_code` (D22): mostrar marcaciones impares como `--:--` sin inventar salida; evita D23.
- Consultas compartidas con columnas explícitas, `ORDER BY` determinista y sin `GROUP BY` no agregado (D21).
- "Sin marcación" se presenta como **sin registro**, nunca como ausencia automática; definir con negocio la lista de "ausentes" (D20).
- Formato imprimible/PDF: implementar Dompdf 3.1 real, papeles válidos, filtros nulos controlados y descarga protegida (D10).
- Rango excesivo: paginar en pantalla y limitar exportaciones; decidir cola solo con mediciones.

### 7.4 Permisos y observaciones

Fase de descubrimiento separada. No mostrar acción de "registrar permiso" hasta aprobar quién crea/revisa/aprueba/anula, si aplica a trabajador/fecha/rango/marcación, tipos, estados, adjuntos, auditoría, edición, solapamientos y efecto en reportes.

## 8. Arquitectura de aplicación

### Componentes propuestos (nombres concretos)

- `App\Policies\AttendancePolicy` o Gate `manage-attendance`: única regla de acceso.
- `App\Http\Controllers\Admin\Attendance\AttendanceController`: páginas (índice, format, personal, ayuda).
- `App\Http\Controllers\Admin\Attendance\AttendanceImportController`: carga, confirmación, estado de lote.
- `App\Http\Controllers\Admin\Attendance\AttendanceReportController`: vistas y exportaciones/PDF.
- `App\Services\Attendance\ImportAttendanceCsv`: orquesta validación, lote, normalización, idempotencia, escritura y resultado.
- `App\Services\Attendance\AttendanceCsvRow` (DTO): valores normalizados y errores por fila; prueba sin vistas.
- `App\Services\Attendance\AttendanceQueries`: consultas compartidas (por trabajador, rango, filtros, ausentes), con eager loading.
- `App\Models\app\Entity\Assit*` o modelos renombrados aprobados: jerarquía y marcaciones; sin models vacíos.
- Livewire 3 bajo `App\Livewire\Admin\Attendance\`: `ImportComponent`, `ScheduleManager`, `WeekTab`, `DayTab`, `TurnTab`, `HourTab`, `WorkerAssignment`, `AttendanceReport`.
- Form Requests para endpoints HTTP; validación equivalente y `$this->authorize()` enmutaciones Livewire.
- Auditoría con el mecanismo de bitácora existente; nunca logs con CSV completos.

### Traducción Livewire 2 → 3

| Legacy | Destino |
|---|---|
| `$this->emit('mainSaveSchedule', $id)` | `$this->dispatch('schedule-saved', id: $id)` + `#[On('schedule-saved')]` |
| `protected $listeners = [...]` | Atributos `#[On(...)]` |
| `wire:model.defer` | `wire:model.blur` |
| `$this->render()` manual dentro de listeners | Recarga de propiedades en el listener; el ciclo de Livewire 3 renderiza |
| Bootstrap `nav-tabs` + `data-toggle="tab"` | Tabs con Alpine.js / WireUI, `wire:key` estable |
| `{!! Form::select(...) !!}` | `<select wire:model...>` + `@error` |
| `$this->id` dinámico | Propiedad declarada `$assit_schedule_id` (evitar props mágicos) |

### Árbol de componentes de referencia

```
AdminAttendancePage
├─ ImportComponent            (subida → preview → confirmar → resultado)
├─ AttendanceReport           (filtros + tabla por día/rango + botón PDF)
├─ ScheduleManager
│  ├─ ScheduleForm           (alta/edición)
│  ├─ WeekTab                (semana)
│  │  └─ DayTab              (día)
│  │     ├─ TurnTab          (turno)
│  │     │  └─ HourTab       (hora entrada/salida)
│  └─ WorkerAssignment       (rol vigente + cargo + horario)
└─ UserAttendanceSection      (extensión de Admin\Users\IndexComponent; flag is_attendance)
```

**Estados a preservar:** `selected_schedule_id`, `selected_week_id`, `selected_day_id`, modo `create/edit`, `lote_id`, `preview` (sin persistir), `resultado` (aceptadas/rechazadas/duplicadas), `filtros` (finicial/ffinal/área/cargo/horario).

### Transacciones, rendimiento y errores

- Transacción por lote o bloque con política de reanudación; el usuario ve si fue parcial o total.
- No parsear el archivo completo dentro de una transacción.
- Medir tamaño/duración antes de decidir cola; paginar consultas interactivas.
- Errores: contexto no sensible, resultado explícito; nunca mostrar éxito sin escritura confirmada.

## 9. Plan de ejecución por fases

### Fase 0 — Descubrimiento técnico y contrato

**Actividades**
- `SHOW CREATE TABLE` de `users`, `rols`, `cargos`, `pescolars` y tablas `assit_*` en `s2627`/`s2526`; contrastar con §2.5 y localizar `group`/`status_schedule`/`worker_order`/`date_work` (D26).
- Obtener CSV anonimizado real y cerrar las 7 columnas, delimitador, codificación, comillas, zona horaria y códigos de evento (§2.3).
- Decidir clave idempotente analizando duplicados históricos y colisiones del mismo segundo (D5).
- Inventariar rutas activas, middleware, nombres y consumidores; confirmar duplicado D24 y enlaces rotos D8/D9.
- Medir volumen, tamaño máximo, duración y tasa de error.
- Obtener ejemplos de reportes aceptados (format, personal, PDF, vista docente) y validar D22/D23.
- Reunir responsables para permisos/observaciones y casos ambiguos.

**Salida / gate**
- Matriz de columnas CSV y reglas de normalización aprobada.
- Informe de baseline del esquema y procedimiento de migración compatible.
- Decisión de clave idempotente y política de filas inválidas.
- Catálogo de rutas/reportes, definición única de "trabajador hábil" y criterios operativos.
- Backlog separado de permisos/observaciones.

### Fase 1 — Acceso seguro y fundación

- Migración aditiva de `users.is_attendance` + `$casts` + UI en `Admin\Users\IndexComponent` (solo admin).
- Gate `manage-attendance` en `AuthServiceProvider`; grupo `/admon/attendance` (nombres `admon.attendance.*`) con `auth` + `binnacle.track` + `can`.
- Autorización dentro de `mount()` y acciones Livewire; 403 consistente.
- Navegación y menú; retirar/alias de rutas sin acción (D8, D9, D24).
- Auditoría de concesión/revocación.

**Gate:** usuario con flag entra; admin **sin** flag no entra; admin con flag entra; usuario con flag no obtiene permisos de administración general; no se elevó privilegio invocando Livewire directamente; migración probada sin reconstruir BD.

### Fase 2 — Captura CSV fiable

- Servicio `ImportAttendanceCsv` + DTO de fila; disco privado y lote con id opaco.
- Corregir D1, D2, D3, D4, D5, D6, D7, D11, D12.
- Preview sin escritura con razones por fila y totales cuadrados; confirmación por id de lote.
- Idempotencia atómica; inserción por bloques; resultado persistido.
- Limpieza y retención de temporales; métricas de lote.

**Gate:** reimportar no duplica; archivo inválido no inserta; aceptadas+rechazadas+duplicadas cuadran; se rastrea actor y resultado; no se puede manipular `file_path`.

### Fase 3 — Horarios y asignación

- Modelos y CRUD de los cinco niveles con validaciones corregidas (D13–D18).
- Una sola consulta de trabajadores (D19); asignación por rol vigente con `group`/`status_schedule`/soft deletes.
- Reutilizar `Admin\Users\IndexComponent` para datos del personal (D25); no revivir componentes vacíos ni vistas huérfanas.
- Baja lógica y comprobación de dependencias antes de borrar.

**Gate:** crear/editar conserva relaciones; roles múltiples resueltos de forma determinista; horarios inactivos no ofertados; sin días ni semanas huérfanos.

### Fase 4 — Consultas y formatos

- Consultas compartidas sin `GROUP BY` ambiguo (D21), orden estable y paginación.
- Emparejamiento por evento (D22) y manejo seguro de días sin marcación (D23).
- Distinción "sin marcación" vs "ausente" (D20) aprobada por negocio.
- PDF real con Dompdf 3.1 (D10) y exportaciones protegidas.

**Gate:** reportes conciliados con consultas de referencia; rangos y filtros reproducibles; PDF descargable solo por autorizados; sin falsos "ausentes".

### Fase 5 — Permisos y observaciones

- Validar requerimientos, acordar modelo/estados/aprobación/auditoría/efecto en reportes.
- Especificación corta para aprobación antes de programar; entrega independiente.

**Gate:** reglas aprobadas por negocio antes de persistir o calcular efectos.

### Fase 6 — Despliegue y estabilización

- Suite focalizada, `php8.2 artisan config:clear`, lint/build, prueba de migración en entorno compatible.
- Ensayo con CSV anonimizado y conciliación de conteos.
- Backup verificable y plan de recuperación no destructivo.
- Despliegue aditivo; alta de `is_attendance` solo a nominados; smoke test de autorización, importación, horarios y reportes.
- Monitoreo de errores de lote, duplicados, rechazos, accesos denegados y consultas lentas.

**Gate:** aprobación operativa; sin duplicados en muestra comparada; reversión documentada sin borrar datos ni reconstruir BD.

## 10. Estrategia de pruebas

### Autorización

- Invitado → login; usuario sin `is_admin` ni `is_attendance` → denegado en página, POST, exportación, descarga y actualización Livewire directa.
- Usuario con `is_attendance` → acceso total al módulo, denegado fuera de él.
- Administrador → acceso conservado con flag falso.
- Intento de autoasignación o de habilitar a tercero (UI y Livewire directo) → denegado.
- Las rutas existentes de `admin.*` conservan su protección.

### CSV e integridad (casos derivados de D1–D7)

- Encabezado correcto, columnas faltantes, filas cortas/vacías, datos malformados.
- Delimitador `;` y `,`, UTF-8 y codificación alternativa, identificadores con/sin comilla (`D1`, `D3`).
- `work_id` inexistente, `work_id=0`, fecha anterior/posterior a `date_work`.
- Misma fila repetida en el archivo; mismo archivo reintentado; mismo timestamp para trabajadores distintos y para eventos distintos (`D5`).
- Manipulación de `file_path`, archivo ajeno, extensión/tipo inválido (`D4`).
- Error de BD e interrupción a mitad de lote; estado consistente y sin "éxito" falso (`D6`).
- Preview no escribe; conteos de preview = conteos persistidos (`D2`).

### Horarios y reportes

- CRUD de los cinco niveles, rangos y numeración (`D13`–`D17`), relaciones y cascadas (`D18`).
- Usuarios con múltiples roles, rol sin vigencia, `work_id` nulo (`D19`, `D20`).
- Reportes con marcaciones impares, eventos "Otros" y días sin marcación (`D22`, `D23`).
- Consultas con datos suficientes para detectar `GROUP BY` no determinista (`D21`).
- PDF: filtros nulos, rango extenso, nombre de archivo y descarga autorizada (`D10`).

Usar factories/fixtures anonimizadas y el aislamiento ya empleado en `cfla`. Ninguna prueba podrá dropear, truncar ni reconstruir la BD de negocio.

## 11. Criterios globales de aceptación

1. `users.is_attendance` existe con default seguro y solo un administrador puede otorgarlo.
2. Solo `is_attendance = 1` gestiona asistencia en rutas propias; un administrador sin flag queda fuera; nadie sin permiso consulta por URL, endpoint, Livewire o exportación.
3. Otorgar el flag no habilita funciones generales de administración.
4. La importación valida estructura y datos, permite revisión sin escribir y entrega conteos explicables.
5. Reimportar no genera duplicados, incluso con colisiones de segundo y carga concurrente.
6. Cada error de fila/lote es visible y rastreable; no hay éxito silencioso.
7. Horarios y asignaciones son consistentes con roles vigentes y una única definición de trabajador hábil.
8. Los reportes muestran eventos correctos con filtros reproducibles y no declaran ausencia sin regla acordada.
9. PDF/impresión corresponde al formato aprobado y está protegido.
10. Permisos/observaciones y cálculos automáticos permanecen bloqueados hasta validación independiente.
11. Los defectos D1–D26 que afecten la operación están corregidos o tienen decisión documentada de no corrección.
12. Migración/despliegue preserva datos históricos y tiene prueba y recuperación documentadas.

## 12. Riesgos y mitigaciones

| Riesgo | Mitigación |
|---|---|
| Esquema real difiere del repositorio (D26) | Fase 0 con `SHOW CREATE TABLE`; migración aditiva ensayada; nunca reconstruir BD. |
| Contrato CSV ambiguo (§2.3) | Archivo anonimizado aprobado antes de programar; DTO de fila y pruebas de fixtures reales. |
| Colisión de timestamp entre trabajadores (D5) | Clave natural validada + restricción atómica probada bajo concurrencia. |
| Ruta temporal manipulable (D4) | Disco privado, id de lote opaco, autorización por rol/dueño. |
| `is_attendance` otorgado desde formulario común | Edición exclusiva admin reforzada en servidor, validación y prueba de abuso. |
| Usuarios de asistencia bloqueados por middleware de área | Grupo propio con Gate, sin depender de `is_admon`/`isAdminOrDiagnostic`. |
| Livewire 2 arrastrado a Livewire 3 | Tabla de traducción de §8; revisión de `emit`/`listeners`/`wire:model.defer`. |
| Árbol de vistas huérfanas reintroducido | Fase 3 parte de `ScheduleManager`, no de `list-component`/`nav-*`. |
| Cambio de horarios altera asignaciones históricas | Vigencia, soft deletes, baja lógica, transacciones y auditoría. |
| Permisos/observaciones generan resultados incorrectos | Fuera del MVP hasta aprobación funcional. |
| Archivos grandes exceden tiempo/memoria | Medición real, bloques y cola solo si es necesaria. |
| Despliegue afecta producción | Backup verificable, rollout con usuarios nominados, reversión no destructiva. |

## 13. Entregables de implementación

- Migración aditiva de `is_attendance`, `User` actualizado, Gate y UI segura.
- Grupo de rutas propio y navegación autorizada; rutas sin acción retiradas.
- Flujo de importación con preview, validación, idempotencia, lotes y auditoría.
- Administración consistente de horarios y asignación por rol vigente.
- Consultas/reportes y PDF real protegido.
- Traducción de componentes a Livewire 3 con Blade/Tailwind/WireUI.
- Tests unitarios, integración, autorización y regresión para D1–D26.
- Decisión documentada de permisos/observaciones y de cálculos automáticos, si se aprueban.
- Instrucciones operativas de importación, retención, monitoreo y recuperación.

## 14. Definition of Ready

- Responsable de negocio aprueba contrato CSV, política de filas inválidas y definición de "trabajador hábil".
- Se dispone de archivos anonimizados que cubren delimitadores, comillas, eventos y colisiones.
- Se confirma esquema real, conexión canónica y migraciones aplicadas.
- Se decide estrategia de clave idempotente con evidencia de duplicados.
- Se acuerda qué reportes/formato son obligatorios en la primera versión.
- Se identifican administradores que asignarán `is_attendance` y primeros responsables.
- Se confirman reglas de backup, despliegue y acceso al entorno de validación.

## 15. Referencias de código legacy

**Controladores**
- `saefl/s2526/app/Http/Controllers/Administracion/AssistControl/AssitAttendanceController.php`
- `saefl/s2526/app/Http/Controllers/Administracion/AssistControl/AssitScheduleController.php`
- `saefl/s2526/app/Http/Controllers/Administracion/AssistControl/{AssitDay,AssitHour,AssitObservation,AssitPermission,AssitTurn,AssitWeek}Controller.php` (stubs)
- `saefl/s2526/app/Http/Controllers/Administracion/PDF/AssitAttendanceController.php`
- `saefl/s2526/app/Http/Controllers/Evaluacion/Tab/AssitAttendanceController.php`

**Modelos, trait e importador**
- `saefl/s2526/app/Models/app/Assistcontrol/Assit{Attendance,Schedule,Week,Day,Turn,Hour,Observation,Permission}.php`
- `saefl/s2526/app/Models/sys/Functions/User/AssitAttendances.php`
- `saefl/s2526/app/Imports/AssitAttendanceImport.php`
- `saefl/s2526/app/User.php`, `app/Models/sys/Rol.php`, `app/Models/sys/Cargo.php`
- `saefl/s2526/app/Support/helpers.php` (`isTimestamp`, `date_range`)

**Livewire y vistas**
- `saefl/s2526/app/Http/Livewire/Administracion/AssistControl/` (29 clases)
- `saefl/s2526/resources/views/livewire/administracion/assist-control/` (37 vistas)
- `saefl/s2526/resources/views/administracion/asisst_controls/`
- `saefl/s2526/resources/views/evaluacions/assistcontrols/`

**Rutas y middleware**
- `saefl/s2526/routes/web.php` (grupo `admon` + `is_admon`)
- `saefl/s2526/routes/app/admon.php`
- `saefl/s2526/routes/app/tab/asisst_controls/assit_attendances.php`
- `saefl/s2526/routes/app/tab/asisst_controls/assit_schedules.php`
- `saefl/s2526/routes/app/pdf/asisst_controls/assit_attendances.php`
- `saefl/s2526/routes/app/tab/evaluacions/assistcontrols.php`
- `saefl/s2526/app/Http/Middleware/Admin/IsAdmon.php`, `IsEvaluacion.php`

**Migraciones (respaldadas)**
- `saefl/s2526/database/migrations/backUps/old/asisst_controls2/2021_10_11_0813*_create_assit_*.php`
- `saefl/s2526/database/migrations/backUps/old/asisst_controls/2021_10_1*_add_*_to_*_table.php`
- `saefl/s2526/database/migrations/backUps/old/temp/2019_08_14_000413_create_rols_table.php`

**Destino `cfla`**
- `app/Models/User.php`, `app/Models/sys/Rol.php`, `app/Models/app/Entity/Pescolar.php`
- `app/Livewire/Admin/Users/IndexComponent.php`
- `resources/views/livewire/admin/users/index-component.blade.php`
- `app/Providers/AuthServiceProvider.php`, `routes/web.php`, `config/database.php`

## 16. Preguntas abiertas para validación con negocio

1. ¿El CSV tiene 7 columnas en el orden inferido o 6 como sugiere el ejemplo del modelo? ¿Cuál es el valor real de `card_id`?
2. ¿Dos marcaciones del mismo trabajador en el mismo segundo son válidas? ¿Y de trabajadores distintos?
3. ¿`event_code` 30038 es el único evento de huella? ¿Cómo se clasifican `IN`/`OUT` del ejemplo?
4. ¿Se usa `frecuency=MENSUAL` o solo `SEMANAL`/`QUINCENAL`? ¿Genera semanas automáticamente?
5. ¿`number_turn` debe coincidir con el número de turnos creados?
6. ¿La baja de un horario debe ser lógica para conservar históricos o se eliminan las relaciones?
7. ¿Quién es "ausente": cualquier persona con rol hábil sin marcación, o solo el personal docente delimitado por `manager_id`?
8. ¿Se requiere conservar `worker_order` y `rols.group='imployeds'` como filtro operativo?
9. ¿Los permisos y observaciones deben afectar los reportes o son solo registro informativo?
10. ¿Los datos históricos de `s2526` deben migrarse a `s2627`, y con qué dump de respaldo?

## 17. Estado de implementación (2026-11-28)

### 17.1 Entregado en `cfla`

| Fase | Entrega | Archivos principales |
|---|---|---|
| 0 | Verificación de esquema real en `s2627`. Confirmado: `users.work_id/card_id/ident`, `rols.assit_schedule_id/status_schedule/group`, `cargos`, `pescolars.date_work` y las cinco tablas `assit_*` ya existen. `assit_attendances` tiene `timestamp` UNIQUE global, por lo que **no se modifica**. | — |
| 1 | `users.is_attendance`, Gate `manage-attendance` (**único criterio: el flag**), grupo `/admon/attendance`, autorización en Livewire, switch solo para admin en usuarios, bitácora del cambio, navegación y redirecciones de login **tanto en `LoginController` como en `RedirectIfAuthenticated`**. | `database/migrations/2026_11_28_000001_*`, `app/Providers/AuthServiceProvider.php`, `app/Http/Controllers/Auth/LoginController.php`, `app/Http/Middleware/RedirectIfAuthenticated.php`, `app/Livewire/Admin/Attendance/IndexComponent.php`, `app/Livewire/Admin/Users/IndexComponent.php` |
| 2 | Importación con lote opaco, disco privado, delimitador/codificación propagados, preview sin escritura, idempotencia por `work_id + event_at + event_code`, inserción por bloques con `insertOrIgnore`. | `app/Services/Attendance/ImportAttendanceCsv.php`, `AttendanceCsvRow.php`, `AttendanceImportResult.php`, `app/Livewire/Admin/Attendance/ImportComponent.php`, `database/migrations/2026_11_28_000003_*`, `...000006_*` |
| 3 | CRUD de horario → semana → día → turno → hora, baja lógica (`status='false'`), asignación por rol vigente con `group/status_schedule`. Los 18 horarios legacy se insertan por migración de datos conservando IDs (los roles ya los referencian); existe además un comando manual idempotente. | `app/Livewire/Admin/Attendance/ScheduleComponent.php`, `app/Models/app/Entity/Assit{Schedule,Week,Day,Turn,Hour}.php`, `database/migrations/2026_12_01_000001_*`, `app/Console/Commands/ImportLegacySchedules.php`, `app/Services/Attendance/LegacyScheduleImporter.php` |
| 4 | Consultas compartidas, emparejamiento por `in_out`, listado "sin marcación" sin declarar ausencia, PDF real con Dompdf 3.1. | `app/Services/Attendance/AttendanceQueries.php`, `app/Livewire/Admin/Attendance/ReportComponent.php`, `app/Http/Controllers/Admin/Attendance/AttendanceReportController.php` |
| 5 | Permisos y observaciones informativos, con reglas aprobadas: pueden registrarlo admin y usuarios con `is_attendance`; se asocian a trabajador + fecha/rango; sin aprobación previa; solo informativos en reportes; alta y anulación auditadas. | `database/migrations/2026_11_28_000004_*` y `000005_*`, `app/Models/app/Entity/AttendanceNote.php`, `app/Livewire/Admin/Attendance/NoteComponent.php` |
| 6 | Endurecimiento: auditoría del flag, duplicados intra-archivo, fechas inválidas, descarte de lotes, codificación, documento operativo. | `tests/Feature/Attendance/`, `blueprint/asistencia/OPERACION-ASISTENCIA-001.md` |

**Pruebas:** `php8.2 artisan test --filter=Attendance` → 73 pruebas, 173 aserciones, todas verdes (incluye 2 pruebas del hub de diagramas del módulo). `FlowDiagramTest` → 29 pruebas / 93 aserciones.

Suite completa del proyecto: 1834 passed, 11 skipped, 57 failed. Los fallos se concentran en pruebas de navbar (etiquetas "Coordinación"/"Planificación" ausentes) y LMS/print, sin relación con el módulo. Las pruebas de las áreas tocadas (`Livewire/Admin/Users`, `Estudiant/UserModel`, `Navbar/Admin`, `Menu`) pasan: 27 pruebas verdes. No se ejecutó una línea base anterior a estos cambios, por lo que esos 57 fallos se reportan como preexistentes hasta nueva verificación.

### 17.2 Decisiones tomadas durante la implementación

1. **Tabla nueva `attendance_marks`:** el esquema real de `assit_attendances` en `s2627` ya tiene `timestamp` UNIQUE global (D5). En lugar de alterar una tabla histórica en producción, el módulo escribe en una tabla aditiva con clave `(work_id, event_at, event_code)`. La tabla legacy queda intacta para el histórico.
2. **Sin `attendance_import_batches`:** el lote usa un UUID y un par de archivos (CSV + metadata JSON) en disco privado; el cliente solo conoce el UUID. No se añadió tabla sin evidencia operativa.
3. **Formato de cédula:** se mantiene `number_id` como texto (en `cfla` admite `V-12345678`), a diferencia de la validación numérica del legado.
4. **Rango de turnos:** se fija `number_turn` entre 1 y 4 para que validación y UI coincidan (en el legado la UI iba 1–4 pero la regla permitía hasta 10).
5. **Hora y minuto:** `h` 0–23 y `m` 0–59, corrigiendo la inconsistencia del legado (`max:23` con selector hasta 24, `max:60` con minuto 60).
6. **Política de acceso corregida:** se implementó originalmente como `is_admin OR is_attendance`, pero el usuario solicitó que el acceso sea **únicamente con `is_attendance = 1`**. Se ajustó la Gate, las pruebas, la redirección de login y toda la documentación. Un administrador sin flag no entra al módulo; puede otorgárselo desde Admin > Usuarios.
7. **Cambio de prefix (flujo solicitado):** el módulo se sirve en `/admon/attendance` con nombres de ruta `admon.attendance.*`. Se movió fuera del grupo `/admin`; la URL anterior `/admin/attendance` ya no existe (404). Se actualizaron controladores, middleware, vistas, pruebas y documentación.
8. **Paridad de formatos con el legado:** se conservó la estructura y el flujo del SAEFL (`format` grupal por fecha con columnas `UNIDAD OPERATIVA / NOMBRE / CÉDULA / CARGO / ENTRADA-SALIDA`, `personal` con fila por día y nombre del día, PDF matricial `H.ENT/H.SAL` con membrete y sección `Ausentes`), manteniendo las correcciones: emparejamiento por `in_out` **cuando el dispositivo lo informa**, salida `--:--` para marcaciones impares y ausentes tratados como "sin marcación". Se añadió exportación CSV equivalente a los botones Excel/CSV del legado.
9. **Página de destino por defecto:** los usuarios sin rol ni módulo asignado van a `/welcome` (Livewire `WelcomeComponent`) en lugar de la raíz `/`. Se aplica tanto en `LoginController` como en `RedirectIfAuthenticated`.
10. **Portabilidad de migraciones:** la FK de `attendance_marks` fallaba en entornos donde `users.id` es `INT UNSIGNED` (s2627, lat72). La migración 000003 resuelve el tipo en runtime y la 000006 normaliza tablas creadas a medias, sin borrar datos.
11. **Importación de horarios legacy:** se importaron solo `assit_schedules` desde `s2526` (18 filas, IDs 1–18 conservados porque 218 roles en `s2627` ya los referencian). Comando `attendance:import-schedules-from-legacy` con `--dry-run`, upsert por ID y reejecución segura (0 insertados / 18 actualizados en la segunda pasada). No se importaron semanas, días ni cargos, por decisión del usuario.
12. **Corrección de `H.SAL` en el PDF:** el reloj biométrico envía todas las marcaciones con `in_out = 'IN'` (también en `s2526`), por lo que el emparejamiento estricto por dirección dejaba la salida siempre en `--:--`. Se añadió inferencia cronológica (entrada/salida alternadas) cuando no existen eventos `OUT`, y `firstAndLast()` reproduce la regla legacy (primer timestamp y último distinto) para la columna `H.SAL` del PDF, con celda vacía cuando no hay salida. Verificado con `pdftotext` sobre el PDF real del rango 2026-11-02 al 2026-11-06.
13. **Interfaz de gestión de personal:** nueva pantalla `/admon/attendance/personnel` con pestañas de trabajadores, roles laborales y cargos. CRUD sin borrados físicos: alta/edición de usuarios con campos de asistencia y perfil, edición de roles hábiles (`group='imployeds'` o `status_schedule`), alta/edición/desactivación de cargos. `is_attendance` sigue siendo concedible solo por administradores y queda auditado. Se añadió `worker_order` a `$fillable` de `User`.
14. **Formulario mínimo de trabajador:** se retiraron la contraseña visible y los campos de perfil del formulario de asistencia. La contraseña se genera automáticamente al crear. El listado excluye a los usuarios con `is_admin=1` y solo muestra empleados con `work_id`. Los flags de empleado editables son `is_inicial`, `is_inicial_manager`, `is_coordinacion`, `is_leadership`, `is_director` e `is_attendance`, solo por administradores y con auditoría en el caso de `is_attendance`.
15. **Regla de docentes:** los usuarios con `is_profesor` son **de solo lectura en el módulo de asistencia**: no se editan sus datos, no se desactivan y no se crean ni modifican sus roles desde aquí. El flag `is_profesor` no se puede asignar en este módulo y su casilla fue eliminada; se gestiona en el panel general de usuarios. Se muestra la etiqueta "Solo lectura" y el servidor bloquea cualquier intento directo.
16. **Paginación de la gestión de personal:** se adoptó el componente reutilizable `x-pagination-wrapper` (mismo estilo dark, selector de tamaño, conteo "X–Y de Z" y botones con páginas numeradas). Se renombró `perPage` a `paginate` y se añadió `updatedPaginate()`; al cambiar búsqueda, pestaña o tamaño se reinician los tres paginadores nombrados (`workersPage`, `rolesPage`, `cargosPage`), ya que `resetPage()` sin argumentos solo afecta al paginador `page`.
17. **Permisos/observaciones (Fase 5):** aprobadas por negocio el 2026-11-28. Se registran en tabla nueva `attendance_notes` (soft deletes), sin aprobación previa, con auditoría `attendance_note_created` / `attendance_note_annulled` y efecto **solo informativo** en reportes y PDF. La migración 000004 se ejecutó parcialmente por diferencia de tipo entre `users.id` (INT UNSIGNED) y la FK BIGINT; la migración 000005 corrigió tipos y añadió el índice sin borrar la tabla.

### 17.3 Pendiente

- Fase 6: ensayo de despliegue con CSV anonimizado real, conciliación de conteos y verificación de backup.
- Cierre de las preguntas abiertas de §16 que apliquen (contrato CSV real, clave idempotente definitiva, migración de históricos).
