# 00_CORE_ARCHITECTURE

## 1. OBJETIVO DEL SISTEMA

Desarrollar un sistema académico integral tipo SaaS, multi-institución (multi-tenant), escalable y seguro, inspirado en plataformas como Runachay.

---

## 2. MODELO MULTI-TENANT

El sistema implementará un modelo **multi-tenant con base de datos compartida (Shared DB)** y aislamiento de triple capa.

### Características:

* Todas las instituciones comparten la misma base de datos
* Cada registro estará asociado a:

  * `institution_id`
* Aislamiento lógico de datos garantizado por aplicación y base de datos

---

### Reglas clave:

* Un estudiante → pertenece a **una sola institución**
* Un docente → puede pertenecer a **múltiples instituciones**
* Cada institución:

  * Tiene su propio ADMIN
* Los datos siempre deben filtrarse por `institution_id`

---

### Implementación técnica:

#### Aislamiento de triple capa

1. **Capa de Aplicación (Laravel Global Scopes)**
   * Filtrado automático por `institution_id`.
   * Services, Policies y Form Requests deben resolver permisos contra la institución activa.

2. **Capa de Base de Datos (PostgreSQL RLS)**
   * Activar **Row-Level Security** en todas las tablas tenant-scoped.
   * Cada conexión debe setear el contexto:

```sql
SET app.current_institution_id = 'uuid';
```

   * Las políticas de base de datos deben impedir acceso a registros de otros tenants aunque una query omita el Global Scope.

3. **Capa de Cifrado (Tenant-Specific Keys)**
   * Cada institución tendrá su propia clave de cifrado, almacenada en KMS o servicio equivalente.
   * Datos sensibles, como diagnósticos, bitácoras DECE, evidencias médicas y configuraciones privadas, se cifran con la clave del tenant.
   * La clave global de la aplicación no debe usarse para cifrar datos sensibles de estudiantes.

#### Global Scope (Laravel)

* Aplicar automáticamente:

```php
where('institution_id', tenant()->id)
```

#### Middleware Tenant

* Detecta la institución activa del usuario.
* Valida que el usuario tenga membresía vigente en esa institución.
* Inyecta contexto global en Laravel y en PostgreSQL mediante `app.current_institution_id`.

#### Seguridad

* Evitar queries sin scope
* Validación en Services y Policies
* Pruebas automatizadas de fuga entre tenants
* RLS obligatorio en producción para tablas con `institution_id`

---

## 2.1 Evaluación del Modelo Multi-Tenant con LOPDP Ecuador

### Evaluación General

Se ha evaluado el modelo multi-tenant descrito en esta sección según la Ley Orgánica de Protección de Datos Personales (LOPDP) de Ecuador (Ley Orgánica de Protección de Datos Personales, Registro Oficial Suplemento 245 de 26 de mayo de 2021). Esta ley regula el tratamiento de datos personales, con énfasis en principios como consentimiento, finalidad, proporcionalidad, seguridad, confidencialidad y derechos de los titulares (acceso, rectificación, supresión, portabilidad y oposición). Dado que el sistema maneja datos sensibles de estudiantes (menores de edad), se aplican disposiciones adicionales del Código de la Niñez y Adolescencia, que requieren consentimiento de padres o tutores para el tratamiento de datos personales de menores.

El modelo propuesto es un **multi-tenant con base de datos compartida (Shared DB)**, donde todas las instituciones comparten la misma base de datos física, pero con aislamiento lógico mediante el campo `institution_id` en cada tabla. A continuación, se evalúa su alineación con los puntos clave solicitados.

#### 1. **Que un maestro pertenezca a varias instituciones**
   - **Evaluación**: El modelo lo soporta explícitamente. El documento establece que "un docente → puede pertenecer a **múltiples instituciones**" y propone una tabla pivot `institution_user` (con campos como `institution_id`, `user_id`, `is_primary`, `joined_at`) para manejar esta relación many-to-many. Esto permite que un maestro tenga perfiles en varias instituciones sin duplicar datos básicos en `users`.
   - **Cumplimiento con LOPDP**: Cumple, siempre que se obtenga consentimiento explícito del docente para compartir sus datos entre instituciones (principio de consentimiento, Art. 7 LOPDP). No hay conflicto normativo, ya que el aislamiento lógico evita fugas accidentales. Sin embargo, se debe implementar un scope o middleware que filtre datos por institución activa del usuario autenticado, para respetar la finalidad del tratamiento (datos solo accesibles en contextos relevantes).
   - **Recomendación**: Asegurar que el docente reciba notificaciones claras sobre en qué instituciones se comparten sus datos y pueda revocar consentimiento parcial (por institución).

#### 2. **Sea un sistema de datos compartida**
   - **Evaluación**: Sí, el modelo es explícitamente "multi-tenant con base de datos compartida (Shared DB)", donde todas las instituciones usan la misma base de datos física. El aislamiento se logra mediante `institution_id` en todas las tablas, con índices compuestos `(institution_id, <col>)` y scopes globales que aplican automáticamente `where('institution_id', auth()->user()->institution_id)`.
   - **Cumplimiento con LOPDP**: Cumple parcialmente, pero con riesgos moderados. La LOPDP exige seguridad y confidencialidad (Arts. 8 y 9), y un Shared DB puede facilitar eficiencia y escalabilidad, pero requiere medidas robustas para evitar brechas (e.g., queries malformadas sin scope podrían exponer datos de otros tenants). No rompe la normativa si se implementa correctamente con middleware tenant y auditoría (como la tabla `audit_logs` propuesta). Es adecuado para un SaaS educativo, ya que reduce costos y permite centralización.
   - **Recomendación**: Implementar pruebas de penetración y auditorías regulares para validar el aislamiento. Usar encriptación a nivel de fila (row-level security en PostgreSQL) si es posible, para reforzar la separación física de datos sensibles.

