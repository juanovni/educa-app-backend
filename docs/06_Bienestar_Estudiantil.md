# 06 · Módulo Bienestar Estudiantil (DECE)

> Departamento de Consejería Estudiantil · Ficha médica · Ficha psicológica · Trabajo social · Seguimiento de casos.
> **Datos sensibles** bajo Ley Orgánica de Protección de Datos Personales (LOPDP, Ecuador) y normativa MinEduc / MSP.

---

## 1. Objetivo

Centralizar la información clínica y de bienestar del estudiante de forma **segura, auditada y con consentimiento explícito**, alineada al Código de Convivencia Institucional, a los protocolos del MinEduc para el DECE y a la normativa del Ministerio de Salud Pública (MSP) sobre fichas de salud escolar.

## 2. Alcance funcional

- Ficha médica del estudiante (1 : 1).
- Condiciones crónicas, alergias, medicación habitual.
- Atenciones puntuales en enfermería / botiquín escolar.
- Consentimientos firmados por el representante.
- Visibilidad de emergencia para el docente (sólo banderas críticas).
- Auditoría reforzada de acceso a la ficha.
- (Ampliable) ficha psicológica, trabajo social, seguimiento de casos DECE.

## 3. Principios de protección de datos

| Principio | Implementación |
|-----------|----------------|
| Minimización | Se almacena sólo lo clínicamente necesario |
| Consentimiento | `medical_consents` versionado y revocable |
| Cifrado | Cast `encrypted` Laravel + clave `APP_KEY` rotable + columnas TEXT |
| Acceso justificado | `medical_record_access_logs` registra **cada lectura** con motivo |
| Mínimo privilegio | Permisos `wellbeing.medical.*` separados; docente sólo ve banderas de emergencia |
| Trazabilidad | Hereda `audit_logs` (§00) y suma log dedicado |
| Retención | Job de anonimización/purga al egresar (configurable por institución) |
| Exclusión | **No se exporta** a AMIE, boletines ni certificados |

## 4. Ubicación en la arquitectura

- **Módulo nuevo independiente**, no se mezcla con Académico ni Administrativo.
- Hereda multi-tenant del `00 Core` (`institution_id` en todas las tablas).
- Se relaciona con `students` (`02 Académico`) por FK.
- Roles consumidores: **DECE, NURSE (nuevo), RECTOR (lectura agregada), GUARDIAN (sólo su hijo), STUDENT (sólo lo suyo)**.

## 5. Roles y permisos

Añadir al catálogo de `01 Administrativo §5`:

| Rol | Permisos clave |
|-----|----------------|
| `DECE` | `wellbeing.medical.view`, `wellbeing.medical.edit`, `wellbeing.psychology.*`, `wellbeing.case.*` |
| `NURSE` | `wellbeing.medical.view`, `wellbeing.medical.edit`, `wellbeing.attention.create` |
| `TEACHER` | `wellbeing.medical.emergency_view` (sólo flags `is_emergency_visible=true` de sus alumnos) |
| `GUARDIAN` | `wellbeing.medical.view_own_children` |
| `STUDENT` | `wellbeing.medical.view_self` |
| `RECTOR` / `INSPECTOR` | `wellbeing.medical.emergency_view` (todos los estudiantes del campus) |

## 6. Modelo de datos

