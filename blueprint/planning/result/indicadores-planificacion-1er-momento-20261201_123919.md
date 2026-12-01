---
title: "Indicadores de Planificación — Snapshot de datos"
document_type: "dataset_snapshot_for_llm"
language: "es-VE"
generated_at: "2026-12-01T12:39:19-04:00"
source_url: "https://uefrayluisamigosf.com/app/planning/indicators"
selected_lapso: "1ER MOMENTO"
selected_peducativo: "Todos"
selected_pestudio: "Todos"
selected_grado: "Todos"
selected_profesor: "Todos"
---

# Indicadores de Planificación — Snapshot de datos

> **Documento generado automáticamente** el 01/12/2026 12:39 desde `https://uefrayluisamigosf.com/app/planning/indicators`.
> Alcance temporal: Lapso **1ER MOMENTO** (01/07/2026 – 12/12/2026).
>
> Este archivo es un **snapshot reproducible** del dashboard: contiene los datos visibles, las definiciones de cada indicador, el contexto del dominio y observaciones sobre la calidad de los datos. Está pensado como insumo para que un LLM redacte un informe ejecutivo con rigor técnico (nivel staff engineer) y claridad pedagógica.

## 1. Cómo leer este documento

El documento sigue el mismo orden que la pantalla:

1. **Contexto del dominio** y glosario para interpretar los términos académicos.
2. **Filtros aplicados** y **criterios metodológicos** (qué se incluye y qué se excluye).
3. **Resumen global** (KPIs institucionales, no dependen de los filtros).
4. **Pestaña 1 — Indicadores por programa educativo**.
5. **Pestaña 2 — Profesores con carga académica activa**.
6. **Pestaña 3 — Indicadores de actividades**.
7. **Pestaña 4 — Indicadores de lecciones**.
8. **Series temporales** de los gráficos.
9. **Observaciones**, **guía de análisis** y **apéndices** con datos planos y trazabilidad técnica.

Cada tabla incluye, cuando aplica, la **definición** y la **forma de cálculo** del indicador. Las cifras están formateadas con separador de miles y punto decimal. Los porcentajes se expresan sobre una base explícita para evitar ambigüedad.

**Regla de oro para el análisis:** ningún indicador debe interpretarse de forma aislada. La cobertura curricular, la participación docente, el seguimiento y la aprobación describen dimensiones distintas del mismo proceso de planificación; las conclusiones deben cruzar al menos dos de ellas y contrastarse con las limitaciones de datos de la sección 11.

## 2. Contexto del dominio

### 2.1 Jerarquía académica

```text
Peducativo (Programa Educativo: Inicial, Primaria, Media General, ...)
└── Pestudio (Plan de Estudio: una oferta concreta del programa)
    ├── Grado (nivel/año: 1ER GRADO, 4TO AÑO, ...)
    │   └── Sección (grupo: A, B, ...)
    └── Pensum (Área de Formación)
        └── Asignatura (materia concreta)

Pevaluación = carga académica = Profesor × Sección × Pensum × Lapso
```

Una **pevaluación** es la unidad atómica de planificación: relaciona a un profesor con una sección y un área de formación durante un lapso. Las actividades, las evaluaciones y las lecciones LMS cuelgan de la pevaluación. Por eso todos los indicadores de este dashboard se calculan, directa o indirectamente, sobre pevaluaciones.

### 2.2 Glosario operativo

| Término | Definición | Uso en este dashboard |
|---|---|---|
| **Lapso** | Momento académico del año escolar (1ER, 2DO, 3ER MOMENTO) con fecha inicial y final. | Delimita el período de todos los tabs y de la mayoría de los gráficos. |
| **Peducativo** | Programa o nivel educativo (Educación Inicial, Primaria, Media General…). | Agrupa los indicadores de nivel macro. |
| **Pestudio** | Plan de estudio concreto dentro de un programa. | Unidad de comparación intermedia. |
| **Grado** | Año o nivel dentro de un plan de estudio. | Filtro y contexto de la carga. |
| **Sección** | Grupo de estudiantes dentro de un grado (A, B, …). | Identifica el grupo que recibe la carga. |
| **Pensum / Área de Formación** | Componente curricular que agrupa una asignatura dentro de un grado. | Denominador de la cobertura curricular. |
| **Asignatura** | Materia específica (Matemática, Lengua, …). | Detalle curricular de la carga. |
| **Pevaluación / Carga académica** | Asignación de un profesor a una sección y un pensum en un lapso. | Unidad base de conteo. |
| **Actividad** | Planificación registrada por el profesor dentro de una carga (con fecha inicial/final, tema, estrategias, etc.). | Base de los indicadores de actividades. |
| **Lección LMS** | Actividad con contenido digital (secciones, recursos, enlaces o embeds HTML). | Base de los indicadores de lecciones. |
| **Boletín** | Registro de nota de un estudiante en una evaluación de la carga. | Base del promedio de notas (Prom.Notas). |
| **Diagnóstico** | Instrumento de evaluación diagnóstica asociado a competencias/indicadores. | KPI global de diagnósticos. |
| **`is_inicial`** | Marca en `users` que identifica al personal de Educación Inicial. | Criterio de exclusión de la pestaña Profesores e indicadores de actividades. |

## 3. Filtros aplicados

Los siguientes filtros están activos en el momento de generar el archivo. Las tablas de datos ya los incorporan, salvo donde se indique lo contrario.

| Filtro | Valor | ID | Detalle |
|---|---|---|---|
| Lapso | 1ER MOMENTO | 1 | 01/07/2026 – 12/12/2026 |
| Programa educativo | Todos | — | — |
| Plan de estudio | Todos | — | — |
| Grado | Todos | — | — |
| Profesor | Todos | — | CI: — |

### 3.1 Rangos temporales de los gráficos

| Gráfico | Ventana temporal |
|---|---|
| Actividades por fecha de inicio | últimos 7 días |
| Lecciones por día | últimos 7 días |
| Publicaciones programadas por día | últimos 7 días |
| Flujo de registros (global) | todo el historial |

### 3.2 Programas educativos incluidos

**EDUCACION INICIAL**, **EDUCACION PRIMARIA**, **EDUCACION MEDIA GENERAL**

### 3.3 Lapsos disponibles y cargas registradas

- **1ER MOMENTO** (seleccionado): 01/07/2026 – 12/12/2026 — 338 carga(s) registrada(s).
- **2DO MOMENTO**: 08/01/2027 – 20/04/2027 — 0 carga(s) registrada(s).
- **3ER MOMENTO**: 21/04/2027 – 18/07/2027 — 0 carga(s) registrada(s).

> **Nota:** un lapso sin cargas registradas produce tabs vacíos; no necesariamente implica un error, sino ausencia de planificación cargada para ese período.

## 4. Criterios de inclusión y metodología

### 4.1 Carga académica activa

Una carga se considera **activa** solo si toda la cadena está vigente:

1. `pevaluacions.deleted_at IS NULL`.
2. `profesors.status_active = 'true'` y `profesors.deleted_at IS NULL`.
3. `seccions.status_active = 'true'` y `seccions.deleted_at IS NULL`.
4. `grados.status_active = 'true'` y `grados.deleted_at IS NULL`; el grado se obtiene desde la sección (`seccions.grado_id`).
5. `pestudios.status_active = 'true'` y `pestudios.deleted_at IS NULL`.
6. `pensums.status_active = 1` y `pensums.deleted_at IS NULL`.
7. `asignaturas.deleted_at IS NULL`.
8. **Coherencia curricular:** `pensums.grado_id = grados.id` y `pensums.pestudio_id = pestudios.id`. Una carga cuyo pensum pertenece a otro grado o plan queda fuera del universo activo.

