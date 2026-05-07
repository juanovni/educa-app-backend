# 01_ADMINISTRATIVO

> Módulo central de **gobernanza, configuración y operación administrativa** del SaaS educativo. Implementa la **Identidad Única (SSO)** y el modelo de **Membresías Multi-Tenant**, además de roles, instituciones, políticas, comunicaciones, auditoría, firma electrónica y panel SUPER-ADMIN. Es el módulo del que **dependen todos los demás**.

---

## 1. OBJETIVO

* Administrar una **identidad centralizada y única** por persona (SSO).
* Gestionar **membresías y roles por institución**, permitiendo que un usuario opere en múltiples contextos.
* Gestionar el ciclo de vida de cada institución (alta, configuración, suspensión, cierre).
* Centralizar políticas transversales: seguridad, comunicaciones, auditoría, branding, firma electrónica, cumplimiento LOPDP y plan SaaS.
* Proveer el **wizard de configuración inicial** que orquesta los seeders de los demás módulos.

---

## 2. ALCANCE

### 2.1 Arquitectura de identidad (SSO + Tenant Switcher)

El sistema separa la **Identidad** (quién eres) de la **Membresía** (qué haces y dónde).

1. **Login centralizado (SSO):** el usuario se autentica una sola vez contra la tabla global `users` usando su cédula, pasaporte, documento equivalente o email.
2. **Descubrimiento de contexto:** el sistema revisa `memberships` para conocer a qué instituciones activas pertenece el usuario y con qué rol opera en cada una.
3. **Selector de institución (Tenant Switcher):** si el usuario tiene más de una membresía activa, el sistema presenta un selector. La sesión activa siempre queda ligada a un único `institution_id`.
4. **Contexto PostgreSQL:** cada petición autenticada debe setear `app.current_institution_id` para que RLS aplique el aislamiento de tenant.

> `user.manage` significa gestionar membresías, invitaciones, estados locales y roles por institución; no crear usuarios duplicados por tenant.

| ✅ Pertenece al Administrativo | ❌ NO pertenece (otros módulos) |
|---|---|
| Identidades, membresías, roles, permisos | Calificaciones, asistencia (Académico §02 / §11 / §12) |
| Instituciones, sedes, branding | Planificación PCI/PCA/PUD (Planeación §03) |
| Wizard inicial y seeders orquestados | Cobranza (Financiero §04) |
| Auditoría, sesiones, MFA, tokens | Portal de padres (Familiar §05) |
| Comunicaciones (plantillas, canales) | — |
| Firma electrónica institucional y validación PKI | — |
| Plantillas de consentimiento y DPO institucional | Consentimientos clínicos específicos (Bienestar §06) |
| Plan SaaS, feature flags, cuotas | — |
| Reglamento interno (publicación) | Reglas que aplican el reglamento (§12) |

---

## 3. MODELO DE DATOS

### 3.1 Tablas de identidad y gobernanza globales (sin `institution_id`)

| Tabla | Campos clave | Notas |
|---|---|---|
| `users` | `id UUID`, `document_type` (`CI`/`PASS`/`REFUGEE_ID`/`RUC`/`OTHER`), `document_country CHAR(2)`, `document_number_encrypted`, `document_number_hash`, `email UNIQUE`, `password`, `full_name`, `phone_number`, `global_status`, `mfa_secret`, `last_login_at`, `timestamps`, `deleted_at` | Corazón del SSO. No tiene `institution_id`. Unicidad recomendada: `(document_type, document_country, document_number_hash)`. |
| `institutions` | `id UUID`, `name`, `slug UNIQUE`, `ruc UNIQUE`, `legal_name`, `regime` (`sierra`/`costa`), `country`, `timezone`, `locale`, `currency`, `status`, `settings JSONB`, `is_active`, `suspended_at`, `deleted_at`, `deleted_reason` | Tenant raíz. Soft-delete con motivo (retención legal MinEduc). Certificados SRI/firma viven en tablas seguras, no como BLOB público. |
| `memberships` | `id UUID`, `user_id`, `institution_id`, `role_id NULL`, `campus_id NULL`, `is_current`, `local_status`, `joined_at`, `left_at NULL`, `invited_by NULL` | Conecta una identidad global con una institución y rol operativo. Es el motor del Tenant Switcher. Reemplaza `institution_user`. |
| `subscription_plans` (SaaS) | `id`, `code`, `name`, `monthly_price`, `max_students`, `max_storage_mb`, `features JSONB` | Catálogo global de planes. |
| `feature_flags` | `id`, `code`, `name`, `description`, `default_enabled` | Catálogo global de funcionalidades. |