### 6.1 `medical_records` — Ficha médica (1 : 1 con `students`)

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | BIGSERIAL PK | |
| `institution_id` | FK institutions | tenant |
| `student_id` | FK students UNIQUE | 1 : 1 |
| `blood_type` | VARCHAR(5) **encrypted** | A+, O−, AB+ … |
| `weight_kg` | NUMERIC(5,2) | Última medición |
| `height_cm` | NUMERIC(5,2) | Última medición |
| `bmi` | NUMERIC(5,2) GENERATED | Calculado |
| `last_checkup_at` | DATE | Último chequeo |
| `health_insurance_provider` | VARCHAR(120) **encrypted** | IESS, ISSFA, privado |
| `health_insurance_number` | VARCHAR(60) **encrypted** | |
| `family_doctor_name` | VARCHAR(180) **encrypted** | |
| `family_doctor_phone` | VARCHAR(30) **encrypted** | |
| `preferred_hospital` | VARCHAR(180) **encrypted** | Para emergencia |
| `vaccination_card_url` | TEXT | Documento privado (storage cifrado) |
| `vaccination_up_to_date` | BOOLEAN | |
| `disability_type` | VARCHAR(80) **encrypted** | Si aplica (ligado a `students.nee_*`) |
| `disability_percentage` | NUMERIC(5,2) | Carnet CONADIS |
| `disability_card_number` | VARCHAR(40) **encrypted** | CONADIS |
| `notes` | TEXT **encrypted** | Observaciones generales DECE/Enfermería |
| `consent_status` | ENUM (`pending`,`granted`,`revoked`) | Estado del consentimiento vigente |
| `created_by` / `updated_by` | FK users | |
| `created_at` / `updated_at` / `deleted_at` | TIMESTAMP | soft-delete |

Constraints:
- `UNIQUE (student_id)` ⇒ relación 1 : 1 estricta.
- `INDEX (institution_id, student_id)`.

### 6.2 `medical_conditions` — Condiciones crónicas

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | BIGSERIAL PK | |
| `institution_id` | FK | |
| `medical_record_id` | FK medical_records | |
| `name` | VARCHAR(180) **encrypted** | Asma, diabetes, epilepsia, etc. |
| `cie10_code` | VARCHAR(10) | Catálogo OMS opcional |
| `severity` | ENUM (`low`,`moderate`,`high`,`critical`) | |
| `diagnosed_at` | DATE | |
| `is_active` | BOOLEAN | |
| `is_emergency_visible` | BOOLEAN DEFAULT false | Visible al docente en panel de aula |
| `protocol` | TEXT **encrypted** | Qué hacer en crisis |
| `attached_doc_url` | TEXT | Diagnóstico médico (storage privado) |
| `created_at` / `updated_at` | TIMESTAMP | |

### 6.3 `medical_allergies` — Alergias

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | BIGSERIAL PK | |
| `medical_record_id` | FK | |
| `allergen` | VARCHAR(180) **encrypted** | Maní, polen, penicilina… |
| `type` | ENUM (`food`,`drug`,`environmental`,`insect`,`other`) | |
| `reaction` | TEXT **encrypted** | Urticaria, anafilaxia… |
| `severity` | ENUM (`low`,`moderate`,`high`,`anaphylactic`) | |
| `is_emergency_visible` | BOOLEAN DEFAULT true | Por defecto visible al docente |
| `treatment` | TEXT **encrypted** | Antihistamínico, EpiPen… |

### 6.4 `medical_medications` — Medicación habitual

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | BIGSERIAL PK | |
| `medical_record_id` | FK | |
| `name` | VARCHAR(180) **encrypted** | |
| `dose` | VARCHAR(60) **encrypted** | 5 mg, 10 ml |
| `frequency` | VARCHAR(120) **encrypted** | Cada 8 h |
| `route` | ENUM (`oral`,`topical`,`inhaled`,`injected`,`other`) | |
| `start_date` / `end_date` | DATE | |
| `prescribed_by` | VARCHAR(180) **encrypted** | Médico tratante |
| `must_take_at_school` | BOOLEAN | Requiere administración en jornada |
| `is_emergency_visible` | BOOLEAN DEFAULT false | (true si es de rescate, ej. inhalador) |

### 6.5 `medical_attentions` — Atenciones puntuales (enfermería)

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | BIGSERIAL PK | |
| `institution_id` | FK | |
| `medical_record_id` | FK | |
| `attended_at` | TIMESTAMP | |
| `reason` | VARCHAR(180) | Dolor de cabeza, golpe, fiebre… |
| `description` | TEXT **encrypted** | Detalle clínico |
| `treatment_given` | TEXT **encrypted** | Paracetamol 250 mg, hielo… |
| `referred_to_hospital` | BOOLEAN | |
| `referral_hospital_name` | VARCHAR(180) **encrypted** | |
| `attended_by_user_id` | FK users | NURSE/DECE |
| `guardian_notified_at` | TIMESTAMP NULL | |
| `guardian_notified_via` | ENUM (`call`,`whatsapp`,`email`,`sms`,`in_person`) | |
| `attached_doc_url` | TEXT | Parte médico, dirección hospitalaria |