### 4.2 Exclusión de Educación Inicial (`is_inicial`)

Los profesores cuyo usuario tiene `users.is_inicial = 1` usan una **metodología distinta** para planificar actividades. Sus registros no son comparables con los del resto de la carga académica y, por diseño:

- **no aparecen** en la pestaña **Profesores**;
- **no se cuentan** en los indicadores de la pestaña **Actividades** (total, cobertura, participación, seguimiento, aprobación y supervisión);
- el promedio de notas (`Prom.Notas`) se calcula solo sobre los profesores listados.

Los nombres de los profesores excluidos por este criterio se incluyen en la sección 7 para facilitar la auditoría.

### 4.3 Lecciones con contenido LMS

Una actividad se cuenta como **lección** solo si tiene al menos una sección, recurso, enlace o embed HTML asociado (`Activity::withLmsContent()`). No se cuentan actividades vacías ni borradores sin contenido. Esta definición es la misma del monitor LMS y del KPI global de lecciones.

### 4.4 Estado y borrado lógico

- `Pestudio` **no** usa `SoftDeletes`, aunque la tabla tenga `deleted_at`; por eso el filtro se aplica explícitamente en las consultas.
- `Grado`, `Seccion`, `Pensum`, `Pevaluacion`, `Profesor`, `Asignatura` y `Activity` sí usan borrado lógico.
- Los estados conviven con dos codificaciones históricas: `'true'`/`'false'` en `profesors`, `grados`, `seccions`, `pestudios` y `pevaluacions`; `0`/`1` en `pensums`. Comparar con el tipo correcto evita falsos negativos.

### 4.5 Alcance de los filtros y criterios por pestaña

| Pestaña | Universo de datos | Carga activa | Excluye `is_inicial` | Filtro Profesor |
|---|---|---|---|---|
| 1. Indicadores principales | Actividades y lecciones de todas las cargas de los planes; profesores con carga activa. | Parcial: aplica al conteo de profesores. | No | No |
| 2. Profesores | Profesores con carga activa en el lapso. | Sí | Sí | Sí |
| 3. Actividades | Cargas activas del programa en el lapso. | Sí | Sí | No |
| 4. Lecciones | Todas las cargas de los planes en el lapso. | No | No | No |

> **Lectura para el LLM:** si el usuario seleccionó un profesor, la pestaña 2 y los gráficos responden a ese filtro; las pestañas 1, 3 y 4 mantienen su agregación por programa/plan. No interpretes una cifra de las pestañas 1, 3 o 4 como “del profesor seleccionado”. Esta tabla es la fuente de verdad sobre el alcance.

### 4.6 Efecto real de cada filtro

| Filtro | Qué restringe realmente |
|---|---|
| **Lapso** | El universo temporal de las pestañas 1–4 y la ventana base de los gráficos. |
| **Programa educativo** | El conjunto de planes de estudio considerados en todas las secciones. |
| **Plan de estudio** | Reduce el análisis a ese plan. |
| **Grado** | Reduce el análisis al **plan** al que pertenece el grado. En las pestañas 1, 2, 3 y 4 **no** desagrega las filas dentro del plan; en los gráficos de series sí filtra la carga por grado (join con `seccions`). |
| **Profesor** | Solo afecta a la pestaña 2 y a los tres gráficos de series. No altera las pestañas 1, 3 ni 4. |
| **Rangos de gráficos** | Solo mueven la ventana temporal del gráfico correspondiente. |

> **Consecuencia práctica:** al seleccionar un grado, las cifras por programa siguen representando al plan completo. No afirmes que una actividad pertenece a ese grado si la tabla solo está agregada por plan; el detalle por grado no forma parte de este snapshot.

## 5. Resumen global (KPIs institucionales)

Estos valores son **globales**: no dependen del lapso seleccionado ni de los filtros de la pantalla. Sirven como contexto de escala y deben citarse como tales en cualquier informe.

| Indicador | Valor | Definición | Lectura |
|---|---|---|---|
| Actividades registradas | 4,149 | Total histórico de actividades en la plataforma. | No depende del lapso ni de los filtros. |
| Actividades aprobadas | 2,455 | Actividades con `status = true`. | Indicador institucional acumulado. |
| Actividades con comentario | 1 | Actividades con al menos un comentario de seguimiento. | Mide interacción/retroalimentación. |
| Diagnósticos activos | 1 | Instrumentos diagnósticos con `active = true`. | No depende del lapso. |
| Estudiantes diagnosticados | 441 | Estudiantes únicos con sesión de diagnóstico. | Universo global. |
| Respuestas de diagnóstico | 37,442 | Respuestas registradas en instrumentos. | Volumen de evidencia diagnóstica. |
| Precisión media | 57.7% | Precisión promedio global de las respuestas. | Calidad del diagnóstico. |
| Profesores activos | 51 | Profesores activos con al menos una pevaluación. | No distingue cadena activa ni `is_inicial`. |
| Pevaluaciones registradas | 338 | Total histórico de cargas académicas. | Incluye cargas de lapsos anteriores. |
| Diagnósticos (profesores) | 1 | Instrumentos activos mostrados en la tarjeta de profesores. | Mismo valor que “Diagnósticos activos”. |
| Lecciones totales | 68 | Actividades con contenido LMS. | Definición de la sección 4.3. |
| Lecciones publicadas | 6 (8.8%) | Publicaciones con `status = PUBLISHED` y `published_at` no nulo. | Porcentaje sobre lecciones totales. |
| Lecciones programadas | 1 (1.5%) | Publicaciones con `publish_at` y estado distinto de `PUBLISHED`. | Porcentaje sobre lecciones totales. |

## 6. Pestaña 1 — Indicadores por programa educativo

### 6.1 Comparativo entre programas

| Programa | Actividades | Profesores con carga | Lecciones | Grados | Pensums | Planes |
|---|---|---|---|---|---|---|
| EDUCACION INICIAL | 133 | 8 | 0 | 3 | 21 | 1 |
| EDUCACION PRIMARIA | 2,285 | 27 | 13 | 6 | 72 | 1 |
| EDUCACION MEDIA GENERAL | 1,731 | 23 | 55 | 11 | 123 | 2 |

> **Cómo leer:** las actividades y lecciones son volúmenes absolutos, por lo que programas más grandes tienden a mostrar cifras mayores. Para comparar eficiencia, usa los indicadores normalizados de las pestañas 3 y 4 (cobertura, participación, aprobación, porcentajes de publicación).

### 6.2. EDUCACION INICIAL

> EDUCACION INICIAL

**Planes de estudio del programa (1):**

- **EDUCACION INICIAL** (`20000`)

| Indicador | Valor | Definición |
|---|---|---|
| Actividades registradas | 133 | Actividades de las cargas del programa en el lapso seleccionado. |
| Profesores con carga | 8 | Profesores distintos con cadena de carga activa (incluye `is_inicial` en esta pestaña). |
| Lecciones registradas | 0 | Actividades con contenido LMS en las cargas del programa. |
| Grados | 3 | Grados vigentes de los planes del programa. |
| Pensums (áreas de formación) | 21 | Áreas de formación vigentes de los planes del programa. |

### 6.3. EDUCACION PRIMARIA

> EDUCACION PRIMARIA