### 3.2 Tablas por tenant (todas con `institution_id`)

| Tabla | Campos clave | Notas |
|---|---|---|
| `institution_settings` | `id`, `institution_id`, `key`, `value JSONB`, `version INT`, `updated_by` | Configuración versionada (branding, políticas, preferencias). UNIQUE `(institution_id, key)`. |
| `institution_branding` | `id`, `institution_id`, `logo_url`, `favicon_url`, `primary_color`, `secondary_color`, `email_header_html`, `report_footer_html`, `custom_domain` | Identidad visual y plantillas de reportes. |
| `campuses` (sedes) | `id`, `institution_id`, `name`, `address`, `phone`, `is_main`, `is_active` | Soporta instituciones con múltiples sedes (matriz/sucursal). |
| `student_profiles` | `id`, `user_id`, `institution_id`, `enrollment_code`, `entry_date`, `nee_flag`, `status`, `deleted_at` | Perfil del estudiante en una institución. Un usuario puede tener perfil estudiantil activo en una sola institución a la vez, salvo histórico. |
| `teacher_profiles` | `id`, `user_id`, `institution_id`, `professional_title`, `specialty_codes JSONB`, `hire_date`, `contract_type`, `is_active` | Perfil docente por institución. Un usuario puede tener perfiles docentes en N instituciones. |
| `guardian_profiles` | `id`, `user_id`, `institution_id`, `relationship_default`, `is_active` | Perfil de representante por institución. |
| `guardian_student` | `guardian_profile_id`, `student_profile_id`, `institution_id`, `relationship`, `is_primary`, `can_pickup`, `financial_responsible` | Relación padre-hijo dentro de una institución. |
| `roles` (Spatie) | `id`, `name`, `guard_name`, `institution_id`, `is_system BOOLEAN` | Roles específicos de cada institución; roles globales se reservan para operación SaaS. |
| `permissions` (Spatie) | `id`, `name`, `guard_name`, `module`, `description` | Catálogo central (ver §5). |
| `model_has_roles` / `model_has_permissions` | estándar Spatie + `institution_id`, `membership_id` | Vincula `memberships.id` con roles/permisos por tenant. |
| `sessions` | estándar Laravel + `user_id`, `membership_id`, `institution_id`, `device`, `ip` | Sesión única por rol sensible; siempre ligada a institución activa. |
| `api_tokens` (Sanctum extendido) | `id`, `user_id`, `name`, `abilities JSONB`, `last_used_at`, `expires_at`, `revoked_at` | Para integraciones e API pública. |
| `password_reset_tokens` | estándar Laravel + `requested_ip` | |
| `audit_logs` | `id`, `institution_id NULL`, `user_id`, `action`, `event_type` (`read`/`create`/`update`/`delete`/`export`/`sign`), `sensitivity` (`normal`/`sensitive`/`special_category`), `auditable_type`, `auditable_id`, `old_values JSONB`, `new_values JSONB`, `metadata JSONB`, `ip`, `user_agent`, `created_at` | **Particionada por mes**. Índices `(institution_id, created_at)`, `(event_type, sensitivity)`. Log inmutable. |
| `impersonation_logs` | `id`, `super_admin_id`, `target_user_id`, `institution_id`, `reason`, `started_at`, `ended_at`, `ip` | Auditoría obligatoria de soporte. |
| `data_protection_officers` | `id`, `institution_id`, `user_id NULL`, `name`, `email`, `phone`, `appointed_at`, `ended_at NULL`, `appointment_doc_path NULL`, `is_active` | Delegado de Protección de Datos (DPO) por institución. |
| `consent_templates` | `id`, `institution_id NULL`, `code`, `name`, `purpose`, `body_html`, `version`, `requires_guardian BOOLEAN`, `is_active`, `published_at`, `created_by` | Plantillas globales o por institución para consentimiento informado LOPDP. |
| `consent_records` | `id`, `institution_id`, `template_id`, `subject_user_id NULL`, `guardian_id NULL`, `student_id NULL`, `status` (`accepted`/`rejected`/`revoked`), `accepted_at NULL`, `revoked_at NULL`, `ip`, `user_agent`, `evidence JSONB` | Historial de aceptación/rechazo/revocatoria digital. |
| `electronic_signature_certificates` | `id`, `institution_id`, `user_id`, `certificate_alias`, `encrypted_p12_path`, `issuer`, `serial_number`, `valid_from`, `valid_to`, `revoked_at NULL`, `last_validated_at NULL` | Certificados `.p12` cifrados para docentes y autoridades. |
| `document_signatures` | `id`, `institution_id`, `document_type`, `document_id`, `file_path`, `signed_file_path`, `signed_by`, `signature_standard` (`PAdES`), `signature_hash`, `signed_at`, `validation_status` | Firma electrónica de PDFs académicos/administrativos. |
| `signature_validation_logs` | `id`, `institution_id`, `document_signature_id`, `validated_by NULL`, `status`, `details JSONB`, `validated_at` | Trazabilidad de validaciones de firmas. |
| `notification_templates` | `id`, `institution_id NULL`, `code`, `channel` (`email`/`sms`/`push`/`whatsapp`), `subject`, `body`, `variables JSONB`, `locale`, `is_active` | Plantillas globales y por tenant. |
| `notification_channels` | `id`, `institution_id`, `provider` (`smtp`/`mailgun`/`twilio`/`onesignal`/`whatsapp_cloud`), `config JSONB (cifrado)`, `is_active` | Configuración del proveedor por institución. |
| `notifications` (cola) | estándar Laravel + `institution_id`, `priority`, `read_at` | Bandeja unificada. |
| `notification_preferences` | `id`, `user_id`, `event_code`, `channels JSONB`, `quiet_hours JSONB` | Preferencias por usuario. |
| `announcements` (circulares) | `id`, `institution_id`, `audience` (`all`/`teachers`/`students`/`guardians`/`grade`/`course`), `target_id NULL`, `title`, `body_html`, `published_at`, `expires_at`, `published_by` | Comunicados masivos. |
| `events` (calendario) | `id`, `institution_id`, `campus_id NULL`, `title`, `type` (`holiday`/`institutional`/`pedagogical`/`evaluation_window`/`closure`), `start_at`, `end_at`, `is_school_day BOOLEAN` | Calendario académico oficial. |
| `bell_schedules` (horarios marco) | `id`, `institution_id`, `level_id NULL`, `name`, `periods JSONB` | Bloque horario tipo (Inicial vs EGB vs BGU). |
| `institution_subscriptions` | `id`, `institution_id`, `plan_id`, `status`, `started_at`, `ends_at`, `trial_ends_at`, `usage JSONB` | Suscripción vigente del tenant. |
| `institution_features` | `id`, `institution_id`, `feature_code`, `is_enabled`, `config JSONB` | Activación por institución. |
| `webhooks` | `id`, `institution_id`, `event`, `url`, `secret`, `is_active`, `last_triggered_at` | Integraciones outbound. |
| `import_jobs` | `id`, `institution_id`, `type`, `file_path`, `status`, `summary JSONB`, `errors JSONB`, `created_by` | Cargas masivas (estudiantes, docentes, calificaciones). |
| `support_tickets` | `id`, `institution_id`, `user_id`, `subject`, `status`, `priority`, `category`, `last_reply_at` | Soporte interno SaaS. |