### 6.6 `medical_consents` — Consentimientos del representante

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | BIGSERIAL PK | |
| `institution_id` | FK | |
| `medical_record_id` | FK | |
| `guardian_id` | FK guardians (`05`) | Quien firma |
| `purpose` | ENUM (`storage`,`emergency_treatment`,`medication_administration`,`data_share_with_msp`) | Finalidad |
| `granted_at` | TIMESTAMP | |
| `revoked_at` | TIMESTAMP NULL | |
| `signature_hash` | VARCHAR(128) | Firma digital / hash de aceptación |
| `ip_address` | INET | Para evidencia |
| `policy_version` | VARCHAR(20) | Versión de la política aceptada |

### 6.7 `medical_record_access_logs` — Auditoría reforzada de acceso

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | BIGSERIAL PK | particionada por mes |
| `institution_id` | FK | |
| `medical_record_id` | FK | |
| `accessed_by_user_id` | FK users | |
| `accessed_at` | TIMESTAMP | |
| `access_type` | ENUM (`view_full`,`view_emergency`,`edit`,`export`) | |
| `reason` | VARCHAR(255) | Motivo (obligatorio en `view_full`) |
| `ip_address` | INET | |
| `user_agent` | VARCHAR(255) | |

> **Regla**: cada `SELECT` desde el repositorio dispara un evento que escribe aquí. La capa Service expone `MedicalRecordService::accessFor($user, $student, $reason)` y nunca se consulta el modelo Eloquent directamente desde controladores.

### 6.8 `psychology_records` — Ficha psicológica (1 : 1 con `students`)

> Acceso restringido: **sólo DECE psicólogo/a + RECTOR (lectura agregada)**. Nunca docentes.

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | BIGSERIAL PK | |
| `institution_id` | FK | |
| `student_id` | FK students UNIQUE | |
| `family_structure` | ENUM (`nuclear`,`single_parent`,`extended`,`reconstituted`,`institutional`,`other`) | |
| `lives_with` | VARCHAR(180) **encrypted** | Madre, padre, abuelos… |
| `parents_status` | ENUM (`together`,`separated`,`divorced`,`widowed`,`unknown`) | |
| `siblings_count` | SMALLINT | |
| `birth_order` | SMALLINT | Lugar entre hermanos |
| `previous_psychological_treatment` | BOOLEAN | |
| `previous_diagnosis` | TEXT **encrypted** | TDAH, TEA, ansiedad… |
| `current_treatment` | TEXT **encrypted** | Si está en terapia externa |
| `external_psychologist_name` | VARCHAR(180) **encrypted** | |
| `external_psychologist_phone` | VARCHAR(30) **encrypted** | |
| `risk_factors` | JSONB **encrypted** | array: bullying, autolesión, ideación, consumo… |
| `protective_factors` | JSONB **encrypted** | redes de apoyo |
| `general_observations` | TEXT **encrypted** | |
| `created_by` / `updated_by` | FK users | DECE psicólogo/a |
| `created_at` / `updated_at` / `deleted_at` | TIMESTAMP | soft-delete |

### 6.9 `social_records` — Informe socioeconómico (Trabajo Social)

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | BIGSERIAL PK | |
| `student_id` | FK UNIQUE | |
| `housing_type` | ENUM (`own`,`rented`,`borrowed`,`mortgaged`,`shared`) | |
| `housing_services` | JSONB | agua, luz, internet, alcantarillado |
| `household_income_range` | ENUM (`<1_sbu`,`1_2_sbu`,`2_4_sbu`,`>4_sbu`) | SBU = Salario Básico Unificado |
| `household_members_count` | SMALLINT | |
| `economic_dependents_count` | SMALLINT | |
| `bono_desarrollo_humano` | BOOLEAN | Beneficiario MIES |
| `requires_scholarship` | BOOLEAN | Sugerencia para `04 Financiero` |
| `social_worker_observations` | TEXT **encrypted** | |
| `visit_completed_at` | DATE | Visita domiciliaria |

