# 02_ACADEMICO

> Núcleo del negocio educativo: estructura institucional (niveles → grados → cursos), personas educativas (estudiantes, docentes), matrícula, calificaciones, asistencia y promoción. Consume al **Administrativo (§01)** y es consumido por **Evaluación (§11)**, **Asistencias (§12)**, **Planeación (§03)**, **Financiero (§04)** y **Familiar (§05)**.

---

## 1. OBJETIVO

* Modelar la estructura académica de cada institución conforme al sistema educativo ecuatoriano (LOEI).
* Gestionar el **ciclo de vida del estudiante**: matrícula → asistencia → calificación → promoción / certificación.
* Gestionar la **carga laboral del docente**: asignación de materias, cursos, horarios, carga horaria.
* Servir como fuente única de verdad para reportes oficiales MinEduc.

---

## 2. ALCANCE

| ✅ Pertenece al Académico | ❌ NO pertenece (otros módulos) |
|---|---|
| Niveles, grados, cursos/paralelos, materias | Roles, permisos, sesiones (§01) |
| Estudiantes, docentes (perfiles educativos) | Datos personales (`user_profiles` en §01) |
| Matrícula, retiros, traspasos | Cobranza de matrícula (§04) |
| Asignación docente-materia-curso | Plan de la materia (PCA/PUD en §03) |
| Calificaciones, promedios, promoción | Cálculo con escalas (§11) |
| Asistencia base | Justificaciones y reglamento (§12) |
| Horarios institucionales | — |
| Conducta / comportamiento | Casos DECE (§01) |

---

## 3. MODELO DE DATOS

### 3.1 Estructura institucional

| Tabla | Campos clave | Notas |
|---|---|---|
| `academic_periods` | `id`, `institution_id`, `name`, `code`, `start_date`, `end_date`, `regime` (`sierra`/`costa`), `status` (`planning`/`open`/`closed`), `is_active` | UNIQUE `(institution_id, code)`. Solo 1 activo por institución. |
| `levels` | `id`, `institution_id`, `code` (`INICIAL`/`EGB_PREPARATORIA`/`EGB_ELEMENTAL`/`EGB_MEDIA`/`EGB_SUPERIOR`/`BGU`), `name`, `evaluation_type` (`qualitative`/`quantitative`), `order` | Catálogo oficial MinEduc. |
| `grades` | `id`, `institution_id`, `level_id`, `code`, `name`, `order` | Ej. "8.º EGB", "2.º BGU". |
| `specializations` (BGU) | `id`, `institution_id`, `code`, `name` (`Ciencias`/`Técnico-…`/`Bachillerato Internacional`), `is_active` | Sólo aplica a BGU. |
| `courses` (paralelos) | `id`, `institution_id`, `campus_id NULL`, `grade_id`, `period_id`, `specialization_id NULL`, `name` (`A`/`B`/`C`), `capacity`, `tutor_teacher_id NULL` | Tutor / docente guía por curso. UNIQUE `(grade_id, period_id, name)`. |
| `subjects` | `id`, `institution_id`, `code`, `name`, `area_id NULL` (referencia catálogo MinEduc §03), `weekly_hours`, `is_extracurricular BOOLEAN`, `is_active` | UNIQUE `(institution_id, code)`. |
| `course_subjects` | `id`, `course_id`, `subject_id`, `weekly_hours`, `is_evaluable BOOLEAN` | Plan de estudio por curso. |

### 3.2 Personas educativas (perfiles)

> Los datos personales **viven en `user_profiles` (§01)**. Aquí solo el perfil educativo.

| Tabla | Campos clave | Notas |
|---|---|---|
| `students` | `id`, `institution_id`, `user_id`, `enrollment_code UNIQUE`, `entry_date`, `previous_school`, `health_info JSONB`, `nee_flag BOOLEAN`, `nee_details JSONB NULL`, `status` (`active`/`graduated`/`withdrawn`/`suspended`), `deleted_at` | NEE = Necesidades Educativas Especiales. UNIQUE `(institution_id, user_id)`. |
| `teachers` | `id`, `user_id`, `professional_title`, `seneschyt_registration NULL`, `specialty JSONB`, `hire_date`, `contract_type` (`contract`/`tenured`/`hourly`) | Datos personales en `user_profiles`. |
| `teacher_institution` | `teacher_id`, `institution_id`, `is_active`, `weekly_load_hours`, `started_at`, `ended_at` | Many-to-many docentes ↔ instituciones. |
| `staff` (PAS) | `id`, `institution_id`, `user_id`, `position`, `department`, `hire_date` | Personal Administrativo y de Servicio (no docente). |

### 3.3 Matrícula y movimiento estudiantil

