# 01_ADMINISTRATIVO

> Módulo central de **gobernanza, configuración y operación administrativa** del SaaS educativo. Habilita usuarios, roles, instituciones, políticas, comunicaciones, auditoría y panel SUPER-ADMIN. Es el módulo del que **dependen todos los demás**.

---

## 1. OBJETIVO

* Administrar usuarios, perfiles, roles y permisos por institución.
* Gestionar el ciclo de vida de cada institución (alta, configuración, suspensión, cierre).
* Centralizar políticas transversales: seguridad, comunicaciones, auditoría, branding, plan SaaS.
* Proveer el **wizard de configuración inicial** que orquesta los seeders de los demás módulos.

---

## 2. ALCANCE

| ✅ Pertenece al Administrativo | ❌ NO pertenece (otros módulos) |
|---|---|
| Usuarios, roles, permisos | Calificaciones, asistencia (Académico §02 / §11 / §12) |
| Instituciones, sedes, branding | Planificación PCI/PCA/PUD (Planeación §03) |
| Wizard inicial y seeders orquestados | Cobranza (Financiero §04) |
| Auditoría, sesiones, MFA, tokens | Portal de padres (Familiar §05) |
| Comunicaciones (plantillas, canales) | — |
| Plan SaaS, feature flags, cuotas | — |
| Reglamento interno (publicación) | Reglas que aplican el reglamento (§12) |

---

## 3. MODELO DE DATOS

### 3.1 Tablas propias del módulo

| Tabla | Campos clave | Notas |
|---|---|---|
| `institutions` | `id`, `name`, `slug UNIQUE`, `ruc UNIQUE`, `legal_name`, `regime` (`sierra`/`costa`), `country`, `timezone`, `locale`, `currency`, `is_active`, `suspended_at`, `deleted_at`, `deleted_reason` | Tenant raíz. Soft-delete con motivo (retención legal MinEduc). |
| `institution_settings` | `id`, `institution_id`, `key`, `value JSONB`, `version INT`, `updated_by` | Configuración versionada (branding, políticas, preferencias). UNIQUE `(institution_id, key)`. |
| `institution_branding` | `id`, `institution_id`, `logo_url`, `favicon_url`, `primary_color`, `secondary_color`, `email_header_html`, `report_footer_html`, `custom_domain` | Identidad visual y plantillas de reportes. |
| `campuses` (sedes) | `id`, `institution_id`, `name`, `address`, `phone`, `is_main`, `is_active` | Soporta instituciones con múltiples sedes (matriz/sucursal). |
| `users` | `id`, `name`, `email UNIQUE`, `password`, `phone`, `is_active`, `last_login_at`, `mfa_enabled`, `mfa_secret`, `timestamps`, `deleted_at` | Email único global; unicidad operativa por institución vía `institution_user`. |
| `institution_user` | `institution_id`, `user_id`, `is_primary`, `campus_id NULL`, `joined_at`, `left_at` | PK compuesta. Soporta docentes multi-institución y multi-sede. |
| `user_profiles` | `id`, `user_id`, `document_type` (`CI`/`PASS`/`RUC`), `document_id UNIQUE`, `birth_date`, `gender`, `nationality`, `address`, `emergency_contact JSONB`, `photo_url`, `disability JSONB NULL` | Perfil único por persona; consumido por `students`, `teachers`, `guardians`. |
| `roles` (Spatie) | `id`, `name`, `guard_name`, `institution_id NULL`, `is_system BOOLEAN` | Roles globales y por tenant. |
| `permissions` (Spatie) | `id`, `name`, `guard_name`, `module`, `description` | Catálogo central (ver §5). |
| `model_has_roles` / `model_has_permissions` | estándar Spatie + `institution_id` | Scope por tenant. |
| `sessions` | estándar Laravel + `user_id`, `institution_id`, `device`, `ip` | Sesión única para STUDENT/TEACHER/GUARDIAN. |
| `api_tokens` (Sanctum extendido) | `id`, `user_id`, `name`, `abilities JSONB`, `last_used_at`, `expires_at`, `revoked_at` | Para integraciones e API pública. |
| `password_reset_tokens` | estándar Laravel + `requested_ip` | |
| `audit_logs` | `id`, `institution_id NULL`, `user_id`, `action`, `auditable_type`, `auditable_id`, `old_values JSONB`, `new_values JSONB`, `ip`, `user_agent`, `created_at` | **Particionada por mes**. Índice `(institution_id, created_at)`. |
| `impersonation_logs` | `id`, `super_admin_id`, `target_user_id`, `institution_id`, `reason`, `started_at`, `ended_at`, `ip` | Auditoría obligatoria de soporte. |
| `notification_templates` | `id`, `institution_id NULL`, `code`, `channel` (`email`/`sms`/`push`/`whatsapp`), `subject`, `body`, `variables JSONB`, `locale`, `is_active` | Plantillas globales y por tenant. |
| `notification_channels` | `id`, `institution_id`, `provider` (`smtp`/`mailgun`/`twilio`/`onesignal`/`whatsapp_cloud`), `config JSONB (cifrado)`, `is_active` | Configuración del proveedor por institución. |
| `notifications` (cola) | estándar Laravel + `institution_id`, `priority`, `read_at` | Bandeja unificada. |
| `notification_preferences` | `id`, `user_id`, `event_code`, `channels JSONB`, `quiet_hours JSONB` | Preferencias por usuario. |
| `announcements` (circulares) | `id`, `institution_id`, `audience` (`all`/`teachers`/`students`/`guardians`/`grade`/`course`), `target_id NULL`, `title`, `body_html`, `published_at`, `expires_at`, `published_by` | Comunicados masivos. |
| `events` (calendario) | `id`, `institution_id`, `campus_id NULL`, `title`, `type` (`holiday`/`institutional`/`pedagogical`/`evaluation_window`/`closure`), `start_at`, `end_at`, `is_school_day BOOLEAN` | Calendario académico oficial. |
| `bell_schedules` (horarios marco) | `id`, `institution_id`, `level_id NULL`, `name`, `periods JSONB` | Bloque horario tipo (Inicial vs EGB vs BGU). |
| `subscription_plans` (SaaS) | `id`, `code`, `name`, `monthly_price`, `max_students`, `max_storage_mb`, `features JSONB` | Catálogo global de planes. |
| `institution_subscriptions` | `id`, `institution_id`, `plan_id`, `status`, `started_at`, `ends_at`, `trial_ends_at`, `usage JSONB` | Suscripción vigente del tenant. |
| `feature_flags` | `id`, `code`, `name`, `description`, `default_enabled` | Catálogo de flags. |
| `institution_features` | `id`, `institution_id`, `feature_code`, `is_enabled`, `config JSONB` | Activación por institución. |
| `webhooks` | `id`, `institution_id`, `event`, `url`, `secret`, `is_active`, `last_triggered_at` | Integraciones outbound. |
| `import_jobs` | `id`, `institution_id`, `type`, `file_path`, `status`, `summary JSONB`, `errors JSONB`, `created_by` | Cargas masivas (estudiantes, docentes, calificaciones). |
| `support_tickets` | `id`, `institution_id`, `user_id`, `subject`, `status`, `priority`, `category`, `last_reply_at` | Soporte interno SaaS. |