**Planes de estudio del programa (1):**

- **EDUCACION PRIMARIA** (`21000`)

| Indicador | Valor | Definición |
|---|---|---|
| Actividades registradas | 2,285 | Actividades de las cargas del programa en el lapso seleccionado. |
| Profesores con carga | 27 | Profesores distintos con cadena de carga activa (incluye `is_inicial` en esta pestaña). |
| Lecciones registradas | 13 | Actividades con contenido LMS en las cargas del programa. |
| Grados | 6 | Grados vigentes de los planes del programa. |
| Pensums (áreas de formación) | 72 | Áreas de formación vigentes de los planes del programa. |

### 6.4. EDUCACION MEDIA GENERAL

> EDUCACION MEDIA GENERAL

**Planes de estudio del programa (2):**

- **EDUCACION MEDIA GENERAL** (`31059`)
- **EDUCACION MEDIA GENERAL CIENCIA Y TECNOLOGIA** (`31059B`)

| Indicador | Valor | Definición |
|---|---|---|
| Actividades registradas | 1,731 | Actividades de las cargas del programa en el lapso seleccionado. |
| Profesores con carga | 23 | Profesores distintos con cadena de carga activa (incluye `is_inicial` en esta pestaña). |
| Lecciones registradas | 55 | Actividades con contenido LMS en las cargas del programa. |
| Grados | 11 | Grados vigentes de los planes del programa. |
| Pensums (áreas de formación) | 123 | Áreas de formación vigentes de los planes del programa. |

## 7. Pestaña 2 — Profesores con carga académica activa

### 7.1 Comparativo por programa

| Programa | Profesores | Actividades | Lecciones | Prom.Notas |
|---|---|---|---|---|
| EDUCACION INICIAL | 5 | 0 | 0 | 0.00 |
| EDUCACION PRIMARIA | 27 | 0 | 0 | 0.00 |
| EDUCACION MEDIA GENERAL | 23 | 0 | 0 | 0.00 |

> **Prom.Notas** no es una nota de estudiantes: es el promedio de **boletines registrados por profesor** (IEE promedio). Si la base no tiene boletines para el lapso, el valor será 0.00 aunque existan actividades.

### 7.2. EDUCACION INICIAL

| Métrica | Valor | Definición |
|---|---|---|
| Profesores listados | 5 | Docentes con carga activa y `is_inicial = false`. |
| Actividades (suma) | 0 | Suma de actividades por docente en este programa. |
| Lecciones (suma) | 0 | Suma de actividades con contenido LMS por docente. |
| Prom.Notas | 0.00 | Promedio ponderado de boletines por profesor (IEE promedio); 0 si no hay boletines. |

| # | Profesor | Cédula | Actividades | % Aprobación | Lecciones |
|---|---|---|---|---|---|
| 1 | BAZÁN GUEVARA ANNA YULIANNY | 27699587 | 0 | — | 0 |
| 2 | D´LIMA OVIEDO MARIA MILAGRO | 20464137 | 0 | — | 0 |
| 3 | IBARRA ANA | 26943943 | 0 | — | 0 |
| 4 | MUÑOZ GALUP JOSÉ DELFIN | 12083718 | 0 | — | 0 |
| 5 | SALAS GRATEROL RICHARD JOSE | 15483521 | 0 | — | 0 |

**Profesores excluidos por `is_inicial` en este programa:**

- ALVARADO URRICHE NILINSKA YANNETH — CI 15108396
- CASTILLO RODRIGUEZ KELLIMAR NILIEV — CI 16260832
- ESCALONA CHIRINOS YENDRI CAROLINA — CI 17679039

> **Nota metodológica:** el porcentaje de aprobación se calcula como actividades aprobadas ÷ actividades registradas del docente. Este programa aplica los criterios de carga activa y exclusión de Educación Inicial descritos en la sección 4.

### 7.3. EDUCACION PRIMARIA

| Métrica | Valor | Definición |
|---|---|---|
| Profesores listados | 27 | Docentes con carga activa y `is_inicial = false`. |
| Actividades (suma) | 0 | Suma de actividades por docente en este programa. |
| Lecciones (suma) | 0 | Suma de actividades con contenido LMS por docente. |
| Prom.Notas | 0.00 | Promedio ponderado de boletines por profesor (IEE promedio); 0 si no hay boletines. |

| # | Profesor | Cédula | Actividades | % Aprobación | Lecciones |
|---|---|---|---|---|---|
| 1 | BARICO ANDREINA | V-22308582 | 0 | — | 0 |
| 2 | BAZAN BERMUDEZ AGNES CECILIA | 4123862 | 0 | — | 0 |
| 3 | BAZÁN GUEVARA ANNA YULIANNY | 27699587 | 0 | — | 0 |
| 4 | BERRIZ DORANTE RODERYT JAVIER | 18302157 | 0 | — | 0 |
| 5 | BOCANEGRA VIRGÜEZ ELIZABETH LUISANA | 18995687 | 0 | — | 0 |
| 6 | COLMENAREZ MUÑOZ CECILIA ROSA | 4476763 | 0 | — | 0 |
| 7 | CORDERO CAMACHO MARIEL MILAGROS | V-18546428 | 0 | — | 0 |
| 8 | CRESPO LEON ADA GRISELDA | 16955322 | 0 | — | 0 |
| 9 | D´LIMA OVIEDO MARIA MILAGRO | 20464137 | 0 | — | 0 |
| 10 | DOMINGUEZ RAFAELA MIREYA | 7583743 | 0 | — | 0 |
| 11 | ESPOSITO RIANA | 12083389 | 0 | — | 0 |
| 12 | FERNANDEZ YOVERA LENIN ALBERTO | 17700109 | 0 | — | 0 |
| 13 | GARRIDO MARIANGEL | 23573152 | 0 | — | 0 |
| 14 | GUEDEZ NADAL GELIBETH COROMOTO | V-115768626 | 0 | — | 0 |
| 15 | LUGO TERAN XIOLEIDYS VANESSA | 15284496 | 0 | — | 0 |
| 16 | MATOS CONTRERAS NARDA MARIA | 6823506 | 0 | — | 0 |
| 17 | MUÑOZ GALUP JOSÉ DELFIN | 12083718 | 0 | — | 0 |
| 18 | ORDOÑEZ PEREZ MOISES EDUARDO | 17611704 | 0 | — | 0 |
| 19 | OROPEZA COLMENAREZ IBRANNY CAROLINA | 19062348 | 0 | — | 0 |
| 20 | PÉREZ SALAS MARÍA GABRIELA | 13230943 | 0 | — | 0 |
| 21 | PUERTAS YANEZ YVONNE LETICIA | 7913801 | 0 | — | 0 |
| 22 | PULGAR BARILLAS JOSE LEONARDO | V-13313317 | 0 | — | 0 |
| 23 | SALAS GRATEROL RICHARD JOSE | 15483521 | 0 | — | 0 |
| 24 | SANCHEZ PARRA VANESSA DEL CARMEN | 17641770 | 0 | — | 0 |
| 25 | SEQUERA LOVERA HEIRA MARIEL | 12286317 | 0 | — | 0 |
| 26 | TOVAR ALEJOS SCARLET ANAIS | 17255816 | 0 | — | 0 |
| 27 | VAN DENKER CORDIDO ANNE CAROLINA | 10368288 | 0 | — | 0 |

**Profesores excluidos por `is_inicial` en este programa:**