| Tabla | Campos clave | Notas |
|---|---|---|
| `enrollments` | `id`, `institution_id`, `student_id`, `course_id`, `period_id`, `enrollment_type` (`ordinary`/`extraordinary`/`special`), `status` (`pending`/`active`/`withdrawn`/`promoted`/`failed`/`recovered`), `enrolled_at`, `withdrawn_at NULL`, `withdrawal_reason NULL`, `is_repeating BOOLEAN`, `final_average NUMERIC(5,2) NULL`, `final_qualitative VARCHAR NULL` | UNIQUE `(student_id, period_id)`. |
| `enrollment_documents` | `id`, `enrollment_id`, `type` (`birth_certificate`/`previous_grades`/`vaccination`/`photo`/`utility_bill`), `file_path`, `verified_at`, `verified_by` | Requisitos de matrícula (configurable). |
| `student_transfers` | `id`, `student_id`, `from_institution_id NULL`, `to_institution_id NULL`, `from_course_id NULL`, `to_course_id`, `transfer_date`, `reason`, `approved_by` | Pase entre cursos o instituciones. |
| `student_promotions` | `id`, `student_id`, `from_period_id`, `to_period_id`, `from_grade_id`, `to_grade_id NULL`, `decision` (`promoted`/`failed`/`pending_recovery`/`graduated`), `decided_at`, `decided_by` | Cierre de año. |

### 3.4 Asignación docente

| Tabla | Campos clave | Notas |
|---|---|---|
| `teacher_assignments` | `id`, `institution_id`, `teacher_id`, `course_id`, `subject_id`, `period_id`, `weekly_hours`, `role` (`titular`/`auxiliar`/`reemplazo`), `started_at`, `ended_at NULL` | Reemplaza al pivote `teacher_subject` previo. UNIQUE `(course_id, subject_id, period_id, role)`. |

### 3.5 Horarios

| Tabla | Campos clave | Notas |
|---|---|---|
| `schedule_blocks` | `id`, `institution_id`, `bell_schedule_id` (§01), `course_id`, `day_of_week` (1–7), `block_order`, `start_time`, `end_time`, `subject_id`, `teacher_assignment_id`, `classroom_id NULL` | Horario semanal por curso. |
| `classrooms` | `id`, `institution_id`, `campus_id`, `code`, `name`, `capacity`, `type` (`regular`/`lab`/`workshop`/`gym`) | Aulas físicas. |
| `schedule_changes` | `id`, `institution_id`, `original_block_id`, `date`, `type` (`replacement`/`cancellation`/`relocation`), `new_teacher_assignment_id NULL`, `reason`, `created_by` | Reemplazos puntuales. |

### 3.6 Calificaciones (estructura, escala se resuelve en §11)

| Tabla | Campos clave | Notas |
|---|---|---|
| `grades_records` | `id`, `institution_id`, `enrollment_id`, `subject_id`, `period_id`, `partial_id NULL`, `evaluation_id NULL`, `grading_scale_id`, `score NUMERIC(5,2) NULL`, `qualitative_code VARCHAR NULL`, `type` (`partial`/`exam`/`final_period`/`recovery`/`final_year`), `recorded_by`, `recorded_at`, `closed_at NULL` | Soporta cuant. y cualit. Inmutable tras `closed_at`. |
| `partial_periods` | `id`, `institution_id`, `period_id`, `name` (`P1`/`P2`/`P3`/`Quimestre 1`/`Quimestre 2`), `parent_id NULL`, `start_date`, `end_date`, `status` | Jerarquía: año → quimestre → parcial. |
| `behavior_records` | `id`, `institution_id`, `enrollment_id`, `period_id`, `code` (`A`/`B`/`C`/`D`/`E`), `narrative TEXT`, `recorded_by` | Conducta literal MinEduc. |
| `recovery_processes` | `id`, `institution_id`, `enrollment_id`, `subject_id`, `period_id`, `original_score`, `recovery_score`, `final_score`, `status` (`scheduled`/`done`/`waived`), `notes` | Refuerzo / recuperación pedagógica. |
| `grade_change_requests` | `id`, `grades_record_id`, `requested_by`, `reason`, `proposed_score`, `status`, `reviewed_by`, `reviewed_at` | Solicitud formal de cambio post-cierre (auditable). |

### 3.7 Asistencia base (extendida en §12)

| Tabla | Campos clave | Notas |
|---|---|---|
| `attendances` | `id`, `institution_id`, `enrollment_id`, `subject_id NULL`, `schedule_block_id NULL`, `date`, `status`, `arrival_time`, `minutes_late`, `is_justified`, `justification_id NULL`, `recorded_by`, `notes` | UNIQUE `(enrollment_id, subject_id, date, schedule_block_id)`. En Inicial/Preparatoria `subject_id` es NULL (asistencia diaria). |

### 3.8 Reportes y certificados