### 3.3 Tablas referenciadas (definidas en otros módulos)

| Tabla | Definida en | Relación |
|---|---|---|
| `student_profiles` / `students` | §02 Académico | `student_profiles.user_id → users.id`; nombre final a normalizar durante migración |
| `teacher_profiles` / `teachers` | §02 Académico | `teacher_profiles.user_id → users.id`; nombre final a normalizar durante migración |
| `guardian_profiles` / `guardians` | §05 Familiar | `guardian_profiles.user_id → users.id`; nombre final a normalizar durante migración |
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
`institution.manage`, `user.manage`, `role.assign`, `audit.read`, `audit.export`, `regulation.publish`, `branding.edit`, `notification.send`, `feature.toggle`, `support.impersonate`, `lopdp.manage`, `dpo.manage`, `consent_template.manage`, `signature_certificate.manage`, `document.sign`, `signature.validate`.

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
* **Defensa en profundidad:** Global Scope + **Row-Level Security** obligatorio en PostgreSQL para tablas tenant.
* **Contexto tenant obligatorio:** cada petición autenticada debe resolver `membership_id` e `institution_id`; si el usuario tiene varias membresías y no hay contexto, se redirige al Tenant Switcher.
* El middleware de contexto setea `SET app.current_institution_id = '<uuid>';` antes de ejecutar queries tenant-scoped.
* **CORS** restringido a dominios institucionales; **rate limiting** por IP y por usuario.