No hay profesores `is_inicial` con carga en este programa (o el filtro de profesor los excluye).

> **Nota metodológica:** el porcentaje de aprobación se calcula como actividades aprobadas ÷ actividades registradas del docente. Este programa aplica los criterios de carga activa y exclusión de Educación Inicial descritos en la sección 4.

### 7.4. EDUCACION MEDIA GENERAL

| Métrica | Valor | Definición |
|---|---|---|
| Profesores listados | 23 | Docentes con carga activa y `is_inicial = false`. |
| Actividades (suma) | 0 | Suma de actividades por docente en este programa. |
| Lecciones (suma) | 0 | Suma de actividades con contenido LMS por docente. |
| Prom.Notas | 0.00 | Promedio ponderado de boletines por profesor (IEE promedio); 0 si no hay boletines. |

| # | Profesor | Cédula | Actividades | % Aprobación | Lecciones |
|---|---|---|---|---|---|
| 1 | ALVAREZ AGUILAR TANIA ELISA | 10365854 | 0 | — | 0 |
| 2 | BOCANEGRA VIRGÜEZ ELIZABETH LUISANA | 18995687 | 0 | — | 0 |
| 3 | CORTEZ ALEJOS CARMIN ANDREINA | 20892623 | 0 | — | 0 |
| 4 | CORTEZ ALEJOS JACOBO ALFONSO | 19355431 | 0 | — | 0 |
| 5 | FERNANDEZ YOVERA LENIN ALBERTO | 17700109 | 0 | — | 0 |
| 6 | FUENTES HENRRY EULER | 5643209283 | 0 | — | 0 |
| 7 | LUJANO MEZA SOLEIL DE LOS ÁNGELES | 20319608 | 0 | — | 0 |
| 8 | MENDOZA FIGUEIRA AURA JOSEFINA | 5465942 | 0 | — | 0 |
| 9 | MUÑOZ GALUP JOSÉ DELFIN | 12083718 | 0 | — | 0 |
| 10 | ORDOÑEZ PEREZ MOISES EDUARDO | 17611704 | 0 | — | 0 |
| 11 | OROPEZA COLMENAREZ IBRANNY CAROLINA | 19062348 | 0 | — | 0 |
| 12 | PULGAR BARILLAS JOSE LEONARDO | V-13313317 | 0 | — | 0 |
| 13 | RIOS DEVIEZ MILAGROS DEL CARMEN | 11274339 | 0 | — | 0 |
| 14 | RIVERO ESCUDERO JOSÉ DE LA CRUZ | 19454303 | 0 | — | 0 |
| 15 | RODRIGUEZ PINEDA ZULAY COROMOTO | 7575861 | 0 | — | 0 |
| 16 | SALAS GRATEROL RICHARD JOSE | 15483521 | 0 | — | 0 |
| 17 | SUESCUN ESPINOZA BARBARA MARIA | V-17390650 | 0 | — | 0 |
| 18 | TORRES VILLALOBOS JOSÉ GABRIEL | 28121558 | 0 | — | 0 |
| 19 | BERRIZ DORANTE RODERYT JAVIER | 18302157 | 0 | — | 0 |
| 20 | GÓMEZ LUZKARIN | 18661994 | 0 | — | 0 |
| 21 | IBARRA ANA | 26943943 | 0 | — | 0 |
| 22 | MALDONADO GIMENEZ VICTOR HUGO | 12280253 | 0 | — | 0 |
| 23 | MATOS CONTRERAS NARDA MARIA | 6823506 | 0 | — | 0 |

**Profesores excluidos por `is_inicial` en este programa:**

No hay profesores `is_inicial` con carga en este programa (o el filtro de profesor los excluye).

> **Nota metodológica:** el porcentaje de aprobación se calcula como actividades aprobadas ÷ actividades registradas del docente. Este programa aplica los criterios de carga activa y exclusión de Educación Inicial descritos en la sección 4.

## 8. Pestaña 3 — Indicadores de actividades

### 8.1 Comparativo por programa

| Programa | Cargas activas | Actividades | Cobertura | Participación | Seguimiento | Aprobación | Supervisión |
|---|---|---|---|---|---|---|---|
| EDUCACION INICIAL | 12 | 132 | 11.00 | 100.0% | 0.0% | 43.9% | 0.0% |
| EDUCACION PRIMARIA | 132 | 2,285 | 17.31 | 100.0% | 3.6% | 72.3% | 0.0% |
| EDUCACION MEDIA GENERAL | 130 | 1,679 | 12.92 | 100.0% | 2.6% | 43.2% | 0.0% |

> **Advertencia de interpretación:** una cobertura alta con aprobación baja sugiere volumen de planificación sin validación; una participación baja con cobertura alta sugiere concentración de la planificación en pocos docentes. Cruza siempre cobertura × participación × aprobación.

### 8.2. EDUCACION INICIAL

- **Cargas activas del programa (universo):** 12
- **Actividades registradas en ese universo:** 132

| Indicador | Valor | Fórmula / denominador | Interpretación |
|---|---|---|---|
| Total de actividades planificadas | 132 | Conteo de actividades de las cargas activas del programa. | Volumen absoluto de planificación. |
| Cobertura curricular | 11.00 | Actividades ÷ cargas activas (`12`). | Promedio de actividades por área de formación; mide densidad de planificación. |
| Participación | 100.0% | Profesores con al menos una actividad ÷ profesores con carga activa. | Porcentaje de docentes que efectivamente planificaron. |
| Seguimiento | 0.0% | Actividades con comentario ÷ total de actividades. | Mide retroalimentación y acompañamiento. |
| Aprobación | 43.9% | Actividades aprobadas ÷ total de actividades. | Mide validación de la planificación. |
| Supervisión | 0.0% | Cargas con observaciones ÷ cargas activas. | Mide seguimiento directivo sobre la carga. |

> Este programa aplica los criterios de carga activa y exclusión de `is_inicial`. La cobertura y la supervisión usan como denominador las **cargas activas**, no el total histórico.

### 8.3. EDUCACION PRIMARIA

- **Cargas activas del programa (universo):** 132
- **Actividades registradas en ese universo:** 2,285

| Indicador | Valor | Fórmula / denominador | Interpretación |
|---|---|---|---|
| Total de actividades planificadas | 2,285 | Conteo de actividades de las cargas activas del programa. | Volumen absoluto de planificación. |
| Cobertura curricular | 17.31 | Actividades ÷ cargas activas (`132`). | Promedio de actividades por área de formación; mide densidad de planificación. |
| Participación | 100.0% | Profesores con al menos una actividad ÷ profesores con carga activa. | Porcentaje de docentes que efectivamente planificaron. |
| Seguimiento | 3.6% | Actividades con comentario ÷ total de actividades. | Mide retroalimentación y acompañamiento. |
| Aprobación | 72.3% | Actividades aprobadas ÷ total de actividades. | Mide validación de la planificación. |
| Supervisión | 0.0% | Cargas con observaciones ÷ cargas activas. | Mide seguimiento directivo sobre la carga. |

> Este programa aplica los criterios de carga activa y exclusión de `is_inicial`. La cobertura y la supervisión usan como denominador las **cargas activas**, no el total histórico.

### 8.4. EDUCACION MEDIA GENERAL

- **Cargas activas del programa (universo):** 130
- **Actividades registradas en ese universo:** 1,679