#### 3. **No rompa ninguna normativa de la ley de protección de datos**
   - **Evaluación general**: El modelo no rompe la LOPDP si se implementa con controles adecuados, pero hay áreas críticas que requieren atención para evitar infracciones. La LOPDP prohíbe tratamientos no consentidos, excesivos o inseguros, y exige protección especial para datos de menores (estudiantes).
     - **Principios cumplidos**:
       - **Finalidad y proporcionalidad** (Arts. 6-7): Los datos se usan solo para fines educativos (e.g., gestión académica), y `institution_id` limita el acceso a lo necesario.
       - **Seguridad** (Art. 9): Propuestas como middleware tenant, scopes globales y `audit_logs` ayudan a prevenir accesos no autorizados.
       - **Derechos de titulares** (Art. 15): El modelo permite aislamiento por institución, facilitando rectificación/supresión por tenant (e.g., un estudiante puede solicitar eliminación de sus datos en una institución específica).
     - **Riesgos potenciales**:
       - **Datos sensibles de estudiantes**: Como menores, requieren consentimiento de padres/tutores (Art. 16 LOPDP y Código de la Niñez). El modelo debe incluir flujos para obtener/verificar consentimiento al matricularse.
       - **Fugas entre tenants**: Un Shared DB compartido físicamente podría violar confidencialidad si no hay scopes estrictos. Ejemplo: Un query sin `institution_id` podría exponer datos de estudiantes de otras instituciones.
       - **Auditoría y notificaciones**: La tabla `audit_logs` es positiva, pero se debe notificar a la Agencia de Protección de Datos (APD) en caso de brechas (Art. 25).
       - **Internacionalidad**: Si datos salen de Ecuador, se requiere evaluación de impacto (Art. 33), pero como SaaS local, es manejable.
   - **Conclusión**: No rompe la normativa si se refuerzan controles (e.g., scopes obligatorios, encriptamientos, consentimientos explícitos). Es un modelo viable para SaaS educativo, similar a plataformas como Runachay, pero requiere implementación cuidadosa para evitar multas (hasta 5% de ingresos anuales, Art. 44).
   - **Recomendación**: Incluir un "Data Protection Officer" (DPO) en el equipo y realizar evaluaciones de impacto de privacidad (EIP) antes del lanzamiento.

#### 4. **Quizás en algún momento un estudiante pueda pasar con facilidad a otra institución (institution_id)**
   - **Evaluación**: Actualmente, un estudiante pertenece a **una sola institución** (`institution_id` directo en `students`), lo que facilita cambios simples (solo actualizar el campo). El documento menciona que "un estudiante → pertenece a **una sola institución**", pero no impide transferencias. Cambiar `institution_id` sería técnico y rápido, permitiendo portabilidad.
   - **Cumplimiento con LOPDP**: Cumple con el derecho a portabilidad (Art. 15), ya que permite transferir datos fácilmente entre instituciones. Sin embargo, debe respetar:
     - **Consentimiento**: Obtener aprobación del estudiante (si mayor) o padres para la transferencia.
     - **Notificación**: Informar al titular sobre el cambio y nuevas finalidades (e.g., políticas de la nueva institución).
     - **Seguridad**: Asegurar que datos antiguos se anonimicen o eliminen en la institución origen si se solicita.
     - **Datos sensibles**: Para menores, validar que la nueva institución cumpla estándares similares.
   - **Recomendación**: Implementar un proceso automatizado de "transferencia de estudiante" que incluya verificación de consentimiento, auditoría en `audit_logs` y notificación a padres. Esto haría el cambio "fácil" pero compliant, evitando riesgos de tratamiento no autorizado.

#### Resumen y Recomendaciones Generales
- **Fortalezas del modelo**: Es eficiente para SaaS multi-tenant, soporta docentes multi-institución, facilita transferencias de estudiantes y mantiene datos compartidos para escalabilidad. No rompe la LOPDP si se implementan scopes, consentimientos y auditorías.
- **Debilidades**: Riesgos de aislamiento en Shared DB; necesidad de reforzar protección para datos de menores.
- **Acciones para mejorar cumplimiento**:
  - Implementar middleware tenant obligatorio en todos los endpoints.
  - Agregar flujos de consentimiento digital (e.g., al matricular estudiantes).
  - Realizar auditorías de seguridad y EIP.
  - Documentar políticas de privacidad por institución, alineadas con LOPDP.

Esta evaluación se basa en el contenido actual del documento. Si se requieren ajustes adicionales, avísame.

---

## 3. REGLAS DE NEGOCIO

### Identidad y membresía

* **Identity Provider (SSO):** `users` representa una identidad única global del sistema. Un email/password existe una sola vez.
* **Membership por institución:** el acceso operativo se define mediante membresías en `institution_user` o tablas equivalentes.
* **Tenant Switcher:** un usuario con membresía en varias instituciones, especialmente docentes, puede cambiar de contexto.
* La sesión siempre opera sobre **un solo `institution_id` activo** a la vez.

* Usuarios con rol:

  * STUDENT → 1 institución
  * TEACHER → múltiples instituciones