| Tabla | Campos clave | Notas |
|---|---|---|
| `report_cards` (boletines) | `id`, `institution_id`, `enrollment_id`, `partial_id NULL`, `type` (`partial`/`quimester`/`final`), `generated_at`, `pdf_path`, `published_at`, `signed_hash` | Hash SHA-256 para verificación pública. |
| `certificates` | `id`, `institution_id`, `student_id`, `type` (`enrollment`/`promotion`/`conduct`/`graduation`/`transfer_pass`), `period_id`, `issued_at`, `pdf_path`, `verification_code UNIQUE`, `signed_by` | Verificable por QR público. |
| `merits_and_sanctions` | `id`, `institution_id`, `student_id`, `type` (`merit`/`sanction`), `severity`, `description`, `applied_at`, `applied_by`, `appeal_status` | Méritos y sanciones (Código de Convivencia §12). |

---

## 4. CICLO DE VIDA DEL ESTUDIANTE

```
1. Inscripción          → enrollment_documents (pendientes)
2. Matrícula            → enrollments.status = active
                          (gatillado por Financiero §04 si pago OK)
3. Asistencia diaria    → attendances
4. Calificación parcial → grades_records (type=partial)
5. Cierre de quimestre  → grades_records (type=final_period) + boletín
6. Recuperación         → recovery_processes (si corresponde)
7. Cierre de año        → student_promotions + report_card final
8. Promoción/repetición → enrollment.status = promoted/failed/graduated
9. Certificación        → certificates (graduation/transfer_pass)
```

---

## 5. CICLO DE VIDA DEL DOCENTE

```
1. Alta de usuario (§01) + perfil teachers
2. Vinculación a institución (teacher_institution)
3. Asignación a cursos/materias (teacher_assignments)
4. Carga de horario (schedule_blocks)
5. Operación: planificación (§03), calificaciones, asistencia, conducta
6. Cierre de período: validación de notas y boletines
7. Desvinculación (teacher_institution.ended_at)
```

---

## 6. REGLAS DE NEGOCIO

* Un estudiante pertenece a **una sola institución activa** a la vez.
* Un docente puede pertenecer a **múltiples instituciones** (vía `teacher_institution`).
* La **matrícula activa es requisito** para registrar asistencia, calificaciones y acceder al portal (alineado con §04).
* No se pueden registrar calificaciones fuera del **período activo** ni después de `partial_periods.status = closed`.
* El cierre de un parcial es **irreversible** sin solicitud aprobada (`grade_change_requests`).
* La **promoción** valida simultáneamente:
  * Promedio ≥ `passing_score` (§11)
  * `unjustified_pct ≤ max_unjustified_pct` (§12)
  * DCD imprescindibles cubiertas (§03)
* Capacidad del curso (`courses.capacity`) bloquea matrículas adicionales (override con permiso especial).
* Un docente **no puede** ser `tutor_teacher` de más de 1 curso simultáneamente (configurable).
* Conducta no se promedia con notas; se reporta literal (A–E).
* Estudiantes con `nee_flag = true` activan adaptaciones curriculares en §03.

---

## 7. REPORTES OFICIALES MINEDUC CUBIERTOS

| Reporte | Cubierto por |
|---|---|
| **Nómina de matrícula** por curso/grado/institución | `enrollments` + `students` + `courses` |
| **Boletín parcial / quimestral / final** | `report_cards` + `grades_records` + `behavior_records` |
| **Acta de calificaciones** firmada por docente y rector | `grades_records.closed_at` + firma electrónica |
| **Acta de promoción** anual | `student_promotions` |
| **Certificado de promoción / matrícula / conducta** | `certificates` con QR público |
| **Pase de año / pase a otra institución** | `student_transfers` + `certificates(transfer_pass)` |
| **Distributivo docente** | `teacher_assignments` + `weekly_hours` |
| **Cuadro de asistencia** | `attendances` + `attendance_summaries` (§12) |
| **Reporte de NEE / adaptaciones** | `students.nee_*` + `didactic_unit_adaptations` (§03) |
| **AMIE** (Archivo Maestro de Instituciones Educativas) | Exportación consolidada de `institutions` + `students` + `teachers` + `courses` |

---

## 8. INTEGRACIONES Y FUNCIONES INSPIRADAS EN OTROS SISTEMAS