| Indicador | Valor | Fórmula / denominador | Interpretación |
|---|---|---|---|
| Total de actividades planificadas | 1,679 | Conteo de actividades de las cargas activas del programa. | Volumen absoluto de planificación. |
| Cobertura curricular | 12.92 | Actividades ÷ cargas activas (`130`). | Promedio de actividades por área de formación; mide densidad de planificación. |
| Participación | 100.0% | Profesores con al menos una actividad ÷ profesores con carga activa. | Porcentaje de docentes que efectivamente planificaron. |
| Seguimiento | 2.6% | Actividades con comentario ÷ total de actividades. | Mide retroalimentación y acompañamiento. |
| Aprobación | 43.2% | Actividades aprobadas ÷ total de actividades. | Mide validación de la planificación. |
| Supervisión | 0.0% | Cargas con observaciones ÷ cargas activas. | Mide seguimiento directivo sobre la carga. |

> Este programa aplica los criterios de carga activa y exclusión de `is_inicial`. La cobertura y la supervisión usan como denominador las **cargas activas**, no el total histórico.

## 9. Pestaña 4 — Indicadores de lecciones

### 9.1 Comparativo por programa

| Programa | Lecciones | Publicadas | Programadas | Borradores | Lec./Plan | Participación | Supervisión |
|---|---|---|---|---|---|---|---|
| EDUCACION INICIAL | 0 | 0 (0.0%) | 0 (0.0%) | 0 (0.0%) | 0.00 | 0.0% | 0.0% |
| EDUCACION PRIMARIA | 13 | 1 (7.7%) | 0 (0.0%) | 12 (92.3%) | 0.10 | 28.6% | 0.0% |
| EDUCACION MEDIA GENERAL | 55 | 5 (9.1%) | 1 (1.8%) | 49 (89.1%) | 0.30 | 36.0% | 0.0% |

> **Lectura:** el porcentaje de borradores es una señal temprana de contenido sin publicar. Un porcentaje alto de programadas indica planificación futura; uno alto de publicadas indica contenido ya disponible para estudiantes.

### 9.2. EDUCACION INICIAL

| Indicador | Valor | Definición |
|---|---|---|
| Total de lecciones | 0 | Actividades con contenido LMS en las cargas del programa. |
| Publicadas | 0 (0.0%) | Publicaciones `PUBLISHED` con `published_at`. |
| Programadas | 0 (0.0%) | Publicaciones con `publish_at` distinto de `PUBLISHED`. |
| Borradores | 0 (0.0%) | Lecciones sin publicación o con contenido aún no publicado. |
| Lecciones por plan | 0.00 | Lecciones ÷ cargas del programa. |
| Participación docente | 0.0% | Docentes con lecciones ÷ docentes con carga (cálculo histórico de esta pestaña). |
| Supervisión | 0.0% | Lecciones con notas ÷ total de lecciones. |

> **Alcance:** esta pestaña conserva el cálculo histórico del dashboard y **no** aplica los criterios de carga activa ni la exclusión de `is_inicial`. Úsala para dimensionar el ecosistema LMS, no para comparar docencia por carga activa.

### 9.3. EDUCACION PRIMARIA

| Indicador | Valor | Definición |
|---|---|---|
| Total de lecciones | 13 | Actividades con contenido LMS en las cargas del programa. |
| Publicadas | 1 (7.7%) | Publicaciones `PUBLISHED` con `published_at`. |
| Programadas | 0 (0.0%) | Publicaciones con `publish_at` distinto de `PUBLISHED`. |
| Borradores | 12 (92.3%) | Lecciones sin publicación o con contenido aún no publicado. |
| Lecciones por plan | 0.10 | Lecciones ÷ cargas del programa. |
| Participación docente | 28.6% | Docentes con lecciones ÷ docentes con carga (cálculo histórico de esta pestaña). |
| Supervisión | 0.0% | Lecciones con notas ÷ total de lecciones. |

> **Alcance:** esta pestaña conserva el cálculo histórico del dashboard y **no** aplica los criterios de carga activa ni la exclusión de `is_inicial`. Úsala para dimensionar el ecosistema LMS, no para comparar docencia por carga activa.

### 9.4. EDUCACION MEDIA GENERAL

| Indicador | Valor | Definición |
|---|---|---|
| Total de lecciones | 55 | Actividades con contenido LMS en las cargas del programa. |
| Publicadas | 5 (9.1%) | Publicaciones `PUBLISHED` con `published_at`. |
| Programadas | 1 (1.8%) | Publicaciones con `publish_at` distinto de `PUBLISHED`. |
| Borradores | 49 (89.1%) | Lecciones sin publicación o con contenido aún no publicado. |
| Lecciones por plan | 0.30 | Lecciones ÷ cargas del programa. |
| Participación docente | 36.0% | Docentes con lecciones ÷ docentes con carga (cálculo histórico de esta pestaña). |
| Supervisión | 0.0% | Lecciones con notas ÷ total de lecciones. |

> **Alcance:** esta pestaña conserva el cálculo histórico del dashboard y **no** aplica los criterios de carga activa ni la exclusión de `is_inicial`. Úsala para dimensionar el ecosistema LMS, no para comparar docencia por carga activa.

## 10. Series temporales

Las series respetan los filtros superiores de la pantalla y su propia ventana temporal. Los flujos de registro son **globales** (no dependen del lapso).

> **Ventanas aplicadas al generar:** actividades: desde 24/11/2026 · lecciones: desde 24/11/2026 · programadas: desde 24/11/2026 · flujos: todo el historial.
>
> Las ventanas son un **límite inferior**: no existe corte superior, por lo que las actividades con `finicial` futura (planificación por adelantado) también aparecen en el gráfico.

> **Alcance de los gráficos:** las series de actividades, lecciones y publicaciones se calculan sobre `pevaluacions` **no eliminadas** del lapso; **no** aplican la cadena completa de carga activa ni la exclusión de `is_inicial`. Por eso sus totales pueden ser mayores o menores que los de las pestañas 2, 3 y 4. No compares un total de gráfico con un indicador de tabla sin declarar la diferencia de universo.

### 10.1 Actividades por fecha de inicio — últimos 7 días

| Fecha | Actividades |
|---|---|
| 2026-11-24 | 51 |
| 2026-11-25 | 47 |
| 2026-11-26 | 35 |
| 2026-11-27 | 48 |
| 2026-11-28 | 1 |
| 2026-11-30 | 98 |
| 2026-12-01 | 40 |
| 2026-12-02 | 40 |
| 2026-12-03 | 31 |
| 2026-12-04 | 34 |
| 2026-12-07 | 27 |
| 2026-12-08 | 18 |
| 2026-12-09 | 18 |
| 2026-12-10 | 6 |
| 2026-12-11 | 9 |
| 2026-12-16 | 3 |

**Total en la ventana:** 506 actividades en 16 día(s).

### 10.2 Lecciones por día — últimos 7 días

> **Cómo se agrupan:** las publicadas se agrupan por `published_at`, las programadas por `publish_at` y los borradores por su fecha de creación (`COALESCE(lms_activity_publications.created_at, activities.created_at)`). Por eso una misma lección puede aparecer en una serie distinta según su estado actual.

*Sin datos para la ventana seleccionada.*

### 10.3 Publicaciones programadas por día — últimos 7 días

> **Qué muestra:** solo publicaciones con `publish_at` no nulo, agrupadas por la fecha programada. Incluye publicaciones ya publicadas si su fecha programada cae en la ventana.

*Sin datos para la ventana seleccionada.*

### 10.4 Flujo de registros (global) — todo el historial