### 3.2 Tablas referenciadas (definidas en otros módulos)

| Tabla | Definida en | Relación |
|---|---|---|
| `students` | §02 Académico | `students.user_id → users.id` |
| `teachers` | §02 Académico | `teachers.user_id → users.id` |
| `guardians` | §05 Familiar | `guardians.user_id → users.id` |
| `internal_regulations` | §12 Asistencias | `published_by → users.id` |
| `institutional_curriculum` (PCI) | §03 Planeación | `approved_by → users.id` |

---

## 4. CATÁLOGO DE ROLES DEL SISTEMA

| Rol | Scope | Descripción |
|---|---|---|
| `SUPER_ADMIN` | Global | Operador del SaaS. Gestiona instituciones y planes. |
| `SUPPORT` | Global | Soporte técnico. Puede impersonar con auditoría. |
| `ADMIN` | Tenant | Administrador de la institución (rector o su delegado tecnológico). |
| `RECTOR` | Tenant | Autoridad máxima. Aprueba PCI, reglamento, escalas. |
| `VICE_RECTOR` | Tenant | Apoyo a rectorado, aprobaciones secundarias. |
| `INSPECTOR` | Tenant | Asistencia, comportamiento, justificaciones. |
| `SECRETARY` | Tenant | Matrículas, certificados, documentos. |
| `JUNTA_ACADEMICA` | Tenant | Aprueba PCI/PCA, define políticas curriculares. |
| `DECE` | Tenant | Departamento de Consejería Estudiantil (obligatorio MinEduc). Casos y derivaciones. |
| `TEACHER` | Tenant (multi) | Docente. Puede pertenecer a N instituciones. |
| `STUDENT` | Tenant | Estudiante. 1 sola institución activa. |
| `GUARDIAN` | Tenant | Padre/madre/representante. |
| `CASHIER` / `TREASURY` | Tenant | Operación financiera. |

