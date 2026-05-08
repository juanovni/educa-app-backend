# 05_FAMILIAR

> Ecosistema de representantes, comunicación bidireccional entre institución y familia, protección de datos de menores y obligaciones financieras ante el SRI.

---

## 1. OBJETIVO DEL MÓDULO

* Facilitar el seguimiento académico y disciplinario por parte de padres y representantes.
* Gestionar las figuras legales de Representante Legal y Responsable Económico según normativa SRI/MinEduc.
* Centralizar autorizaciones y consentimientos informados según LOPDP.
* Proveer un canal oficial de comunicación para circulares y notificaciones.

---

## 2. MODELO MULTI-TENANT Y SEGURIDAD

* **Aislamiento:** un padre solo accede a datos de estudiantes vinculados a su `guardian_profile_id` dentro de la institución activa.
* **Triple capa:**
  * **RLS:** filtrado por `institution_id`.
  * **Policies:** validación de que el `user_id` autenticado posee una relación activa en `guardian_student` con el `student_id` solicitado.
  * **Visibilidad limitada:** el Responsable Económico solo ve facturación; el Representante Legal solo ve lo académico si son personas distintas.

---

## 3. DIFERENCIACIÓN DE ROLES FAMILIARES (ECUADOR)

Según la LOEI y el Reglamento del SRI, el sistema debe permitir:

* **Representante Legal (Principal):** único autorizado para matricular, firmar actas, justificar faltas y recibir reportes oficiales.
* **Responsable Económico:** persona natural o jurídica a nombre de quien se emiten las facturas electrónicas.
* **Contactos de Emergencia / Recogida:** familiares autorizados para retirar al alumno o ser contactados, sin acceso a notas o facturación.

---

## 4. ESTRUCTURA DE DATOS (POSTGRESQL)

### 4.1 Tablas Core del Módulo

| Tabla | Campos clave | Notas |
|---|---|---|
| `guardian_profiles` | `id`, `user_id`, `institution_id`, `occupation`, `workplace`, `education_level` | Perfil del familiar en la institución. |
| `guardian_student` | `id`, `guardian_profile_id`, `student_id`, `relationship` (`Padre`, `Madre`, `Abuelo`, etc.), `is_legal_representative`, `is_financial_responsible`, `can_pickup`, `has_custody` | Tabla pivot crítica. Define permisos de acceso. |
| `financial_tax_data` | `id`, `guardian_profile_id`, `document_type` (`RUC`/`CI`/`Pass`), `document_number`, `business_name`, `address`, `email_sri`, `phone` | Datos para la generación de la factura electrónica XML SRI. |
| `student_authorizations` | `id`, `institution_id`, `student_id`, `guardian_id`, `auth_type` (`Uso de imagen`, `Salidas`, `Transporte`), `status` (`Granted`/`Revoked`), `signed_at`, `evidence_path` | Registro de consentimiento LOPDP. |
| `family_units` | `id`, `institution_id`, `name`, `notes` | Agrupador lógico para aplicar descuentos por hermanos en el Módulo Financiero. |

---

## 5. REGLAS DE NEGOCIO (CONTEXTO ECUADOR)

### 5.1 Académicas (LOEI)

* **Acceso a calificaciones:** el representante legal tiene derecho a ver las notas en tiempo real, parciales y quimestrales.
* **Justificaciones:** el portal familiar permitirá subir certificados médicos o evidencias en formato PDF/imagen. El sistema debe validar el tiempo límite de 48 horas según Reglamento §12.
* **Asistencia:** notificación automática por push/WhatsApp cuando el estudiante sea marcado como `Ausente` en la primera hora de clase.

### 5.2 Financieras (SRI)

* **Facturación:** si `is_financial_responsible` es `TRUE`, el usuario tendrá una pestaña financiera para descargar sus facturas electrónicas XML/RIDE.
* **Bloqueos:** según la ley, no se puede prohibir el acceso a clases ni a exámenes por falta de pago, pero el sistema puede restringir la visualización del Certificado de Promoción oficial en el portal hasta que esté al día.

### 5.3 Protección de Datos (LOPDP)

* **Privacidad sensible:** los padres no pueden ver bitácoras internas del DECE ni diagnósticos médicos detallados, solo el estado de seguimiento o recomendaciones generales dadas por el especialista.
* **Revocatoria:** el padre puede revocar el permiso de Uso de Imagen desde su portal, lo cual debe alertar inmediatamente al área de Comunicación de la institución.

---

## 6. FUNCIONALIDADES DEL PORTAL FAMILIAR

### 6.1 Dashboard

* Resumen de tareas pendientes para la semana según Módulo §03.
* Estado de asistencia del día.
* Próximos eventos del calendario institucional.

### 6.2 Gestión Académica

* **Boletines:** descarga de reportes parciales/quimestrales en PDF con firma electrónica del tutor o secretaria.
* **Agenda virtual:** visualización de observaciones de comportamiento, positivas y negativas.

### 6.3 Comunicación

* **Circulares:** recepción de comunicados masivos con confirmación de lectura obligatoria y audit logs.
* **Citas:** solicitud de reuniones con docentes/DECE según disponibilidad configurada.

---

## 7. ENDPOINTS CLAVE (API V1)

```http
# Perfil y Familia
GET    /api/v1/family/profile                   # Datos del representante y sus hijos
GET    /api/v1/family/students/{id}/academic    # Resumen académico del hijo
GET    /api/v1/family/students/{id}/attendance  # Historial de asistencia

# Trámites
POST   /api/v1/family/justifications            # Subir evidencia de inasistencia
POST   /api/v1/family/authorizations/{type}     # Aceptar/Rechazar consentimientos LOPDP

# Financiero
GET    /api/v1/family/invoices                  # Listado de facturas electrónicas
GET    /api/v1/family/payments/pending          # Valores adeudados (Pensiones/Matrícula)
POST   /api/v1/family/payments/checkout         # Integración con pasarela (Kushki/PlaceToPay)
```

---

## 8. SEEDERS Y CONFIGURACIÓN INICIAL

* **`RelationshipsSeeder`:** carga los tipos de parentesco comunes en Ecuador.
* **`AuthTemplatesSeeder`:** crea las plantillas legales de consentimiento de acuerdo con la LOPDP para que los padres las acepten digitalmente en su primer login.

---

## 9. IMPACTO EN OTROS MÓDULOS

* **Módulo 01 (Administrativo):** el login del familiar debe validar si tiene la membresía `GUARDIAN`.
* **Módulo 04 (Financiero):** al generar el archivo XML para el SRI, el sistema busca los datos en `financial_tax_data` vinculados al estudiante.
* **Módulo 03 (Planeación):** las tareas publicadas por el docente se reflejan instantáneamente en el Calendario Familiar.
