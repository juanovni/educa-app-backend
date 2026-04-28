# 03_PLANEACION_ACADEMICA

## 1. DESCRIPCIÓN

Este módulo permite a los docentes planificar el proceso educativo alineado a las normativas educativas del Ecuador.

---

## 2. OBJETIVO

* Organizar el contenido pedagógico
* Planificar clases, tareas y evaluaciones
* Asegurar cumplimiento curricular

---

## 3. FUNCIONALIDADES

### 3.1 Planificación Microcurricular

* Objetivos de aprendizaje
* Destrezas con criterio de desempeño
* Indicadores de evaluación

---

### 3.2 Planificación de Clases

* Tema de clase
* Actividades
* Recursos
* Tiempo estimado

---

### 3.3 Tareas y Actividades

* Creación de tareas
* Fecha de entrega
* Tipo:

  * Individual
  * Grupal

---

### 3.4 Evaluaciones

* Tipo:

  * Diagnóstica
  * Formativa
  * Sumativa
* Rubricas

---

### 3.5 Seguimiento

* Cumplimiento del plan
* Progreso por curso

---

## 4. ENTIDADES

* academic_plans
* lesson_plans
* tasks
* evaluations
* rubrics

---

## 5. REGLAS DE NEGOCIO

* Cada planificación pertenece a:

  * docente
  * materia
  * institución
* No se puede crear planificación fuera de una institución
* Las tareas deben estar ligadas a una planificación

---

## 6. MULTI-TENANT

* Todas las tablas incluyen:

  * institution_id

---

## 7. CONSIDERACIONES

* Alineado al currículo ecuatoriano
* Flexibilidad para adaptarse a cambios del Ministerio de Educación

---

## 8. AMPLIACIÓN: COBERTURA COMPLETA DEL CURRÍCULO MINEDUC

> Los siguientes elementos son **obligatorios** según el **Currículo Nacional Obligatorio del Ecuador** (Acuerdo MINEDUC-ME-2016-00020-A y actualizaciones) y los **Lineamientos para la elaboración del PCI/PCA/PUD**. No son opcionales: la institución los **referencia desde el catálogo nacional** y puede **adaptarlos** en su PCI, pero el sistema debe permitirlos para emitir los reportes oficiales.

### 8.1 Jerarquía de la planificación curricular

```
PEI (Proyecto Educativo Institucional)
 └── PCI  (Planificación Curricular Institucional)        — institucional, decenal/anual
      └── PCA (Planificación Curricular Anual)            — por área/grado/asignatura
           └── PUD (Planificación de Unidad Didáctica)    — por bloque/unidad
                └── Plan de Clase / Lección               — opcional, día a día
```

| Nivel | Responsable | Periodicidad | Obligatorio |
|---|---|---|---|
| PCI | Junta Académica | Anual / cuando cambie | ✅ |
| PCA | Docente / Área | Anual | ✅ |
| PUD | Docente | Por unidad | ✅ |
| Plan de clase | Docente | Diario / semanal | Opcional (institucional) |

### 8.2 Catálogo curricular nacional (referencia, no editable por la institución)

Tablas **globales** (sin `institution_id`), cargadas vía seeder oficial y versionadas por año de currículo (2016, 2023, etc.).

| Tabla | Campos clave | Notas |
|---|---|---|
| `curriculum_versions` | `id`, `code` (`MINEDUC-2016`, `MINEDUC-2023`), `name`, `effective_from`, `is_active` | Permite mantener vigente y heredado |
| `curriculum_areas` | `id`, `curriculum_version_id`, `code`, `name` | Lengua y Literatura, Matemática, CCNN, ECA, EFI, etc. |
| `curriculum_subjects` | `id`, `area_id`, `code`, `name`, `level_code`, `subnivel_code` | Asignaturas por subnivel |
| `curriculum_subnivels` | `id`, `level_code`, `code`, `name`, `grades JSONB` | Inicial 1/2, Preparatoria, EGB Elemental/Media/Superior, BGU |
| `curriculum_area_objectives` | `id`, `area_id`, `subnivel_id`, `code` (`O.LL.3.1`), `description` | Objetivos del área por subnivel |
| `curriculum_subnivel_objectives` | `id`, `subnivel_id`, `code`, `description` | Objetivos del subnivel |
| `curriculum_grade_objectives` | `id`, `subject_id`, `grade_code`, `code`, `description` | **Objetivos del año/curso** |
| `curriculum_blocks` | `id`, `subject_id`, `grade_code`, `order`, `code`, `name` | **Bloques curriculares** por grado |
| `curriculum_skills` | `id`, `block_id`, `code` (`LL.3.2.1`), `description`, `is_imprescindible BOOLEAN` | **Destrezas con Criterio de Desempeño (DCD)** — imprescindibles vs deseables |
| `curriculum_evaluation_criteria` | `id`, `subject_id`, `grade_code`, `code` (`CE.LL.3.1`), `description` | **Criterios de evaluación** |
| `curriculum_evaluation_indicators` | `id`, `criterion_id`, `code` (`I.LL.3.1.1`), `description` | **Indicadores de evaluación del criterio** |
| `curriculum_criterion_skill` | `criterion_id`, `skill_id` | Relación N:N criterio ↔ destrezas |
| `curriculum_transversal_axes` | `id`, `curriculum_version_id`, `code`, `name`, `description` | **Ejes transversales** (Interculturalidad, Formación Ciudadana, Cuidado del Ambiente, Salud, Educación Sexual…) |