* STUDENT y TEACHER:

  * Solo 1 sesión activa
* ADMIN:

  * Solo gestiona su institución
* SUPER ADMIN:

  * Acceso global
  * Debe justificar impersonación o acceso a contexto institucional

---

## 4. PANEL SUPER-ADMIN

### Funcionalidades:

* Gestión de instituciones
* Roles y permisos (Spatie)
* Auditoría global
* Logs
* Branding por institución

---

## 5. BASE DE DATOS (POSTGRESQL)

### Estructura multi-tenant:

Todas las tablas principales incluyen:

```sql
institution_id
```

---

### Tablas core:

* institutions
* users
* model_has_roles
* model_has_permissions

---

### Relaciones clave:

* users ↔ institutions (pivot para docentes)
* students → institution_id (directo)
* teachers ↔ institutions (many-to-many)

---

### Índices:

* institution_id (obligatorio)
* user_id
* email (unique por institución)

---

## 6. ARQUITECTURA TECNOLÓGICA

### Backend

* Laravel 13
* API REST only
* Sin frontend
* Sin Blade
* JSON como única salida
* Código en inglés dentro de la aplicación
* Explicaciones/documentación en español
* Controllers delgados, lógica de negocio en Services / Actions
* Validaciones con Form Requests (`StoreRequest`, `UpdateRequest`)
* Recursos con API Resources
* Route Model Binding en rutas API
* Respuestas JSON consistentes
* HTTP status codes correctos

### Desarrollo recomendado

1. Migración
   * `php artisan make:migration create_students_table --create=students`
   * `php artisan make:migration create_academic_periods_table --create=academic_periods`
   * Incluir `institution_id`, `timestamps`, `softDeletes` si aplica, índices y FKs.
   * Mantener la tabla y campos en `snake_case`.

2. Modelo
   * `php artisan make:model Student`
   * `php artisan make:model AcademicPeriod`
   * Definir `fillable`, `casts`, relaciones y scopes.
   * Implementar tenant scope o Global Scope para `institution_id`.

3. StoreRequest
   * `php artisan make:request StoreStudentRequest`
   * Definir `authorize()` y `rules()` con validaciones claras.
   * Usar reglas de validación de Laravel y mensajes personalizados si es necesario.

4. UpdateRequest
   * `php artisan make:request UpdateStudentRequest`
   * Reutilizar reglas de store donde aplique.
   * Ajustar validaciones para actualizar campos opcionales.

5. Resource
   * `php artisan make:resource StudentResource`
   * Estandarizar la estructura de salida en `data`, `meta`, `message`.
   * Evitar incluir datos sensibles o campos internos.

6. Controller API
   * `php artisan make:controller Api/V1/StudentController --api`
   * Métodos: `index`, `show`, `store`, `update`, `destroy`.
   * Recibir `StoreRequest` y `UpdateRequest` en `store`/`update`.
   * Usar route model binding: `public function show(Student $student)`.
   * Delegar lógica compleja a Services o Actions.

7. rutas en `routes/api.php`
   * Definir prefijo de versión: `Route::prefix('v1')->group(...)`.
   * Aplicar middleware de autenticación: `auth:sanctum` o `jwt.auth`.
   * Registrar recursos con `Route::apiResource('students', StudentController::class);`.

### Respuestas JSON consistentes

* `index` / `show` → `200 OK`
* `store` → `201 Created`
* `update` → `200 OK`
* `destroy` → `204 No Content`
* `validation error` → `422 Unprocessable Entity`
* `not found` → `404 Not Found`

Ejemplo de formato de respuesta:

```json
{
  "data": {
    "id": 1,
    "name": "Juan Perez"
  },
  "message": "Student retrieved successfully"
}
```

En caso de error:

```json
{
  "message": "Validation failed",
  "errors": {
    "email": ["The email field is required."]
  }
}
```

### Buenas prácticas de Laravel 13

* Mantener los controllers ligeros y enfocados en orquestar la solicitud.
* Colocar la validación en Form Requests.
* Utilizar Resources para serialización.
* Evitar lógica de negocio en las rutas y vistas.
* Usar namespacing y versión de API.
* Registrar las rutas en `routes/api.php` con `Route::apiResource`.

---

### Comunicación

* JSON
* HTTP/HTTPS
* Autenticación: Sanctum o JWT

---

## 7. SEGURIDAD

* Restricción de sesión única:

  * STUDENT
  * TEACHER
* Tokens revocables
* Policies por institución
* Logs de auditoría
* **Defensa en profundidad:** Global Scope + PostgreSQL RLS + cifrado por tenant para datos sensibles.

### 7.1 Política de archivos privados (LOPDP)

* **Prohibición de URLs públicas:** ningún archivo académico, médico, DECE, disciplinario o financiero sensible será accesible vía `public/storage`.
* **Storage privado:** los archivos se almacenan en discos privados locales o buckets privados S3 compatibles.
* **Proxy Controller:** todo acceso a archivos pasa por un controlador que valida:
  * Sesión activa en el `institution_id` correcto.
  * Policy de Laravel para el recurso asociado.
  * Consentimiento LOPDP vigente del padre, representante o titular cuando aplique.
  * Registro de auditoría de descarga con usuario, IP, user agent, archivo, fecha y motivo.
* **Signed URLs:** para alta escala se podrán emitir URLs temporales firmadas con expiración máxima de 60 segundos, solo después de pasar las validaciones del Proxy Controller.
* **Cifrado:** documentos con datos sensibles deben cifrarse con la clave del tenant antes de persistirse.