> **Sistemas referenciados (Runachay, Educar Ecuador, Phidias, PowerSchool):** todos manejan al menos `RECTOR`, `INSPECTOR`, `DECE`, `SECRETARY`. Se incorporan aquí.

---

## 5. CATÁLOGO CENTRAL DE PERMISOS (Spatie)

> Cada módulo declara sus permisos pero el **registro central vive aquí** para auditoría, asignación masiva y reportes.

### 5.1 Administrativo
`institution.manage`, `user.manage`, `role.assign`, `audit.read`, `regulation.publish`, `branding.edit`, `notification.send`, `feature.toggle`, `support.impersonate`.

### 5.2 Académico (§02)
`student.manage`, `teacher.manage`, `enrollment.create`, `enrollment.transfer`, `grade.record`, `grade.close_period`, `attendance.record`, `attendance.rectify`, `report.academic`.

### 5.3 Evaluación (§11)
`grading_scale.manage`, `evaluation_settings.edit`, `behavior.record`.

### 5.4 Asistencias (§12)
`justification.review`, `regulation.publish`, `attendance.bulk_import`.

### 5.5 Planeación (§03)
`pci.publish`, `pca.create`, `pca.approve`, `pud.create`, `curriculum.adapt`.

### 5.6 Financiero (§04)
`invoice.create`, `payment.register`, `scholarship.assign`, `cashier.close_box`.

### 5.7 Familiar (§05)
`guardian.link`, `guardian.communicate`, `guardian.view_financial`.

### 5.8 DECE
`dece.case.manage`, `dece.referral.create`, `dece.report.read`.

---

## 6. WIZARD DE ALTA DE INSTITUCIÓN

Flujo orquestado por el ADMIN local tras la creación por el SUPER-ADMIN. Cada paso dispara seeders y validaciones de los módulos correspondientes.

| # | Paso | Disparadores |
|---|---|---|
| 1 | **Datos legales** (RUC, razón social, régimen Sierra/Costa, zona horaria, moneda) | Validación SRI/DINARDAP opcional |
| 2 | **Branding** (logo, colores, dominio personalizado, plantilla de reportes) | `institution_branding` |
| 3 | **Sedes / campus** | `campuses` |
| 4 | **Niveles ofertados** (Inicial / EGB Preparatoria / Elemental / Media / Superior / BGU) | Crea `levels` con `code` y `evaluation_type` |
| 5 | **Período lectivo** activo | `academic_periods` + `events` (inicio/fin/feriados) |
| 6 | **Currículo MinEduc** (versión 2016/2023) | `SeedInstitutionalCurriculum` (§03.8.9) |
| 7 | **Escalas de evaluación** | `SeedDefaultEvaluationSettings` (§11.4) |
| 8 | **Políticas de asistencia** | `SeedDefaultAttendanceSettings` (§12.6) |
| 9 | **Reglamento interno y Código de Convivencia** | `internal_regulations` v1 publicado |
| 10 | **Plan financiero base** (conceptos, moneda, IVA) | `fee_concepts` (§04) |
| 11 | **Notificaciones** (proveedor email/SMS, plantillas) | `notification_channels` + `notification_templates` |
| 12 | **Suscripción SaaS** (plan, cuotas, feature flags) | `institution_subscriptions` + `institution_features` |
| 13 | **Importación inicial** (estudiantes/docentes desde Excel) | `import_jobs` |
| 14 | **Activación** (`is_active = true`) | Dispara evento `InstitutionReady` |

> Validación: la institución **no puede activarse** si faltan los pasos 4, 5, 6, 7, 8, 9.

---

## 7. POLÍTICA DE SEGURIDAD