> Estos catálogos los carga el equipo del SaaS (super-admin) por seeder cuando MinEduc publica/actualiza el currículo. Las instituciones **no los editan**, sólo los referencian.

### 8.3 Capa institucional (PCI) — adaptaciones por institución

Tablas tenant-scoped que permiten **adaptar** el currículo nacional al contexto institucional sin romper la trazabilidad.

| Tabla | Campos clave | Notas |
|---|---|---|
| `institutional_curriculum` (PCI) | `id`, `institution_id`, `curriculum_version_id`, `period_id`, `mission`, `vision`, `methodological_approach`, `evaluation_policy JSONB`, `promotion_policy JSONB`, `status`, `approved_by`, `approved_at` | Documento PCI vigente |
| `institutional_transversal_axes` | `id`, `institution_id`, `pci_id`, `transversal_axis_id NULL`, `custom_name NULL`, `description`, `is_custom BOOLEAN` | Permite agregar ejes propios además de los nacionales |
| `institutional_skill_adaptations` | `id`, `institution_id`, `skill_id`, `adaptation_type` (`deepen`/`reduce`/`reorder`), `notes` | Adaptación curricular institucional |
| `institutional_subjects` | `id`, `institution_id`, `curriculum_subject_id`, `code_local`, `name_local`, `hours_per_week`, `is_active` | Mapea materia local con la oficial |

### 8.4 PCA — Planificación Curricular Anual (tenant)

| Tabla | Campos clave | Notas |
|---|---|---|
| `annual_plans` (PCA) | `id`, `institution_id`, `pci_id`, `period_id`, `subject_id` (institucional), `grade_id`, `teacher_id`, `total_weeks INT`, `weekly_hours INT`, `total_hours INT`, `imprevisto_pct NUMERIC(5,2) DEFAULT 20.00`, `methodology TEXT`, `resources TEXT`, `bibliography TEXT`, `status` (`draft`/`submitted`/`approved`/`rejected`), `approved_by`, `approved_at`, `version` | Un PCA por materia/grado/período |
| `annual_plan_objectives` | `id`, `annual_plan_id`, `grade_objective_id` | Objetivos del curso seleccionados |
| `annual_plan_axes` | `id`, `annual_plan_id`, `transversal_axis_id NULL`, `institutional_axis_id NULL` | Ejes transversales del PCA |
| `annual_plan_units` | `id`, `annual_plan_id`, `block_id NULL`, `order`, `title`, `objective`, `weeks INT`, `start_date`, `end_date` | Distribución por unidades/bloques |
| `annual_plan_unit_skills` | `id`, `unit_id`, `skill_id`, `is_evaluable BOOLEAN` | DCD por unidad |
| `annual_plan_unit_criteria` | `id`, `unit_id`, `criterion_id` | Criterios de evaluación por unidad |
| `annual_plan_unit_indicators` | `id`, `unit_id`, `indicator_id` | Indicadores por unidad |

### 8.5 PUD — Planificación de Unidad Didáctica (tenant)