---

## 8. ORDEN DE IMPLEMENTACIÓN

1. 00_Core_Architecture.md
2. 01_Administrativo.md
3. 02_Academico.md
4. 03_Planeacion_Academica.md
5. 04_Financiero.md
6. 05_Familiar.md

---

## 9. NOTAS

Este sistema está diseñado como un SaaS educativo listo para escalar a múltiples instituciones en Latinoamérica.

---

## 10. ESQUEMA DE BASE DE DATOS, ORDEN DE IMPLEMENTACIÓN E IMPACTO

### 10.1 Esquema de Base de Datos (PostgreSQL · Multi-Tenant · Mejores prácticas)

> Convenciones aplicadas:
>
> * `snake_case` para tablas/columnas, plurales en tablas.
> * PK `id BIGSERIAL`, FKs `*_id BIGINT`, `timestamps` (`created_at`, `updated_at`), `deleted_at` (soft delete) donde aplica.
> * Toda tabla tenant incluye `institution_id` con índice obligatorio.
> * Índices compuestos `(institution_id, <col>)` y `UNIQUE` por tenant.
> * RLS obligatorio en tablas tenant-scoped, usando `app.current_institution_id`.
> * Datos sensibles cifrados con claves por institución.
> * Tipos `ENUM` mediante `CHECK` o tablas catálogo.
> * `ON DELETE RESTRICT` por defecto, `CASCADE` solo en pivotes.
> * Auditoría con `created_by`, `updated_by`.

#### 10.1.1 Módulo Core / Administrativo (`01_Administrativo`)

| Tabla | Campos clave | Notas / Índices |
|---|---|---|
| `institutions` | `id`, `name`, `slug UNIQUE`, `ruc UNIQUE`, `logo_url`, `branding JSONB`, `is_active`, `timestamps` | Tenant raíz |
| `users` | `id`, `name`, `email`, `password`, `is_active`, `last_login_at`, `timestamps`, `deleted_at` | `email` único global; unicidad por institución vía `institution_user` |
| `institution_user` | `institution_id`, `user_id`, `is_primary`, `joined_at` | PK compuesta; soporta docentes multi-institución |
| `roles` (Spatie) | `id`, `name`, `guard_name`, `institution_id NULL` | Roles por tenant |
| `permissions` (Spatie) | `id`, `name`, `guard_name` | Globales |
| `model_has_roles` / `model_has_permissions` | estándar Spatie + `institution_id` | Scope por tenant |
| `audit_logs` | `id`, `institution_id NULL`, `user_id`, `action`, `auditable_type`, `auditable_id`, `old_values JSONB`, `new_values JSONB`, `ip`, `user_agent`, `created_at` | Índice `(institution_id, created_at)` |
| `sessions` | estándar Laravel + `user_id`, `institution_id` | Restricción de sesión única para STUDENT/TEACHER |

#### 10.1.2 Módulo Académico (`02_Academico`)

| Tabla | Campos clave | Notas |
|---|---|---|
| `academic_periods` | `id`, `institution_id`, `name`, `start_date`, `end_date`, `is_active` | UNIQUE `(institution_id, name)` |
| `levels` | `id`, `institution_id`, `name`, `order` | Inicial/Básica/Bachillerato |
| `grades` | `id`, `institution_id`, `level_id`, `name`, `order` | |
| `sections` / `courses` | `id`, `institution_id`, `grade_id`, `period_id`, `name`, `capacity` | Paralelos |
| `subjects` | `id`, `institution_id`, `code`, `name`, `hours_per_week` | UNIQUE `(institution_id, code)` |
| `students` | `id`, `institution_id`, `user_id NULL`, `document_id UNIQUE`, `birth_date`, `gender`, `enrollment_code` | 1 institución obligatoria |
| `teachers` | `id`, `user_id`, `document_id UNIQUE` | Many-to-many con `institutions` vía `institution_user` |
| `teacher_subject` | `teacher_id`, `subject_id`, `institution_id`, `course_id`, `period_id` | Asignación |
| `enrollments` | `id`, `institution_id`, `student_id`, `course_id`, `period_id`, `status`, `enrolled_at` | UNIQUE `(student_id, period_id)` |
| `grades_records` | `id`, `institution_id`, `enrollment_id`, `subject_id`, `partial`, `score NUMERIC(5,2)`, `type` | Calificaciones |
| `attendances` | `id`, `institution_id`, `enrollment_id`, `subject_id`, `date`, `status` | UNIQUE `(enrollment_id, subject_id, date)` |

#### 10.1.3 Módulo Planeación Académica (`03_Planeacion_Academica`)

| Tabla | Campos clave | Notas |
|---|---|---|
| `academic_plans` | `id`, `institution_id`, `teacher_id`, `subject_id`, `course_id`, `period_id`, `objectives TEXT`, `skills JSONB`, `indicators JSONB`, `status` | Microcurricular |
| `lesson_plans` | `id`, `institution_id`, `academic_plan_id`, `topic`, `activities JSONB`, `resources JSONB`, `estimated_time INT`, `scheduled_at` | |
| `tasks` | `id`, `institution_id`, `lesson_plan_id`, `title`, `description`, `type` (`individual`/`group`), `due_date`, `max_score` | |
| `task_submissions` | `id`, `institution_id`, `task_id`, `student_id`, `submitted_at`, `score`, `feedback` | UNIQUE `(task_id, student_id)` |
| `evaluations` | `id`, `institution_id`, `academic_plan_id`, `type` (`diag`/`form`/`sum`), `weight`, `applied_at` | |
| `rubrics` | `id`, `institution_id`, `evaluation_id`, `criteria JSONB`, `scale JSONB` | |
| `plan_progress` | `id`, `institution_id`, `academic_plan_id`, `completion_pct`, `updated_at` | Vista materializada opcional |