* **Sesión única** para `STUDENT`, `TEACHER`, `GUARDIAN` (logout forzado del dispositivo previo).
* **MFA** obligatorio para `SUPER_ADMIN`, `RECTOR`, `ADMIN`, `CASHIER`; opcional para el resto.
* **Política de contraseñas:** mínimo 10 caracteres, 1 mayúscula, 1 número, 1 símbolo; no reutilizar últimas 5; expiración configurable por institución (default 180 días).
* **Tokens API (Sanctum):** `expires_at` obligatorio, `last_used_at` para rotación; revocación inmediata por evento.
* **Bloqueo automático** tras 5 intentos fallidos (15 min); doble factor desbloquea.
* **Defensa en profundidad:** Global Scope + (opcional) **Row-Level Security** en PostgreSQL.
* **CORS** restringido a dominios institucionales; **rate limiting** por IP y por usuario.

---

## 8. AUDITORÍA

* Toda acción crítica registra `audit_logs` con diff `old_values` / `new_values`.
* **Tabla particionada por mes** (PostgreSQL `PARTITION BY RANGE (created_at)`) — alto volumen.
* **Retención**: 7 años (cumplimiento MinEduc para datos académicos).
* **Exportación** firmada en CSV/PDF por institución y rango de fechas.
* **Eventos auditados obligatorios**: login/logout, cambio de rol, edición de calificación cerrada, anulación de pago, publicación de reglamento, impersonación.

---

## 9. MULTI-INSTITUCIÓN PARA DOCENTES

Flujo de invitación + aceptación cuando un docente debe operar en más de una institución:

```
Institución B (ADMIN) → genera invitación → email al docente
   → docente acepta (con su user existente o crea uno)
   → se crea fila en institution_user (is_primary=false)
   → docente puede cambiar de contexto (selector de institución)
```

* Reglas: el `current_institution_id` se guarda en sesión; toda query usa ese contexto.
* Una sesión = una institución activa. Cambiar de institución cierra sesión y abre otra.

---

## 10. COMUNICACIONES

* **Plantillas** parametrizadas con variables (`{{student.name}}`, `{{invoice.balance}}`).
* **Canales soportados**: Email (SMTP/Mailgun/SES), SMS (Twilio), Push (OneSignal/FCM), **WhatsApp Cloud API** (muy usado en Ecuador).
* Cada institución configura sus credenciales (cifradas en BD).
* **Eventos del sistema** que disparan notificaciones (mínimo): matrícula creada, calificación publicada, inasistencia, justificación aprobada/rechazada, factura emitida/vencida, circular institucional.
* **Preferencias por usuario** (`notification_preferences`) y **horario silencioso**.

---

## 11. PLAN SAAS / FEATURE FLAGS

* Cada institución contrata un `subscription_plan`.
* Cuotas validadas: `max_students`, `max_storage_mb`, `max_users`.
* `feature_flags` permite activar/desactivar módulos:
  * `module.planning.full` (PCA/PUD completos vs simplificado)
  * `module.financial`
  * `module.whatsapp`
  * `module.biometric`
  * `module.api_public`
* Eventos de cuota excedida → notificación al ADMIN + bloqueo suave.

---

## 12. INTEGRACIONES Y FUNCIONES INSPIRADAS EN OTROS SISTEMAS

> Brechas detectadas vs **Runachay, Educar Ecuador, Phidias, PowerSchool, ClassDojo, Alexia** — incorporadas aquí porque son transversales:

| Función | Origen / Referencia | Cubierta por |
|---|---|---|
| **Multi-sede / campus** | Runachay, Phidias | `campuses` |
| **Calendario académico oficial** con feriados/eventos | Educar Ecuador | `events` |
| **Horarios marco (bell schedule)** | PowerSchool | `bell_schedules` |
| **Comunicados masivos / circulares** | Runachay, ClassDojo | `announcements` |
| **DECE como rol y módulo** | Obligatorio MinEduc | Rol + permisos `dece.*` |
| **Carnet/credencial digital con QR** | Phidias | Endpoint en `users` + servicio de generación |
| **Control de ingreso (QR / biométrico)** | Runachay, Alexia | Webhook → `attendances` (§12) |
| **Importación masiva Excel** | Todos | `import_jobs` |
| **Generación de certificados oficiales** (matrícula, conducta, promoción) | Runachay, Educar Ecuador | Servicio sobre `institution_branding` (plantillas) |
| **Validación de cédula DINARDAP/SRI** | Sistemas EC | Job opcional al crear `user_profiles` |
| **API pública + Webhooks** | Phidias, PowerSchool | `api_tokens`, `webhooks` |
| **Soporte / impersonación** | SaaS estándar | `impersonation_logs`, `support_tickets` |
| **Plan SaaS / feature flags** | SaaS estándar | `subscription_plans`, `feature_flags` |
| **WhatsApp como canal oficial** | Runachay (LATAM) | Provider en `notification_channels` |
| **Bandeja unificada de notificaciones** | ClassDojo | `notifications` + `notification_preferences` |
| **Bitácora de cambios en calificaciones** | PowerSchool | `audit_logs` con eventos académicos |
| **Multi-idioma (es-EC, qu, en)** | Educar Ecuador | `users.locale` + `institutions.locale` |
| **Facturación electrónica SRI** | LATAM EC | Integración desde §04 vía `webhooks` |