---

## 8. AUDITORÍA

* Toda acción crítica registra `audit_logs` con diff `old_values` / `new_values`.
* **Auditoría forense de lecturas (read-logging):** además de CUD, se registran lecturas de datos sensibles o de categoría especial.
* Cada visualización, descarga o exportación de ficha médica, psicológica, DECE, evidencia disciplinaria o documento privado dispara un evento `event_type = read` o `export`.
* Los eventos de lectura deben guardar finalidad/motivo en `metadata`, IP, user agent, usuario, institución activa y recurso consultado.
* **Log inmutable:** `audit_logs` no puede ser editado ni borrado por ADMIN, RECTOR, SUPPORT ni usuarios tenant.
* Solo SUPER_ADMIN puede ejecutar procesos de purga, y únicamente tras cumplir el período de retención legal.
* **Tabla particionada por mes** (PostgreSQL `PARTITION BY RANGE (created_at)`) — alto volumen.
* **Retención**: 7 años (cumplimiento MinEduc para datos académicos).
* **Exportación** firmada en CSV/PDF por institución y rango de fechas.
* **Eventos auditados obligatorios**: login/logout, cambio de rol, edición de calificación cerrada, lectura de datos sensibles, descarga de documentos privados, anulación de pago, publicación de reglamento, aceptación/revocatoria de consentimiento, firma electrónica, validación de firma e impersonación.

---

## 8.1 FIRMA ELECTRÓNICA Y VALIDACIÓN PKI

* El sistema soporta certificados digitales de docentes y autoridades mediante archivos `.p12`.
* Los `.p12` se almacenan cifrados en storage privado y nunca se sirven por URL pública.
* La contraseña del certificado no se guarda en texto plano; debe manejarse mediante KMS, vault o mecanismo equivalente.
* Se usará firma electrónica sobre PDF con estándar **PAdES**.
* Documentos objetivo mínimos:
  * Actas de grado.
  * Promociones.
  * Certificados de matrícula, conducta, promoción y graduación.
  * Reportes institucionales que requieran firma de rector/secretaría/docente.
* El sistema debe soportar firma masiva por lote, con job asincrónico y auditoría por documento.
* Cada firma genera `document_signatures` y evento `audit_logs.event_type = sign`.
* La validación de firmas debe registrar estado, certificado, hash, fecha y resultado técnico en `signature_validation_logs`.

---

## 8.2 GESTIÓN LEGAL LOPDP

* **Repositorio de consentimientos:** `consent_templates` centraliza plantillas versionadas para finalidades como salud, DECE, uso de imagen, comunicaciones, documentos académicos y transferencia de datos.
* Los padres o representantes pueden aceptar, rechazar o revocar digitalmente cada consentimiento aplicable.
* Cada decisión genera `consent_records` y evento de auditoría.
* Las plantillas globales pueden ser clonadas por institución, pero la versión aceptada debe quedar congelada para trazabilidad.
* **DPO institucional:** cada institución debe poder registrar su Delegado de Protección de Datos en `data_protection_officers`.
* El DPO activo debe aparecer en reportes de cumplimiento, solicitudes de titulares y respuestas ante incidentes.
* Cambios en DPO, plantillas legales o políticas de privacidad requieren auditoría y versionado.

---

## 9. MULTI-INSTITUCIÓN PARA DOCENTES

Flujo de invitación + aceptación cuando una identidad debe operar en más de una institución:

```
Institución B (ADMIN) → genera invitación → email al docente
   → docente acepta (con su user existente o crea uno)
   → se crea fila en memberships (local_status=active)
   → se crea/activa teacher_profiles para Institución B si aplica
   → docente puede cambiar de contexto (selector de institución)
```