#### 10.1.4 Módulo Financiero (`04_Financiero`)

| Tabla | Campos clave | Notas |
|---|---|---|
| `fee_concepts` | `id`, `institution_id`, `name`, `default_amount`, `is_recurring` | Pensión, matrícula, etc. |
| `invoices` | `id`, `institution_id`, `student_id`, `period_id`, `number UNIQUE`, `total`, `balance`, `status`, `due_date` | |
| `invoice_items` | `id`, `invoice_id`, `fee_concept_id`, `amount`, `description` | |
| `payments` | `id`, `institution_id`, `invoice_id`, `paid_at`, `amount`, `method`, `reference`, `received_by` | Transacciones DB obligatorias |
| `payment_allocations` | `id`, `payment_id`, `invoice_item_id`, `amount` | Aplicación de pagos |
| `scholarships` | `id`, `institution_id`, `student_id`, `percentage`, `valid_from`, `valid_to` | |

#### 10.1.5 Módulo Familiar (`05_Familiar`)

| Tabla | Campos clave | Notas |
|---|---|---|
| `guardians` | `id`, `user_id`, `document_id UNIQUE`, `phone`, `relationship_default` | Padre/Madre/Tutor |
| `guardian_student` | `guardian_id`, `student_id`, `institution_id`, `relationship`, `is_primary`, `can_pickup`, `financial_responsible` | PK compuesta; UNIQUE `(guardian_id, student_id)` |
| `guardian_notifications` | `id`, `institution_id`, `guardian_id`, `student_id`, `type`, `payload JSONB`, `read_at` | |

---

### 10.2 Orden de Implementación y Dependencias

| # | Módulo | Depende de | Entidades clave a crear | Justificación |
|---|---|---|---|---|
| 1 | **00 Core / Multi-tenant** | — | `institutions`, middleware tenant, Global Scope, PostgreSQL RLS, `audit_logs` | Base sin la cual nada funciona |
| 2 | **01 Administrativo** | Core | `users`, `institution_user`, Spatie `roles`/`permissions`, sesiones únicas | Habilita autenticación y gobernanza |
| 3 | **02 Académico** | 01 | `academic_periods`, `levels`, `grades`, `courses`, `subjects`, `students`, `teachers`, `enrollments` | Núcleo del negocio educativo |
| 4 | **03 Planeación Académica** | 02 (docentes, materias, cursos, períodos) | `academic_plans`, `lesson_plans`, `tasks`, `evaluations`, `rubrics` | Requiere que existan asignaciones docente-materia-curso |
| 5 | **04 Financiero** | 02 (estudiantes, períodos, matrícula) | `fee_concepts`, `invoices`, `payments`, `scholarships` | La regla "no acceso sin matrícula activa" exige `enrollments` |
| 6 | **05 Familiar** | 02 (estudiantes) + 01 (users) + 04 (facturas) | `guardians`, `guardian_student`, `guardian_notifications` | Padres consumen información de los módulos previos |

**Diagrama de dependencias (resumen):**

```
Core ─► Administrativo ─► Académico ─┬─► Planeación
                                     ├─► Financiero
                                     └─► Familiar (también consume Financiero)
```

---

### 10.3 Impacto sobre Módulos Existentes

| Módulo nuevo | Módulo impactado | Tipo de impacto | Acciones requeridas |
|---|---|---|---|
| **01 Administrativo** | 00 Core | Estructural | Añadir `institution_id` en todas las tablas core; activar Global Scope; configurar Spatie con scope tenant; setear `app.current_institution_id` |
| **02 Académico** | 01 Administrativo | Extensión de `users` | Crear perfiles `students`/`teachers` ligados a `users`; pivote `institution_user` para docentes multi-institución; nuevas Policies |
| **02 Académico** | 00 Core | Middleware | Reforzar middleware tenant en endpoints académicos; índices `(institution_id, …)`; políticas RLS por tabla |
| **03 Planeación** | 02 Académico | Dependencia fuerte | FKs a `teachers`, `subjects`, `courses`, `academic_periods`; validación: planificación solo si existe asignación `teacher_subject` |
| **03 Planeación** | 01 Administrativo | Permisos | Nuevos permisos Spatie (`plans.create`, `tasks.grade`, etc.); roles TEACHER ampliados |
| **04 Financiero** | 02 Académico / 05 Familiar | Restricción legal limitada | La mora no bloquea clases ni exámenes; sólo puede restringir visualización de boletines parciales en portal familiar |
| **04 Financiero** | 01 Administrativo | Roles nuevos | Rol CAJERO/TESORERÍA, permisos de cobro, auditoría obligatoria de `payments` |
| **04 Financiero** | 00 Core | Transaccionalidad | Forzar `DB::transaction` en pagos/asignaciones; logs de auditoría reforzados |
| **05 Familiar** | 01 Administrativo | Nuevo tipo de usuario | Rol GUARDIAN/PARENT; flujo de invitación y vinculación con `students` |
| **05 Familiar** | 02 Académico | Lectura | Vistas/endpoints read-only de calificaciones, asistencia y planificación filtradas por `guardian_student` |
| **05 Familiar** | 04 Financiero | Lectura/pago | Consulta de `invoices` y posibles pagos en línea por padres con `financial_responsible = true` |
| **05 Familiar** | 00 Core | Aislamiento | Validar que todos los hijos pertenecen a la misma institución del padre activo |