**Actividades creadas** — por `activities.created_at`, sin filtro de lapso ni de programa.

| Fecha | Registros |
|---|---|
| 2026-07-12 | 2 |
| 2026-07-14 | 1 |
| 2026-07-16 | 2 |
| 2026-07-17 | 1 |
| 2026-07-20 | 12 |
| 2026-07-27 | 7 |
| 2026-07-28 | 3 |
| 2026-08-05 | 1 |
| 2026-08-10 | 6 |
| 2026-08-11 | 1 |
| 2026-09-08 | 30 |
| 2026-09-09 | 9 |
| 2026-09-10 | 20 |
| 2026-09-11 | 5 |
| 2026-09-12 | 1 |
| 2026-09-14 | 27 |
| 2026-09-15 | 10 |
| 2026-09-16 | 108 |
| 2026-09-17 | 183 |
| 2026-09-18 | 42 |
| 2026-09-19 | 190 |
| 2026-09-20 | 71 |
| 2026-09-21 | 21 |
| 2026-09-22 | 18 |
| 2026-09-23 | 25 |
| 2026-09-24 | 21 |
| 2026-09-25 | 13 |
| 2026-09-26 | 82 |
| 2026-09-27 | 100 |
| 2026-09-28 | 61 |
| 2026-09-29 | 44 |
| 2026-09-30 | 120 |
| 2026-10-01 | 56 |
| 2026-10-02 | 32 |
| 2026-10-03 | 23 |
| 2026-10-04 | 60 |
| 2026-10-05 | 55 |
| 2026-10-06 | 94 |
| 2026-10-07 | 92 |
| 2026-10-08 | 34 |
| 2026-10-09 | 10 |
| 2026-10-10 | 10 |
| 2026-10-11 | 91 |
| 2026-10-12 | 169 |
| 2026-10-13 | 68 |
| 2026-10-14 | 155 |
| 2026-10-15 | 57 |
| 2026-10-16 | 19 |
| 2026-10-17 | 36 |
| 2026-10-18 | 56 |
| 2026-10-19 | 2 |
| 2026-10-21 | 38 |
| 2026-10-22 | 80 |
| 2026-10-24 | 19 |
| 2026-10-25 | 27 |
| 2026-10-26 | 38 |
| 2026-10-27 | 23 |
| 2026-10-28 | 113 |
| 2026-10-29 | 22 |
| 2026-10-30 | 17 |
| 2026-10-31 | 5 |
| 2026-11-01 | 176 |
| 2026-11-02 | 94 |
| 2026-11-03 | 67 |
| 2026-11-04 | 40 |
| 2026-11-05 | 6 |
| 2026-11-06 | 5 |
| 2026-11-07 | 33 |
| 2026-11-08 | 30 |
| 2026-11-09 | 54 |
| 2026-11-10 | 69 |
| 2026-11-11 | 201 |
| 2026-11-12 | 11 |
| 2026-11-13 | 35 |
| 2026-11-14 | 48 |
| 2026-11-15 | 132 |
| 2026-11-16 | 10 |
| 2026-11-17 | 7 |
| 2026-11-18 | 85 |
| 2026-11-19 | 14 |
| 2026-11-20 | 3 |
| 2026-11-21 | 56 |
| 2026-11-22 | 108 |
| 2026-11-23 | 10 |
| 2026-11-24 | 1 |
| 2026-11-25 | 81 |
| 2026-11-26 | 2 |
| 2026-11-27 | 5 |
| 2026-11-29 | 21 |
| 2026-11-30 | 1 |
| 2026-12-01 | 6 |

**Total:** 4,149 registro(s).

**Lecciones creadas (publicadas, programadas y borradores)** — unión de las tres series por fecha de registro/publicación.

| Fecha | Registros |
|---|---|
| 2026-07-14 | 1 |
| 2026-07-17 | 1 |
| 2026-07-20 | 8 |
| 2026-07-27 | 4 |
| 2026-07-28 | 3 |
| 2026-08-05 | 4 |
| 2026-08-10 | 2 |
| 2026-08-11 | 1 |
| 2026-09-08 | 3 |
| 2026-09-10 | 2 |
| 2026-09-14 | 4 |
| 2026-09-16 | 12 |
| 2026-09-17 | 4 |
| 2026-09-19 | 4 |
| 2026-09-20 | 1 |
| 2026-09-23 | 1 |
| 2026-09-26 | 4 |
| 2026-09-27 | 1 |
| 2026-10-03 | 3 |
| 2026-10-07 | 1 |
| 2026-10-08 | 2 |
| 2026-10-19 | 1 |
| 2026-11-14 | 1 |

**Total:** 68 registro(s).

**Respuestas de diagnóstico creadas** — por `diag_answers.created_at`.

| Fecha | Registros |
|---|---|
| 2026-09-22 | 1,160 |
| 2026-09-23 | 2,670 |
| 2026-09-24 | 4,247 |
| 2026-09-25 | 2,486 |
| 2026-09-28 | 3,020 |
| 2026-09-29 | 2,203 |
| 2026-09-30 | 931 |
| 2026-10-01 | 731 |
| 2026-10-02 | 2,450 |
| 2026-10-05 | 2,311 |
| 2026-10-06 | 5,935 |
| 2026-10-07 | 4,282 |
| 2026-10-08 | 3,961 |
| 2026-10-09 | 1,033 |
| 2026-10-13 | 10 |
| 2026-10-19 | 10 |
| 2026-11-03 | 2 |

**Total:** 37,442 registro(s).

## 11. Observaciones y alertas de datos

Estas advertencias se generan a partir del estado real del snapshot y deben acompañar cualquier conclusión del informe.