* Reglas: el `current_institution_id` y `membership_id` se guardan en sesión; toda query usa ese contexto.
* Una sesión operativa = una institución activa. Cambiar de institución rota el contexto y actualiza `memberships.is_current`.
* Si un docente ya existe en `users`, no se crea otro usuario; sólo se agrega una nueva membresía y su perfil local.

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
| **Generación de certificados oficiales** (matrícula, conducta, promoción) | Runachay, Educar Ecuador | Servicio sobre `institution_branding` + firma PAdES |
| **Validación de documento DINARDAP/SRI** | Sistemas EC | Job opcional al crear/verificar `users` y perfiles tenant |
| **API pública + Webhooks** | Phidias, PowerSchool | `api_tokens`, `webhooks` |
| **Soporte / impersonación** | SaaS estándar | `impersonation_logs`, `support_tickets` |
| **Plan SaaS / feature flags** | SaaS estándar | `subscription_plans`, `feature_flags` |
| **WhatsApp como canal oficial** | Runachay (LATAM) | Provider en `notification_channels` |
| **Bandeja unificada de notificaciones** | ClassDojo | `notifications` + `notification_preferences` |
| **Bitácora de cambios y lecturas sensibles** | PowerSchool / LOPDP | `audit_logs` con CUD + read-logging forense |
| **Firma electrónica PKI** | Requerimiento legal/operativo EC | `.p12`, PAdES, validación de firma |
| **Repositorio legal LOPDP** | Cumplimiento LOPDP | `consent_templates`, `consent_records`, DPO |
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
GET    /api/v1/me/memberships
POST   /api/v1/context/switch
POST   /api/v1/memberships
PATCH  /api/v1/memberships/{id}/role
PATCH  /api/v1/memberships/{id}/status
POST   /api/v1/users/{id}/invite
POST   /api/v1/teachers/multi-institution/invite

# Comunicaciones
POST   /api/v1/announcements
POST   /api/v1/notifications/test

# Auditoría
GET    /api/v1/audit?from=&to=&user=
GET    /api/v1/audit/sensitive-reads?from=&to=&user=
GET    /api/v1/audit/export.csv

# Firma electrónica
POST   /api/v1/signature-certificates           (multipart .p12)
POST   /api/v1/documents/{type}/{id}/sign
POST   /api/v1/documents/sign/bulk
GET    /api/v1/document-signatures/{id}/validate

# LOPDP / Legal
GET    /api/v1/consent-templates
POST   /api/v1/consent-templates
POST   /api/v1/consents/{template}/accept
POST   /api/v1/consents/{template}/reject
POST   /api/v1/consents/{id}/revoke
GET    /api/v1/dpo
PUT    /api/v1/dpo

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
* No puede existir una institución sin al menos **una membresía `ADMIN` activa**.
* `users` no tiene `institution_id`; la pertenencia se resuelve siempre por `memberships`.
* La unicidad de identidad se define por email global y por documento normalizado. Para documentos extranjeros, la unicidad debe considerar `document_type`, `document_country` y `document_number_hash`.
* `document_number_encrypted` se usa para mostrar/verificar; `document_number_hash` se usa para búsquedas y unicidad sin exponer el número en claro.
* No se puede **eliminar** un usuario que tenga calificaciones, pagos o asistencia registrada → soft-delete con `deleted_reason`.
* Los `roles` con `is_system = true` no son editables por el ADMIN.
* La **impersonación** requiere motivo escrito y emite notificación al ADMIN del tenant.
* Cambios en `institution_settings` críticos (escalas, reglamento, plan) se versionan y registran en auditoría.
* El cambio de plan SaaS no puede dejar a la institución por encima de las cuotas → migración asistida.
* Toda lectura de datos sensibles debe registrar motivo/finalidad; si falta motivo, el acceso se bloquea salvo flujos de emergencia documentados.
* El ADMIN puede consultar auditoría de su institución, pero no editar ni eliminar `audit_logs`.
* La purga de auditoría solo se ejecuta por SUPER_ADMIN después de 7 años y debe dejar constancia del job ejecutado.
* Para firmar documentos, el usuario debe tener certificado `.p12` vigente, no revocado y asociado a la institución activa.
* La firma masiva debe ejecutarse en cola y generar resultado individual por documento.
* Ningún consentimiento rechazado o revocado puede tratarse como silencio positivo.
* El wizard de institución debe exigir DPO activo o justificación formal de pendiente antes de activar módulos que tratan datos sensibles.

---

## 15. SEEDERS Y EVENTOS

* `RolesAndPermissionsSeeder` (global): siembra catálogo central de §5.
* `SubscriptionPlansSeeder` (global).
* `FeatureFlagsSeeder` (global).
* `NotificationTemplatesSeeder` (global, traducibles).
* `ConsentTemplatesSeeder` (global): plantillas base LOPDP versionadas.
* Eventos:
  * `InstitutionCreated` → encadena seeders del wizard.
  * `InstitutionReady` → habilita acceso público al tenant.
  * `UserInvited`, `MembershipCreated`, `MembershipActivated`, `MembershipRoleChanged`, `TenantContextSwitched`, `Impersonated`, `WizardStepCompleted`.
  * `SensitiveDataRead`, `ConsentAccepted`, `ConsentRejected`, `ConsentRevoked`.
  * `DocumentSigned`, `BulkSignatureCompleted`, `SignatureValidated`.