---

## 11. CONFIGURACIÓN INICIAL DE EVALUACIÓN POR INSTITUCIÓN (MinEduc Ecuador)

### 11.1 Marco normativo aplicado

* **Reglamento General a la LOEI**, Art. 193–196 (escala cuantitativa /10 y equivalencia cualitativa).
* **Currículo de Educación Inicial** (Subniveles Inicial 1 y 2) y **Preparatoria** (1.º EGB) — escala **cualitativa**.
* **Acuerdos Ministeriales vigentes** (incluido el régimen post-pandemia y actualizaciones MINEDUC-MINEDUC-2023-00028-A y posteriores) que mantienen la escala estándar pero permiten políticas institucionales internas (mínimo de aprobación, número de parciales, ponderaciones, comportamiento).

### 11.2 Escalas oficiales por nivel

#### A) Educación Inicial (Inicial 1, Inicial 2) y Preparatoria (1.º EGB) — **Cualitativa**

| Código | Etiqueta | Descripción |
|---|---|---|
| `I` | Inicia | Inicia el desarrollo de los aprendizajes previstos |
| `EP` | En proceso | En proceso de lograr los aprendizajes previstos |
| `A` | Adquirida | Adquirió los aprendizajes previstos |

> No se promedia, no se reprueba. El reporte es **descriptivo por destreza**.

#### B) Educación General Básica (Elemental, Media, Superior) y Bachillerato (BGU) — **Cuantitativa /10 con equivalencia cualitativa**

| Rango | Código | Cualitativa (oficial) |
|---|---|---|
| 9.00 – 10.00 | `DAR` | Domina los aprendizajes requeridos |
| 7.00 – 8.99  | `AAR` | Alcanza los aprendizajes requeridos |
| 4.01 – 6.99  | `PAAR` | Está próximo a alcanzar los aprendizajes requeridos |
| ≤ 4.00       | `NAAR` | No alcanza los aprendizajes requeridos |

* **Nota mínima de aprobación por defecto:** `7.00`.
* **Comportamiento** (literal, no promedia): `A` Muy satisfactorio, `B` Satisfactorio, `C` Poco satisfactorio, `D` Mejorable, `E` Insatisfactorio.

### 11.3 Modelo de datos (extensión al esquema)

Tablas nuevas tenant-scoped:

| Tabla | Campos clave | Notas |
|---|---|---|
| `grading_scales` | `id`, `institution_id`, `level_id`, `type` (`qualitative`/`quantitative`), `name`, `min_value NUMERIC(5,2) NULL`, `max_value NUMERIC(5,2) NULL`, `passing_score NUMERIC(5,2) NULL`, `decimals INT DEFAULT 2`, `is_default BOOLEAN`, `is_active BOOLEAN` | UNIQUE `(institution_id, level_id, is_default) WHERE is_default = true` |
| `grading_scale_ranges` | `id`, `grading_scale_id`, `code`, `label`, `description`, `min_value NUMERIC(5,2) NULL`, `max_value NUMERIC(5,2) NULL`, `qualitative_value VARCHAR NULL`, `order INT`, `color VARCHAR NULL` | Cualitativas usan `qualitative_value`; cuantitativas usan rangos |
| `evaluation_settings` | `id`, `institution_id`, `level_id`, `partials_per_period INT`, `periods_per_year INT`, `partial_weight JSONB`, `exam_weight NUMERIC(5,2)`, `behavior_enabled BOOLEAN`, `behavior_scale JSONB`, `rounding_mode` (`half_up`/`half_even`/`truncate`) | Política institucional por nivel |
| `behavior_scales` | `id`, `institution_id`, `code`, `label`, `order` | Catálogo A–E reutilizable |

Ajustes a tablas existentes:

* `levels`: añadir `code` (`INICIAL`, `EGB_PREPARATORIA`, `EGB_ELEMENTAL`, `EGB_MEDIA`, `EGB_SUPERIOR`, `BGU`) y `evaluation_type` (`qualitative`/`quantitative`) para resolución rápida.
* `grades_records`: añadir `grading_scale_id` (FK) y `qualitative_code` (NULL si es cuantitativa) para almacenar tanto el valor numérico como su equivalencia.
* `evaluations` (Planeación): añadir `grading_scale_id` opcional para usar una escala distinta (ej. rúbricas).

### 11.4 Seeder por defecto al crear una institución

Al ejecutar `InstitutionCreated` se debe disparar `SeedDefaultEvaluationSettings` que cree:

```
levels (institution_id):
  - INICIAL              evaluation_type=qualitative
  - EGB_PREPARATORIA     evaluation_type=qualitative
  - EGB_ELEMENTAL        evaluation_type=quantitative
  - EGB_MEDIA            evaluation_type=quantitative
  - EGB_SUPERIOR         evaluation_type=quantitative
  - BGU                  evaluation_type=quantitative

grading_scales:
  1) INICIAL + EGB_PREPARATORIA → "Escala Cualitativa MinEduc"
     ranges: I, EP, A
  2) EGB_ELEMENTAL/MEDIA/SUPERIOR + BGU → "Escala Cuantitativa MinEduc /10"
     min=0, max=10, passing_score=7.00, decimals=2
     ranges:
        DAR  9.00–10.00
        AAR  7.00–8.99
        PAAR 4.01–6.99
        NAAR 0.00–4.00

evaluation_settings (defaults):
  Cualitativa (Inicial/Preparatoria):
     partials_per_period=1, periods_per_year=3 (quimestres/trimestres editable),
     behavior_enabled=false
  Cuantitativa (EGB/BGU):
     periods_per_year=2 (quimestres),
     partials_per_period=3,
     partial_weight={"p1":0.20,"p2":0.20,"p3":0.20,"exam":0.40},
     exam_weight=0.40,
     behavior_enabled=true,
     behavior_scale=[A,B,C,D,E],
     rounding_mode="half_up"

behavior_scales: A,B,C,D,E con etiquetas oficiales.
```

### 11.5 Reglas de negocio

* Una institución puede **personalizar** la escala (clonarla) pero **no eliminar** la escala MinEduc por defecto; sólo desactivarla.
* Toda calificación registrada en `grades_records` debe resolver su `grading_scale_id` desde:
  1. la escala de la `evaluation` (si existe),
  2. de lo contrario, la `default` del `level_id` del curso.
* En niveles `qualitative`, los endpoints de promedios/aprobación devuelven `null` y el reporte es por destreza.
* Cambios de escala se versionan: una calificación queda atada a `grading_scale_id` histórico para no alterar reportes pasados.
* La nota mínima de aprobación es configurable por institución/nivel pero **no puede ser inferior a 7.00** sin marca explícita de excepción auditada.

### 11.6 Impacto sobre módulos existentes

| Módulo | Impacto | Acción |
|---|---|---|
| **01 Administrativo** | Wizard de alta de institución | Paso "Configuración académica inicial" que ejecuta el seeder y permite revisar/editar escalas |
| **02 Académico** | `levels`, `grades_records` | Nuevas columnas (`code`, `evaluation_type`, `grading_scale_id`, `qualitative_code`) y migración de datos existentes a la escala default |
| **03 Planeación** | `evaluations`, `rubrics` | FK opcional a `grading_scale_id`; validación que las rúbricas respeten el rango de la escala |
| **05 Familiar** | Reportes a padres | Mostrar nota cuantitativa + equivalencia cualitativa (DAR/AAR/PAAR/NAAR) o el código (I/EP/A) según el nivel del hijo |
| **04 Financiero** | Sin impacto directo | — |

---

## 12. ASISTENCIAS, INASISTENCIAS Y JUSTIFICACIONES

### 12.1 Marco normativo aplicado (MinEduc Ecuador)

* **Reglamento General a la LOEI**, Art. 168–172 sobre asistencia, atrasos, faltas e inasistencias.
* **Pérdida de año por inasistencias:** el estudiante que acumule **más del 10 % de inasistencias injustificadas** sobre el total de jornadas del año lectivo **pierde el año** (y hasta 15 % considerando justificadas, según el reglamento institucional).
* **Justificación máxima:** **48 horas** después de reincorporarse, con documento de respaldo (médico, calamidad doméstica, etc.).
* **Atrasos:** 3 atrasos = 1 falta (regla habitual; configurable por institución).
* Cada institución debe contar con un **Código de Convivencia** y **Reglamento Interno** aprobado, que regula las particularidades.

### 12.2 Modelo de datos (extensión al esquema)

#### Ajustes a tablas existentes

* `attendances`:
  * `status` ENUM (`present`, `absent`, `late`, `early_leave`, `excused`, `remote`).
  * Añadir: `arrival_time`, `departure_time`, `minutes_late INT`, `is_justified BOOLEAN DEFAULT false`, `justification_id BIGINT NULL`, `recorded_by`, `notes`.
  * Índices: `(institution_id, enrollment_id, date)`, `(institution_id, date, status)`.

#### Tablas nuevas tenant-scoped

| Tabla | Campos clave | Notas |
|---|---|---|
| `attendance_settings` | `id`, `institution_id`, `level_id NULL`, `late_minutes_threshold INT DEFAULT 10`, `lates_equal_one_absence INT DEFAULT 3`, `max_unjustified_pct NUMERIC(5,2) DEFAULT 10.00`, `max_total_pct NUMERIC(5,2) DEFAULT 15.00`, `justification_window_hours INT DEFAULT 48`, `auto_notify_guardian BOOLEAN DEFAULT true`, `requires_evidence BOOLEAN DEFAULT true` | Política institucional; puede sobrescribirse por nivel |
| `absence_justifications` | `id`, `institution_id`, `student_id`, `submitted_by` (guardian/admin/teacher), `reason_id`, `description`, `date_from`, `date_to`, `status` (`pending`/`approved`/`rejected`/`partial`), `reviewed_by`, `reviewed_at`, `review_notes`, `timestamps` | Una justificación cubre 1..n días/clases |
| `absence_justification_items` | `id`, `justification_id`, `attendance_id` | Liga la justificación a registros específicos de `attendances` |
| `absence_justification_attachments` | `id`, `justification_id`, `file_path`, `mime_type`, `size`, `uploaded_by` | Evidencia (certificado médico, etc.) |
| `absence_reasons` | `id`, `institution_id NULL`, `code`, `label`, `requires_evidence BOOLEAN`, `is_active` | Catálogo (médica, familiar, deporte, calamidad, religiosa, otra) |
| `attendance_summaries` | `id`, `institution_id`, `enrollment_id`, `period_id`, `total_days`, `present_days`, `absent_days`, `justified_days`, `unjustified_days`, `late_count`, `unjustified_pct NUMERIC(5,2)`, `at_risk BOOLEAN` | Vista materializada / job nocturno |
| `internal_regulations` | `id`, `institution_id`, `version`, `title`, `content_html`, `published_at`, `is_active`, `published_by` | Reglamento interno y Código de Convivencia |
| `regulation_acceptances` | `id`, `regulation_id`, `user_id`, `accepted_at`, `ip` | Aceptación digital por padre/estudiante |