- **Prom.Notas = 0.00 en todos los programas.** La base no contiene boletines (`boletins`) para el lapso seleccionado. No interpretes este valor como bajo rendimiento: es ausencia de datos de notas.
- **Supervisión = 0.0% en todos los programas.** No hay `pevaluacions.observations` con contenido en la base para este universo. El indicador mide registro de observaciones, no calidad de la supervisión.
- **Docentes con carga activa pero sin actividades registradas:** BAZÁN GUEVARA ANNA YULIANNY (CI 27699587), D´LIMA OVIEDO MARIA MILAGRO (CI 20464137), IBARRA ANA (CI 26943943), MUÑOZ GALUP JOSÉ DELFIN (CI 12083718), SALAS GRATEROL RICHARD JOSE (CI 15483521), BARICO ANDREINA (CI V-22308582), BAZAN BERMUDEZ AGNES CECILIA (CI 4123862), BAZÁN GUEVARA ANNA YULIANNY (CI 27699587), BERRIZ DORANTE RODERYT JAVIER (CI 18302157), BOCANEGRA VIRGÜEZ ELIZABETH LUISANA (CI 18995687), COLMENAREZ MUÑOZ CECILIA ROSA (CI 4476763), CORDERO CAMACHO MARIEL MILAGROS (CI V-18546428), CRESPO LEON ADA GRISELDA (CI 16955322), D´LIMA OVIEDO MARIA MILAGRO (CI 20464137), DOMINGUEZ RAFAELA MIREYA (CI 7583743), ESPOSITO RIANA (CI 12083389), FERNANDEZ YOVERA LENIN ALBERTO (CI 17700109), GARRIDO MARIANGEL (CI 23573152), GUEDEZ NADAL GELIBETH COROMOTO (CI V-115768626), LUGO TERAN XIOLEIDYS VANESSA (CI 15284496), MATOS CONTRERAS NARDA MARIA (CI 6823506), MUÑOZ GALUP JOSÉ DELFIN (CI 12083718), ORDOÑEZ PEREZ MOISES EDUARDO (CI 17611704), OROPEZA COLMENAREZ IBRANNY CAROLINA (CI 19062348), PÉREZ SALAS MARÍA GABRIELA (CI 13230943), PUERTAS YANEZ YVONNE LETICIA (CI 7913801), PULGAR BARILLAS JOSE LEONARDO (CI V-13313317), SALAS GRATEROL RICHARD JOSE (CI 15483521), SANCHEZ PARRA VANESSA DEL CARMEN (CI 17641770), SEQUERA LOVERA HEIRA MARIEL (CI 12286317), TOVAR ALEJOS SCARLET ANAIS (CI 17255816), VAN DENKER CORDIDO ANNE CAROLINA (CI 10368288), ALVAREZ AGUILAR TANIA ELISA (CI 10365854), BOCANEGRA VIRGÜEZ ELIZABETH LUISANA (CI 18995687), CORTEZ ALEJOS CARMIN ANDREINA (CI 20892623), CORTEZ ALEJOS JACOBO ALFONSO (CI 19355431), FERNANDEZ YOVERA LENIN ALBERTO (CI 17700109), FUENTES HENRRY EULER (CI 5643209283), LUJANO MEZA SOLEIL DE LOS ÁNGELES (CI 20319608), MENDOZA FIGUEIRA AURA JOSEFINA (CI 5465942), MUÑOZ GALUP JOSÉ DELFIN (CI 12083718), ORDOÑEZ PEREZ MOISES EDUARDO (CI 17611704), OROPEZA COLMENAREZ IBRANNY CAROLINA (CI 19062348), PULGAR BARILLAS JOSE LEONARDO (CI V-13313317), RIOS DEVIEZ MILAGROS DEL CARMEN (CI 11274339), RIVERO ESCUDERO JOSÉ DE LA CRUZ (CI 19454303), RODRIGUEZ PINEDA ZULAY COROMOTO (CI 7575861), SALAS GRATEROL RICHARD JOSE (CI 15483521), SUESCUN ESPINOZA BARBARA MARIA (CI V-17390650), TORRES VILLALOBOS JOSÉ GABRIEL (CI 28121558), BERRIZ DORANTE RODERYT JAVIER (CI 18302157), GÓMEZ LUZKARIN (CI 18661994), IBARRA ANA (CI 26943943), MALDONADO GIMENEZ VICTOR HUGO (CI 12280253), MATOS CONTRERAS NARDA MARIA (CI 6823506).
- **Profesores excluidos por `is_inicial`:** 3 docente(s). Sus cargas no se suman a la pestaña 3 ni al listado de la pestaña 2.
- **Diferencia entre pestaña 1 y pestaña 3:** EDUCACION INICIAL (pestaña 1: 133 / pestaña 3: 132; diferencia: 1); EDUCACION MEDIA GENERAL (pestaña 1: 1,731 / pestaña 3: 1,679; diferencia: 52). La pestaña 1 cuenta actividades de todas las cargas no eliminadas del plan; la pestaña 3 restringe el universo a carga activa (cadena vigente + coherencia curricular) y excluye a los profesores `is_inicial`. La diferencia es metodológica, no un error de cálculo.
- **Cargas por lapso:** 1ER MOMENTO: 338. Un lapso sin cargas no es un error de cálculo; implica ausencia de planificación registrada.
- **Inconsistencias de datos:** si una carga tiene una sección cuyo grado no coincide con el grado del pensum, queda fuera del universo activo. Es un control de coherencia curricular, no un filtro de calidad docente.
- **Doble contabilidad en la pestaña 2:** cuando un docente aparece en más de un plan del mismo programa, la tabla conserva una sola fila (la primera ocurrencia) para evitar duplicar personas; sus actividades/lecciones corresponden al plan retenido.
- **KPIs globales vs. tabs:** las tarjetas superiores son institucionales y acumuladas; no deben sumarse ni compararse directamente con los tabs filtrados por lapso.

## 12. Guía para el informe ejecutivo

**Rol sugerido del analista:** staff engineer / data analyst con sensibilidad pedagógica. El informe debe traducir los datos a decisiones, no solo describirlos.

### 12.1 Preguntas que el informe debería responder

1. **Panorama:** ¿cuál es el volumen de planificación y de docencia activa por programa, y cómo se compara entre programas?
2. **Cobertura:** ¿qué programas tienen mayor y menor densidad de actividades por área de formación? ¿La diferencia se explica por tamaño, por cantidad de áreas o por prácticas de planificación?
3. **Participación:** ¿qué porcentaje de docentes con carga activa está planificando? Si es bajo, ¿es un problema de registro, de asignación de carga o de adopción?
4. **Seguimiento y aprobación:** ¿la planificación registrada está siendo retroalimentada y validada? ¿Hay brechas entre programas?
5. **Lecciones:** ¿qué proporción del contenido está publicado, programado o en borrador? ¿El cuello de botella está en la creación o en la publicación?
6. **Tendencias:** ¿la actividad se concentra en fechas específicas? ¿Hay picos o valles que sugieran planificación reactiva?
7. **Calidad de datos:** ¿qué conclusiones están limitadas por falta de boletines, observaciones o registros incompletos?
8. **Riesgos:** ¿qué programas requieren intervención prioritaria y por qué? Ordena los riesgos por impacto y evidencia.
9. **Recomendaciones:** propone acciones concretas, medibles y acotadas, distinguiendo quick wins de mejoras estructurales.
10. **Seguimiento:** define 3–5 métricas de control y su valor esperado para el próximo corte.

### 12.2 Estructura sugerida del informe

1. Resumen ejecutivo (5–8 bullets con hallazgos y decisiones).
2. Contexto y alcance (filtros, lapso, criterios de inclusión).
3. Hallazgos por programa (cobertura, participación, seguimiento, aprobación, lecciones).
4. Comparativo y tendencias.
5. Calidad y limitaciones de los datos.
6. Riesgos priorizados.
7. Recomendaciones y próximos pasos.
8. Anexo metodológico (fórmulas y fuentes).

### 12.3 Reglas de redacción

- Distingue siempre **hecho observado**, **interpretación** y **recomendación**.
- Cita la cifra y su base (“72.5% de 132 cargas activas”), no solo el porcentaje.
- No atribuyas causalidad sin evidencia; usa “asociado a”, “sugiere”, “podría indicar”.
- Si un indicador está en 0 por ausencia de datos, dilo explícitamente antes de valorarlo.
- Mantén lenguaje claro para audiencia directiva y precisión técnica en anexos.

## 13. Apéndice A — Datos planos por profesor

Tabla plana para análisis reproducible (misma información de la sección 7, ordenada por programa).