### 6.10 `dece_cases` — Casos DECE (seguimiento)

> Núcleo del trabajo del DECE: bullying, deserción, vulneración de derechos, embarazo adolescente, consumo, etc. Cada caso puede vincular varias áreas (médica, psicológica, social).

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | BIGSERIAL PK | |
| `institution_id` | FK | |
| `case_code` | VARCHAR(20) UNIQUE | Generado: `DECE-2026-00123` |
| `student_id` | FK students | |
| `category` | ENUM (`bullying`,`cyberbullying`,`school_dropout_risk`,`rights_violation`,`teen_pregnancy`,`substance_use`,`self_harm`,`suicidal_ideation`,`domestic_violence`,`sexual_abuse`,`academic_low_performance`,`other`) | |
| `severity` | ENUM (`low`,`moderate`,`high`,`critical`) | |
| `status` | ENUM (`open`,`in_progress`,`referred`,`closed`,`derived_external`) | |
| `opened_at` | TIMESTAMP | |
| `closed_at` | TIMESTAMP NULL | |
| `opened_by_user_id` | FK users | DECE/INSPECTOR/TEACHER |
| `assigned_to_user_id` | FK users | DECE responsable |
| `description` | TEXT **encrypted** | Hechos iniciales |
| `requires_legal_report` | BOOLEAN | Junta Cantonal / Fiscalía |
| `reported_to_authority_at` | TIMESTAMP NULL | |
| `authority_report_number` | VARCHAR(60) **encrypted** | |
| `confidentiality_level` | ENUM (`standard`,`high`,`maximum`) | |
| `created_at` / `updated_at` / `deleted_at` | TIMESTAMP | |

Constraints:
- `INDEX (institution_id, status)` para tablero DECE.
- `INDEX (student_id, opened_at)`.

### 6.11 `dece_case_followups` — Bitácora de intervenciones

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | BIGSERIAL PK | |
| `dece_case_id` | FK ON DELETE RESTRICT | |
| `intervention_at` | TIMESTAMP | |
| `intervention_type` | ENUM (`interview_student`,`interview_guardian`,`interview_teacher`,`home_visit`,`group_activity`,`external_referral`,`coordination_meeting`,`monitoring`) | |
| `participants` | JSONB **encrypted** | nombres / roles |
| `summary` | TEXT **encrypted** | qué se trabajó |
| `agreements` | TEXT **encrypted** | compromisos |
| `next_action_at` | TIMESTAMP NULL | recordatorio |
| `attached_doc_url` | TEXT | acta firmada |
| `created_by_user_id` | FK users | |
| `created_at` | TIMESTAMP | |

### 6.12 `dece_case_referrals` — Derivaciones a entidades externas

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | BIGSERIAL PK | |
| `dece_case_id` | FK | |
| `entity_type` | ENUM (`hospital`,`mies`,`junta_cantonal`,`fiscalia`,`policia`,`dinapen`,`ngo`,`private_psychologist`,`other`) | |
| `entity_name` | VARCHAR(180) | |
| `referred_at` | DATE | |
| `referral_document_url` | TEXT | oficio |
| `response_received_at` | DATE NULL | |
| `outcome` | TEXT **encrypted** | |

---

## 7. Reglas de negocio

1. **1 : 1 estricto**: cada estudiante tiene **una sola** `medical_record`. Se crea automáticamente al activar matrícula.
2. **Acceso sin consentimiento → bloqueado**: si `consent_status != 'granted'`, sólo se exponen flags de emergencia (alergias críticas, medicación de rescate) bajo justificación documentada.
3. **`is_emergency_visible`** es lo único que el docente ve. Implementado vía Policy + Resource separado (`MedicalEmergencyResource`).
4. **Notificación obligatoria** al representante en cada `medical_attention` (Job asíncrono, multicanal §01).
5. **Auditoría no opcional**: todo `view_full` exige `reason` no vacío; sin razón ⇒ 422.
6. **Egreso del estudiante**: tras N meses configurables (default 24), Job anonimiza la ficha (hash de PII) o la purga según política institucional.
7. **No exportar**: la ficha médica nunca aparece en boletines, certificados, AMIE ni endpoints públicos con QR.
8. **Cifrado**: campos marcados **encrypted** usan `protected $casts = ['campo' => 'encrypted']`. Backup de DB exige clave separada.