| Función | Origen / Referencia | Cubierta por |
|---|---|---|
| **Tutor / docente guía por curso** | Runachay, Phidias, Educar Ecuador | `courses.tutor_teacher_id` |
| **Conducta literal A–E independiente** | LOEI, Runachay | `behavior_records` |
| **Recuperación pedagógica obligatoria** | Reglamento LOEI Art. 208–212 | `recovery_processes` |
| **Cambio de curso / pase entre instituciones** | Educar Ecuador | `student_transfers` |
| **Boletín firmado con QR de verificación** | Phidias, ClassDojo | `report_cards.signed_hash` |
| **Méritos y sanciones (Código de Convivencia)** | LOEI, Runachay | `merits_and_sanctions` |
| **Horario por curso con aulas y reemplazos** | PowerSchool, Alexia | `schedule_blocks` + `schedule_changes` |
| **Bachillerato Técnico / BI / especialización** | MinEduc | `specializations` |
| **NEE (Necesidades Educativas Especiales)** | Acuerdo MinEduc-2017-00042-A | `students.nee_*` + `didactic_unit_adaptations` |
| **Solicitud formal de cambio de nota** | PowerSchool, Phidias | `grade_change_requests` |
| **Documentos de matrícula con verificación** | Runachay, Educar Ecuador | `enrollment_documents` |
| **Personal Administrativo y de Servicio (PAS)** | Estructura MinEduc | `staff` |
| **Aulas / laboratorios / talleres** | Alexia, PowerSchool | `classrooms` |
| **Acta de promoción y exportación AMIE** | MinEduc | Reportes §7 |
| **Asistencia diaria vs. por clase** | LOEI (diferencia Inicial vs EGB/BGU) | `attendances.subject_id NULL` |

---

## 9. ENDPOINTS CLAVE (referencia)

```
# Estructura
GET    /api/v1/levels
POST   /api/v1/grades
POST   /api/v1/courses
POST   /api/v1/subjects
POST   /api/v1/courses/{id}/subjects     (plan de estudio)

# Estudiantes y matrícula
POST   /api/v1/students
POST   /api/v1/enrollments               (valida cupo + financiero)
PATCH  /api/v1/enrollments/{id}/withdraw
POST   /api/v1/student-transfers

# Docentes
POST   /api/v1/teachers
POST   /api/v1/teacher-assignments
POST   /api/v1/teachers/{id}/load        (consulta carga horaria)

# Horarios
POST   /api/v1/schedules
PATCH  /api/v1/schedules/{id}/replace    (schedule_changes)

# Calificaciones
POST   /api/v1/grades                    (bulk por curso/materia/parcial)
PATCH  /api/v1/partials/{id}/close       (irreversible)
POST   /api/v1/grade-change-requests
POST   /api/v1/recovery-processes

# Conducta
POST   /api/v1/behavior

# Promoción y reportes
POST   /api/v1/promotions/run            (job cierre de año)
GET    /api/v1/report-cards/{enrollment_id}/{partial}
GET    /api/v1/certificates/{code}/verify  (público sin auth)
GET    /api/v1/exports/amie?period=
```

---

## 10. SEEDERS

* `LevelsSeeder` (por institución, vía wizard §01 paso 4): siembra los 6 niveles MinEduc con `evaluation_type`.
* `GradesSeeder` (por institución): grados estándar (1.º a 7.º EGB, 8.º–10.º EGB, 1.º–3.º BGU, etc.).
* `SubjectsSeeder` (por institución): mapeo desde `curriculum_subjects` (§03) según niveles activos.
* `BellScheduleSeeder` (por institución): horario marco por nivel.

---

## 11. EVENTOS

* `EnrollmentCreated`, `EnrollmentWithdrawn`, `StudentPromoted`, `StudentGraduated`.
* `PartialClosed`, `GradeRecorded`, `GradeChangeRequested`.
* `TeacherAssigned`, `TeacherUnassigned`, `ScheduleChanged`.
* `ReportCardGenerated`, `CertificateIssued`.

---

## 12. IMPACTO SOBRE MÓDULOS EXISTENTES

| Módulo | Impacto | Acción |
|---|---|---|
| **00 Core** | Confirma scope tenant en todas las tablas | Índices `(institution_id, …)` |
| **01 Administrativo** | `students`/`teachers` ya no duplican datos personales | Migrar a `user_profiles` |
| **§11 Evaluación** | `grades_records.grading_scale_id` resuelve escala | FK obligatoria |
| **§12 Asistencias** | `attendances` extendida; `enrollments.status = active` requerido | Job de resumen nocturno |
| **03 Planeación** | `teacher_assignments` reemplaza pivote previo `teacher_subject` | Refactor de FK |
| **04 Financiero** | `enrollments.status` gatilla acceso académico | Webhook `EnrollmentCreated` → emisión de factura |
| **05 Familiar** | Boletines, certificados, conducta visibles para guardian | Endpoints read-only filtrados |

---

## 13. NOTAS

* Todo nuevo nivel/grado/materia debe primero existir en el catálogo curricular MinEduc (§03) y luego ser **adoptado** por la institución.
* La estructura aquí descrita está alineada al **Sistema Nacional de Educación del Ecuador (LOEI)** y permite emitir todos los reportes oficiales requeridos por MinEduc, incluyendo AMIE.
* Cualquier flujo que cruce **calificación + asistencia + currículo** se decide en el cierre de año (§6).