---

## 16. IMPACTO SOBRE MÓDULOS EXISTENTES

| Módulo | Impacto | Acción |
|---|---|---|
| **00 Core** | Reconfirma scope multi-tenant; RLS obligatorio, particionado de `audit_logs` e inmutabilidad del log | Migración de partición + políticas RLS + restricciones de escritura |
| **00 Core** | Contexto tenant por sesión/middleware | Setear `app.current_institution_id` desde `memberships.institution_id` |
| **02 Académico** | `students` y `teachers` deben normalizarse a perfiles locales ligados a `users` y `institution_id` | Migrar hacia `student_profiles` / `teacher_profiles` o mantener nombres actuales con semántica de perfil tenant |
| **02 Académico** | Certificados, actas y promociones pueden requerir firma PAdES | Integrar `document_signatures` en generación de PDFs |
| **§11 Evaluación** | Wizard paso 7 dispara `SeedDefaultEvaluationSettings` | Verificar idempotencia del seeder |
| **§12 Asistencias** | Wizard pasos 8 y 9; reglamento publicado obligatoriamente | Bloquear apertura de período sin reglamento v1 |
| **03 Planeación** | Wizard paso 6 crea PCI base en estado `draft` | Notificar a `JUNTA_ACADEMICA` para aprobación |
| **04 Financiero** | Wizard paso 10; rol `CASHIER` y permisos centralizados aquí | — |
| **05 Familiar** | Rol `GUARDIAN`, plantillas de notificación, canal WhatsApp | Configurar `notification_channels` por defecto |
| **05 Familiar** | `guardians` debe normalizarse a perfil local por institución | Migrar hacia `guardian_profiles`; `guardian_student` relaciona perfiles, no identidades globales directas |
| **05 Familiar** | Padres aceptan/rechazan/revocan consentimientos digitales | Consumir `consent_templates` y generar `consent_records` |
| **06 Bienestar** | Toda visualización de ficha médica/psicológica requiere read-logging y consentimiento vigente | Emitir `SensitiveDataRead`; validar `consent_records` |

---

## 17. NOTAS

Este módulo es la **columna vertebral** del SaaS. Cualquier cambio aquí (roles, permisos, settings) se propaga a todos los módulos. Toda nueva funcionalidad transversal (auditoría, comunicaciones, plan SaaS, integraciones) debe documentarse y centralizarse en este archivo.

### 17.1 Acciones requeridas para implementación

1. **Migraciones**
   * `users` no debe tener `institution_id`.
   * Crear `memberships` con índices por `(user_id, institution_id)`, `(institution_id, role_id)` y `(user_id, is_current)`.
   * Refactorizar `students`, `teachers`, `guardians` hacia perfiles tenant (`student_profiles`, `teacher_profiles`, `guardian_profiles`) o mantener los nombres actuales sólo si semánticamente representan perfiles por institución.
   * Asegurar que todo perfil local tenga `user_id` e `institution_id`.

2. **Middleware de contexto**
   * Leer `institution_id`/`membership_id` desde sesión o header autorizado.
   * Validar que la membresía esté activa.
   * Setear `app.current_institution_id` en PostgreSQL para RLS.
   * Si no hay contexto y el usuario tiene múltiples membresías, responder con estado que fuerce Tenant Switcher.

3. **Registro e invitaciones**
   * Crear primero la identidad en `users`.
   * Crear después la primera fila en `memberships`.
   * Si un docente existente es invitado a otra institución, no duplicar `users`; crear nueva `membership` y `teacher_profile`.

### 17.2 Identificación documental

No conviene que `document_number` sea único por sí solo. En Ecuador hay estudiantes extranjeros con pasaporte, visa, documento de refugiado u otros identificadores que pueden colisionar entre países.

La unicidad recomendada es:

```sql
UNIQUE (document_type, document_country, document_number_hash)
```

`document_country` debe ser el país emisor del documento en formato ISO-3166 alpha-2. `document_number_hash` permite buscar y validar unicidad sin guardar el documento en claro; `document_number_encrypted` conserva el valor cifrado para verificaciones autorizadas.