---

## 8. Endpoints (resumen)

```
# Ficha médica
GET    /api/students/{id}/medical-record         → DECE/NURSE/GUARDIAN/STUDENT
PUT    /api/students/{id}/medical-record         → DECE/NURSE
GET    /api/students/{id}/medical-record/emergency → TEACHER/INSPECTOR (sólo flags)
POST   /api/students/{id}/medical-attentions     → NURSE/DECE
POST   /api/medical-records/{id}/consents        → GUARDIAN
DELETE /api/medical-records/{id}/consents/{cid}  → GUARDIAN (revoca)
GET    /api/medical-records/{id}/access-logs     → RECTOR (auditoría)

# Ficha psicológica / social
GET    /api/students/{id}/psychology-record      → DECE psicólogo/a
PUT    /api/students/{id}/psychology-record      → DECE psicólogo/a
GET    /api/students/{id}/social-record          → DECE trabajador/a social
PUT    /api/students/{id}/social-record          → DECE trabajador/a social

# Casos DECE
GET    /api/dece/cases                           → DECE/RECTOR (filtrable por estado)
POST   /api/dece/cases                           → DECE/INSPECTOR/TEACHER (apertura)
GET    /api/dece/cases/{id}                      → asignado/a + RECTOR
PATCH  /api/dece/cases/{id}                      → DECE responsable
POST   /api/dece/cases/{id}/followups            → DECE responsable
POST   /api/dece/cases/{id}/referrals            → DECE responsable
POST   /api/dece/cases/{id}/close                → DECE responsable + visto bueno RECTOR si severity=critical
```

Todas pasan por `MedicalRecordPolicy` / `DeceCasePolicy` + `EnsureMedicalConsent` middleware.

---

## 9. Integraciones con otros módulos

| Módulo | Integración |
|--------|-------------|
| `00 Core` | `institution_id`, sesión única, audit_logs base |
| `01 Administrativo` | Roles DECE/NURSE; notificaciones a representante; calendario para chequeos |
| `02 Académico` | FK `student_id`; alimenta panel docente con flags de emergencia; se enlaza con `students.nee_*` para discapacidad |
| `03 Planeación` | Adaptaciones curriculares pueden derivar de ficha médica/psicológica (NEE) |
| `05 Familiar` | Representante firma consentimientos, recibe notificaciones, ve la ficha de su hijo |

---

## 10. Eventos del dominio

- `MedicalRecordCreated`, `MedicalRecordUpdated`
- `MedicalAttentionRegistered` → dispara `NotifyGuardianAttention`
- `MedicalConsentGranted`, `MedicalConsentRevoked`
- `MedicalRecordAccessed` (siempre)

## 11. Seeders

- Catálogo CIE-10 (subset escolar) opcional.
- Tipos sanguíneos, vías de administración, severidades.

## 12. Impacto sobre módulos existentes

| Cambio | Lugar |
|--------|-------|
| Nuevos roles `NURSE`, permisos `wellbeing.*` | `01 Administrativo §5` |
| Nuevo canal `notification_templates`: `medical_attention_notice` | `01` |
| Sección "Banderas de salud" en panel de docente del aula | `02 Académico §5` |
| Bandera `consent_required` en wizard paso 9 (reglamento) | `01 §6` |
| Política de retención y purga | `00 Core §10` (jobs de mantenimiento) |

---

## 13. Notas legales

- LOPDP Ecuador (Reg. Of. Sup. 459, 2021): los datos de salud son **categoría especial** ⇒ requieren consentimiento explícito y finalidad determinada.
- MinEduc — Modelo de Funcionamiento de los DECE.
- MSP — Ficha de Salud Escolar.
- En backup y exportes, los campos cifrados deben permanecer cifrados (no descifrar en dumps SQL).