| Programa | Profesor | Cédula | Actividades | % Aprobación | Lecciones |
|---|---|---|---|---|---|
| EDUCACION INICIAL | BAZÁN GUEVARA ANNA YULIANNY | 27699587 | 0 | — | 0 |
| EDUCACION INICIAL | D´LIMA OVIEDO MARIA MILAGRO | 20464137 | 0 | — | 0 |
| EDUCACION INICIAL | IBARRA ANA | 26943943 | 0 | — | 0 |
| EDUCACION INICIAL | MUÑOZ GALUP JOSÉ DELFIN | 12083718 | 0 | — | 0 |
| EDUCACION INICIAL | SALAS GRATEROL RICHARD JOSE | 15483521 | 0 | — | 0 |
| EDUCACION PRIMARIA | BARICO ANDREINA | V-22308582 | 0 | — | 0 |
| EDUCACION PRIMARIA | BAZAN BERMUDEZ AGNES CECILIA | 4123862 | 0 | — | 0 |
| EDUCACION PRIMARIA | BAZÁN GUEVARA ANNA YULIANNY | 27699587 | 0 | — | 0 |
| EDUCACION PRIMARIA | BERRIZ DORANTE RODERYT JAVIER | 18302157 | 0 | — | 0 |
| EDUCACION PRIMARIA | BOCANEGRA VIRGÜEZ ELIZABETH LUISANA | 18995687 | 0 | — | 0 |
| EDUCACION PRIMARIA | COLMENAREZ MUÑOZ CECILIA ROSA | 4476763 | 0 | — | 0 |
| EDUCACION PRIMARIA | CORDERO CAMACHO MARIEL MILAGROS | V-18546428 | 0 | — | 0 |
| EDUCACION PRIMARIA | CRESPO LEON ADA GRISELDA | 16955322 | 0 | — | 0 |
| EDUCACION PRIMARIA | D´LIMA OVIEDO MARIA MILAGRO | 20464137 | 0 | — | 0 |
| EDUCACION PRIMARIA | DOMINGUEZ RAFAELA MIREYA | 7583743 | 0 | — | 0 |
| EDUCACION PRIMARIA | ESPOSITO RIANA | 12083389 | 0 | — | 0 |
| EDUCACION PRIMARIA | FERNANDEZ YOVERA LENIN ALBERTO | 17700109 | 0 | — | 0 |
| EDUCACION PRIMARIA | GARRIDO MARIANGEL | 23573152 | 0 | — | 0 |
| EDUCACION PRIMARIA | GUEDEZ NADAL GELIBETH COROMOTO | V-115768626 | 0 | — | 0 |
| EDUCACION PRIMARIA | LUGO TERAN XIOLEIDYS VANESSA | 15284496 | 0 | — | 0 |
| EDUCACION PRIMARIA | MATOS CONTRERAS NARDA MARIA | 6823506 | 0 | — | 0 |
| EDUCACION PRIMARIA | MUÑOZ GALUP JOSÉ DELFIN | 12083718 | 0 | — | 0 |
| EDUCACION PRIMARIA | ORDOÑEZ PEREZ MOISES EDUARDO | 17611704 | 0 | — | 0 |
| EDUCACION PRIMARIA | OROPEZA COLMENAREZ IBRANNY CAROLINA | 19062348 | 0 | — | 0 |
| EDUCACION PRIMARIA | PÉREZ SALAS MARÍA GABRIELA | 13230943 | 0 | — | 0 |
| EDUCACION PRIMARIA | PUERTAS YANEZ YVONNE LETICIA | 7913801 | 0 | — | 0 |
| EDUCACION PRIMARIA | PULGAR BARILLAS JOSE LEONARDO | V-13313317 | 0 | — | 0 |
| EDUCACION PRIMARIA | SALAS GRATEROL RICHARD JOSE | 15483521 | 0 | — | 0 |
| EDUCACION PRIMARIA | SANCHEZ PARRA VANESSA DEL CARMEN | 17641770 | 0 | — | 0 |
| EDUCACION PRIMARIA | SEQUERA LOVERA HEIRA MARIEL | 12286317 | 0 | — | 0 |
| EDUCACION PRIMARIA | TOVAR ALEJOS SCARLET ANAIS | 17255816 | 0 | — | 0 |
| EDUCACION PRIMARIA | VAN DENKER CORDIDO ANNE CAROLINA | 10368288 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | ALVAREZ AGUILAR TANIA ELISA | 10365854 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | BOCANEGRA VIRGÜEZ ELIZABETH LUISANA | 18995687 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | CORTEZ ALEJOS CARMIN ANDREINA | 20892623 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | CORTEZ ALEJOS JACOBO ALFONSO | 19355431 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | FERNANDEZ YOVERA LENIN ALBERTO | 17700109 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | FUENTES HENRRY EULER | 5643209283 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | LUJANO MEZA SOLEIL DE LOS ÁNGELES | 20319608 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | MENDOZA FIGUEIRA AURA JOSEFINA | 5465942 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | MUÑOZ GALUP JOSÉ DELFIN | 12083718 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | ORDOÑEZ PEREZ MOISES EDUARDO | 17611704 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | OROPEZA COLMENAREZ IBRANNY CAROLINA | 19062348 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | PULGAR BARILLAS JOSE LEONARDO | V-13313317 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | RIOS DEVIEZ MILAGROS DEL CARMEN | 11274339 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | RIVERO ESCUDERO JOSÉ DE LA CRUZ | 19454303 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | RODRIGUEZ PINEDA ZULAY COROMOTO | 7575861 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | SALAS GRATEROL RICHARD JOSE | 15483521 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | SUESCUN ESPINOZA BARBARA MARIA | V-17390650 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | TORRES VILLALOBOS JOSÉ GABRIEL | 28121558 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | BERRIZ DORANTE RODERYT JAVIER | 18302157 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | GÓMEZ LUZKARIN | 18661994 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | IBARRA ANA | 26943943 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | MALDONADO GIMENEZ VICTOR HUGO | 12280253 | 0 | — | 0 |
| EDUCACION MEDIA GENERAL | MATOS CONTRERAS NARDA MARIA | 6823506 | 0 | — | 0 |

## 14. Apéndice B — Trazabilidad técnica

### 14.1 Fuentes de datos

| Dato | Fuente |
|---|---|
| Cargas académicas | `pevaluacions` + `pensums` + `seccions` + `grados` + `pestudios` + `profesors` + `asignaturas`. |
| Actividades | `activities` (sin borrado lógico). |
| Lecciones | `activities` + `lms_activity_sections`, `lms_activity_resources`, `lms_activity_links`, `lms_activity_embeds` (contenido LMS). |
| Publicaciones | `lms_activity_publications` (`status`, `publish_at`, `published_at`). |
| Boletines | `boletins` → `evaluacions` → `pevaluacions`. |
| Diagnósticos | `diag_mains`, `diag_sessions`, `diag_answers`. |
| Rol Educación Inicial | `users.is_inicial`. |

### 14.2 Implementación

- Universo de carga activa: `Pevaluacion::scopeActiveLoad()` y `Pevaluacion::queryProfesoresConCargaActiva()`.
- KPIs por profesor: `Pestudio::getProfesorsWithKPIs()` (agregados por `pevaluacion_id`, sin N+1).
- Promedio de notas: `Pestudio::getProfesorsIEEsPROM()` (ponderado por profesor).
- Lecciones con contenido: `Activity::withLmsContent()`.
- Orquestación de tabs y filtros: `App\Livewire\Planning\Indicator\IndexComponent::loadAllData()`.

### 14.3 Reproducibilidad

1. Abre `/app/planning/indicators`.
2. Selecciona lapso, programa, plan, grado y profesor.
3. Ajusta las ventanas de los gráficos si es necesario.
4. Pulsa **Descargar MD**. El archivo generado contiene este mismo nivel de detalle y puede adjuntarse a un LLM junto con una instrucción como: *“Analiza este snapshot y redacta un informe ejecutivo siguiendo la sección 12”*.

> Las cifras corresponden al instante de generación. Si la base cambia, regenera el archivo antes de emitir conclusiones.