| Tabla | Campos clave | Notas |
|---|---|---|
| `didactic_units` (PUD) | `id`, `institution_id`, `annual_plan_unit_id`, `teacher_id`, `title`, `general_objective`, `specific_objectives JSONB`, `methodology`, `resources`, `evaluation_strategy`, `start_date`, `end_date`, `status` | Detalle pedagógico de la unidad |
| `didactic_unit_activities` | `id`, `didactic_unit_id`, `phase` (`anticipación`/`construcción`/`consolidación`), `description`, `duration_minutes` | Ciclo del aprendizaje (ERCA) |
| `didactic_unit_adaptations` | `id`, `didactic_unit_id`, `student_id NULL`, `type` (`grade1`/`grade2`/`grade3`), `description` | Adaptaciones curriculares (NEE) |

### 8.6 Plan de clase (opcional, según reglamento institucional)

* Renombramos `lesson_plans` → ligado a `didactic_units` y opcionalmente a una sesión específica.
* Si la institución desactiva el plan de clase en su PCI (`evaluation_policy.lesson_plan_required = false`), no es obligatorio.

### 8.7 Reportes oficiales cubiertos

| Reporte MinEduc | Cubierto por |
|---|---|
| **PCI** | `institutional_curriculum` + ejes + adaptaciones |
| **PCA** por área/grado | `annual_plans` + objetivos + ejes + unidades + DCD + criterios + indicadores |
| **PUD** por unidad | `didactic_units` + actividades + adaptaciones |
| **Distributivo de carga horaria** | `annual_plans.weekly_hours/total_hours` por docente/materia/grado |
| **Matriz de destrezas imprescindibles** | `curriculum_skills.is_imprescindible` cruzado con `annual_plan_unit_skills` |
| **Cumplimiento curricular** | % de DCD evaluadas vs planificadas (job sobre `evaluations` ↔ `annual_plan_unit_skills`) |
| **Adaptaciones curriculares (NEE)** | `didactic_unit_adaptations` + `institutional_skill_adaptations` |
| **Ejes transversales aplicados** | `annual_plan_axes` por período |

### 8.8 Reglas de negocio

* No se puede crear un **PCA** sin un **PCI aprobado** vigente para el período.
* No se puede crear una **PUD** sin un **PCA aprobado**.
* Cada `evaluation` debe enlazar al menos **1 indicador** del criterio (`indicator_id`) para garantizar trazabilidad currículo → calificación.
* La suma de horas de unidades del PCA + `imprevisto_pct` debe ser ≤ `total_hours`.
* Versionado: una vez aprobado el PCA/PUD, se crea **nueva versión** ante cualquier cambio (no se sobreescribe).
* La institución puede **personalizar** ejes transversales y nombres de materias, pero **no destrezas, criterios ni indicadores nacionales** (sólo marcar adaptaciones).

### 8.9 Seeders y carga inicial

* `SeedCurriculumMineduc2016` (global, super-admin): carga áreas, subniveles, asignaturas, objetivos, bloques, DCD, criterios, indicadores y ejes transversales.
* Al crear una institución, el wizard ejecuta `SeedInstitutionalCurriculum` que:
  * Crea `institutional_curriculum` (PCI) en estado `draft`.
  * Mapea `institutional_subjects` desde `curriculum_subjects` activos según niveles que ofrece la institución.
  * Activa todos los `transversal_axes` nacionales por defecto.

### 8.10 Impacto sobre módulos existentes

| Módulo | Impacto | Acción |
|---|---|---|
| **00 Core** | Catálogos globales | Soportar tablas sin `institution_id` (catálogo nacional) y excluirlas del Global Scope |
| **01 Administrativo** | Wizard institución | Pasos nuevos: PCI base, mapeo de materias, ejes transversales |
| **01 Administrativo** | Permisos | `pci.publish`, `pca.approve`, `pud.create`, `curriculum.adapt` |
| **02 Académico** | `subjects` → `institutional_subjects` | Migrar materias actuales mapeándolas al catálogo nacional |
| **02 Académico** | `grades_records` | Añadir `indicator_id NULL` para trazar la calificación al indicador evaluado |
| **02 Académico** (Asistencias §12) | Cumplimiento curricular | Cruzar asistencia con avance del PCA para alertas de retraso |
| **Sección §11 Evaluación** | Escala vs criterios | El `grading_scale_id` aplicado en cada `evaluation` se reporta junto al criterio/indicador |
| **05 Familiar** | Reportes a padres | Boletín muestra DCD trabajadas, criterios evaluados, indicadores logrados |
| **04 Financiero** | Sin impacto directo | — |