### 12.3 Reglas de negocio

* La toma de asistencia es **obligatoria por clase** (subject) en EGB/BGU, **diaria** en Inicial/Preparatoria.
* El docente puede registrar `late` o `absent`; el ADMIN/INSPECTOR puede rectificar dentro de las **72 h** (configurable).
* Una **justificación** debe registrarse dentro de la ventana definida en `attendance_settings.justification_window_hours` (48 h por defecto).
  * Fuera de la ventana → la inasistencia queda **injustificada** salvo aprobación explícita del rector con motivo auditado.
* Al **aprobar** una justificación, todas las `attendances` ligadas pasan a `is_justified = true` y `status = excused`.
* `attendance_summaries` se recalcula al cerrar el día (job) y al aprobar/rechazar justificaciones.
* **Alertas automáticas**:
  * 3 inasistencias consecutivas injustificadas → notificación al guardian primario.
  * `unjustified_pct ≥ 8 %` → estado `at_risk = true` y alerta al DECE/Inspección.
  * `unjustified_pct > max_unjustified_pct` o `total_pct > max_total_pct` → bloqueo de promoción al siguiente nivel (señalado en reportes y validado por el módulo Académico al cierre).
* **Atrasos**: si `minutes_late > late_minutes_threshold` se cuenta como `late`; cada `lates_equal_one_absence` atrasos se convierten en 1 inasistencia (configurable).
* En el módulo **Familiar** los padres pueden:
  * Ver el resumen de asistencia.
  * Cargar la justificación con evidencia.
  * Recibir notificaciones push/email/SMS según preferencias.

### 12.4 Reglamento interno (institucional)

* Cada institución debe **publicar al menos una versión activa** de `internal_regulations` antes de iniciar el período lectivo. Validación en wizard de configuración inicial.
* El reglamento puede contener cláusulas que sobrescriban defaults de `attendance_settings` (porcentaje máximo, ventana de justificación, sanciones por atraso).
* **Aceptación digital**: al primer login del período, padres y estudiantes mayores deben aceptar el reglamento vigente (`regulation_acceptances`). Sin aceptación, acceso restringido a lectura.
* Versionado: cada cambio crea una nueva versión; las aceptaciones quedan ligadas a la versión vigente al momento.

### 12.5 Endpoints clave (referencia)

```
POST   /api/v1/attendances                      (toma masiva por curso/materia/fecha)
PATCH  /api/v1/attendances/{id}                 (rectificación dentro de la ventana)
GET    /api/v1/students/{id}/attendance/summary (resumen por período)

POST   /api/v1/justifications                   (guardian/student/admin)
POST   /api/v1/justifications/{id}/attachments
PATCH  /api/v1/justifications/{id}/review       (approve|reject|partial) — INSPECTOR/ADMIN

GET    /api/v1/regulations/active
POST   /api/v1/regulations/{id}/accept
```

### 12.6 Seeder por defecto al crear una institución

`SeedDefaultAttendanceSettings` crea:

```
attendance_settings (institution-level):
  late_minutes_threshold     = 10
  lates_equal_one_absence    = 3
  max_unjustified_pct        = 10.00
  max_total_pct              = 15.00
  justification_window_hours = 48
  auto_notify_guardian       = true
  requires_evidence          = true

absence_reasons (defaults):
  MED  Enfermedad / cita médica            requires_evidence=true
  FAM  Calamidad doméstica                  requires_evidence=true
  DEP  Representación deportiva/cultural    requires_evidence=true
  REL  Festividad religiosa                 requires_evidence=false
  VIA  Trámite migratorio/legal             requires_evidence=true
  OTR  Otro                                 requires_evidence=true

internal_regulations:
  Plantilla base v1.0 (borrador) — debe ser editada y publicada por el ADMIN.
```

### 12.7 Impacto sobre módulos existentes

| Módulo | Impacto | Acción |
|---|---|---|
| **01 Administrativo** | Wizard inicial | Paso "Reglamento interno y políticas de asistencia" obligatorio antes de abrir el período |
| **01 Administrativo** | Permisos | Nuevos permisos: `attendance.record`, `attendance.rectify`, `justification.review`, `regulation.publish` |
| **02 Académico** | `attendances` extendida + `attendance_summaries` | Migración de datos previos al nuevo ENUM; job de cálculo nocturno |
| **02 Académico** | Cierre de período | Validar `at_risk` y bloquear promoción si supera el máximo permitido |
| **03 Planeación** | Tareas/evaluaciones | Si el estudiante está `excused` en la fecha, la tarea no penaliza por entrega tardía dentro de los días justificados |
| **05 Familiar** | Nuevo flujo | Ver resumen, subir justificaciones, aceptar reglamento, recibir alertas |
| **04 Financiero** | Sin impacto directo | — |