---

## 13. ENDPOINTS CLAVE (referencia)

```
# Instituciones (SUPER-ADMIN)
POST   /api/v1/admin/institutions
PATCH  /api/v1/admin/institutions/{id}/suspend
POST   /api/v1/admin/impersonate

# Wizard (ADMIN)
GET    /api/v1/setup/status
POST   /api/v1/setup/{step}
POST   /api/v1/setup/activate

# Usuarios y roles
POST   /api/v1/users
POST   /api/v1/users/{id}/roles
POST   /api/v1/users/{id}/invite
POST   /api/v1/teachers/multi-institution/invite

# Comunicaciones
POST   /api/v1/announcements
POST   /api/v1/notifications/test

# Auditoría
GET    /api/v1/audit?from=&to=&user=
GET    /api/v1/audit/export.csv

# Configuración
GET    /api/v1/settings/{key}
PUT    /api/v1/settings/{key}

# Calendario
GET    /api/v1/calendar?year=
POST   /api/v1/events

# Imports
POST   /api/v1/imports/{type}     (multipart Excel)
GET    /api/v1/imports/{id}
```

---

## 14. REGLAS DE NEGOCIO

* `ADMIN` solo opera sobre **su** `institution_id`.
* `SUPER_ADMIN` no pertenece a ninguna institución (FK NULL).
* No puede existir una institución sin al menos **un `ADMIN` activo**.
* No se puede **eliminar** un usuario que tenga calificaciones, pagos o asistencia registrada → soft-delete con `deleted_reason`.
* Los `roles` con `is_system = true` no son editables por el ADMIN.
* La **impersonación** requiere motivo escrito y emite notificación al ADMIN del tenant.
* Cambios en `institution_settings` críticos (escalas, reglamento, plan) se versionan y registran en auditoría.
* El cambio de plan SaaS no puede dejar a la institución por encima de las cuotas → migración asistida.

---

## 15. SEEDERS Y EVENTOS

* `RolesAndPermissionsSeeder` (global): siembra catálogo central de §5.
* `SubscriptionPlansSeeder` (global).
* `FeatureFlagsSeeder` (global).
* `NotificationTemplatesSeeder` (global, traducibles).
* Eventos:
  * `InstitutionCreated` → encadena seeders del wizard.
  * `InstitutionReady` → habilita acceso público al tenant.
  * `UserInvited`, `RoleAssigned`, `Impersonated`, `WizardStepCompleted`.

---

## 16. IMPACTO SOBRE MÓDULOS EXISTENTES

| Módulo | Impacto | Acción |
|---|---|---|
| **00 Core** | Reconfirma scope multi-tenant; agrega RLS opcional y particionado de `audit_logs` | Migración de partición |
| **02 Académico** | `students` y `teachers` ahora ligan a `user_profiles` (no duplican datos personales) | Migración de campos personales a `user_profiles` |
| **§11 Evaluación** | Wizard paso 7 dispara `SeedDefaultEvaluationSettings` | Verificar idempotencia del seeder |
| **§12 Asistencias** | Wizard pasos 8 y 9; reglamento publicado obligatoriamente | Bloquear apertura de período sin reglamento v1 |
| **03 Planeación** | Wizard paso 6 crea PCI base en estado `draft` | Notificar a `JUNTA_ACADEMICA` para aprobación |
| **04 Financiero** | Wizard paso 10; rol `CASHIER` y permisos centralizados aquí | — |
| **05 Familiar** | Rol `GUARDIAN`, plantillas de notificación, canal WhatsApp | Configurar `notification_channels` por defecto |

---

## 17. NOTAS

Este módulo es la **columna vertebral** del SaaS. Cualquier cambio aquí (roles, permisos, settings) se propaga a todos los módulos. Toda nueva funcionalidad transversal (auditoría, comunicaciones, plan SaaS, integraciones) debe documentarse y centralizarse en este archivo.
