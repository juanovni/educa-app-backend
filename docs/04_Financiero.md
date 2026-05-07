# 04_FINANCIERO

> Gestión económica del SaaS educativo: conceptos de cobro, facturación electrónica SRI, pagos, mora, convenios de pago, becas/descuentos, reportes tributarios y restricciones financieras permitidas por normativa educativa.

---

## 1. OBJETIVO

* Administrar valores de matrícula, pensiones, servicios, descuentos, becas y pagos por institución.
* Emitir comprobantes electrónicos válidos ante el SRI.
* Gestionar cartera vencida sin vulnerar el derecho del estudiante a asistir a clases o rendir evaluaciones.
* Proveer información financiera al portal familiar y reportes tributarios para representantes.

---

## 2. MULTI-TENANT

* Todos los registros financieros incluyen `institution_id`.
* Toda consulta financiera se filtra por la institución activa.
* Los secuenciales tributarios, establecimientos, puntos de emisión y certificados SRI son por institución.
* Pagos, facturas, notas de crédito, retenciones y convenios se auditan por tenant.

---

## 3. MODELO DE DATOS

| Tabla | Campos clave | Notas |
|---|---|---|
| `fee_concepts` | `id`, `institution_id`, `code`, `name`, `type` (`enrollment`/`tuition`/`service`/`transport`/`other`), `default_amount`, `tax_rate`, `is_recurring`, `is_active` | Catálogo de rubros. |
| `invoices` | `id`, `institution_id`, `student_id`, `guardian_id`, `period_id`, `sri_access_key NULL`, `number`, `issue_date`, `subtotal`, `tax_total`, `total`, `balance`, `status` (`draft`/`issued`/`authorized`/`rejected`/`void`/`paid`/`overdue`), `due_date` | Factura académica/servicios. |
| `invoice_items` | `id`, `invoice_id`, `fee_concept_id`, `description`, `quantity`, `unit_price`, `discount`, `tax_rate`, `total` | Detalle de factura. |
| `payments` | `id`, `institution_id`, `guardian_id`, `paid_at`, `amount`, `method` (`cash`/`transfer`/`card`/`gateway`), `reference`, `received_by`, `status` | Transacción de pago. |
| `payment_allocations` | `id`, `payment_id`, `invoice_id`, `amount` | Aplicación de pagos a facturas. |
| `credit_notes` | `id`, `institution_id`, `invoice_id`, `sri_access_key NULL`, `number`, `reason`, `subtotal`, `tax_total`, `total`, `status`, `issued_at`, `authorized_at NULL` | Nota de crédito electrónica SRI. |
| `withholdings` | `id`, `institution_id`, `invoice_id`, `sri_access_key NULL`, `number`, `withholding_type`, `base_amount`, `percentage`, `amount`, `status`, `issued_at`, `authorized_at NULL` | Retenciones electrónicas cuando aplique. |
| `sri_electronic_documents` | `id`, `institution_id`, `document_type` (`invoice`/`credit_note`/`withholding`), `document_id`, `access_key`, `xml_path`, `signed_xml_path`, `authorization_number NULL`, `authorization_date NULL`, `status`, `last_error NULL` | Trazabilidad de envío/autorización SRI. |
| `payment_agreements` | `id`, `institution_id`, `guardian_id`, `student_id`, `total_amount`, `installments_count`, `status` (`draft`/`active`/`completed`/`defaulted`/`cancelled`), `signed_at NULL`, `approved_by`, `notes` | Convenios de pago para representantes en mora. |
| `payment_agreement_installments` | `id`, `agreement_id`, `installment_number`, `due_date`, `amount`, `paid_amount`, `status` (`pending`/`paid`/`overdue`/`waived`) | Cronograma del convenio. |
| `scholarships` | `id`, `institution_id`, `student_id`, `type`, `percentage`, `valid_from`, `valid_to`, `approved_by` | Becas/descuentos. |
| `personal_expense_reports` | `id`, `institution_id`, `guardian_id`, `tax_year`, `total_education_expense`, `generated_at`, `pdf_path`, `csv_path` | Anexo/reporte para gastos personales de educación. |

---

## 4. FACTURACIÓN ELECTRÓNICA SRI

* La emisión electrónica es obligatoria para:
  * Facturas.
  * Notas de crédito.
  * Retenciones, cuando aplique.
* Cada institución configura:
  * RUC, razón social, nombre comercial.
  * Establecimiento y punto de emisión.
  * Ambiente SRI (`pruebas`/`producción`).
  * Certificado de firma electrónica y clave protegida según §01.
* Flujo mínimo:
  1. Generar XML.
  2. Firmar electrónicamente.
  3. Enviar a recepción SRI.
  4. Consultar autorización.
  5. Guardar XML firmado, autorización y representación PDF.
  6. Notificar al representante.
* Todo documento rechazado por SRI queda en estado `rejected` con `last_error` y puede reintentarse con auditoría.

---

## 5. CONVENIOS DE PAGO

* Un representante en mora puede firmar un `payment_agreement`.
* El convenio define cuotas, fechas, monto total y responsable financiero.
* Las cuotas vencidas generan notificaciones automáticas, pero no bloquean clases ni evaluaciones.
* Un convenio activo puede suspender medidas de presión permitidas, como ocultar boletines parciales, según política institucional.
* Cada cambio de convenio se audita: creación, aprobación, refinanciación, incumplimiento y cancelación.

---

## 6. ANEXO DE GASTOS PERSONALES

* El sistema genera un reporte anual por representante financiero con los valores pagados por educación.
* El reporte toma como base facturas autorizadas y pagos aplicados dentro del año fiscal.
* Formatos mínimos: PDF para el representante y CSV/Excel para conciliación interna.
* El reporte no incluye datos sensibles del estudiante; sólo información tributaria, institución, representante, comprobantes y montos.

---

## 7. RESTRICCIONES LEGALES Y ACCESO ACADÉMICO

* **Prohibido bloquear por mora:**
  * Asistencia a clases.
  * Acceso a exámenes o evaluaciones.
  * Registro de calificaciones por parte del docente.
  * Atención académica regular del estudiante.
* **Permitido como medida administrativa:**
  * Restringir la visualización de boletines parciales o reportes descargables en el portal de padres.
  * Mostrar estado de cuenta y mensajes de regularización.
  * Solicitar firma de convenio de pago.
* La restricción de boletines no elimina ni altera calificaciones; sólo controla su visualización en portal familiar.
* Estudiantes con matrícula activa mantienen acceso académico aunque existan facturas vencidas.
* Cualquier política de restricción debe ser configurable por institución, visible en reglamento interno y auditada.

---

## 8. REGLAS DE NEGOCIO

* No se emiten cobros sin `enrollment` o relación financiera válida.
* Pagos siempre se registran dentro de una transacción DB.
* Un pago puede aplicarse a una o varias facturas mediante `payment_allocations`.
* No se puede anular una factura autorizada; se emite nota de crédito.
* Saldos vencidos cambian la factura a `overdue` y disparan notificaciones.
* Las becas/descuentos deben quedar aprobadas antes de emitir la factura.
* La mora puede afectar visualización de boletines parciales en §05, pero no la operación académica de §02.

---

## 9. SEGURIDAD Y AUDITORÍA

* Transacciones DB obligatorias en emisión, cobro, aplicación de pagos, notas de crédito y convenios.
* Validación por tenant en todos los endpoints.
* Auditoría obligatoria para:
  * Emisión/anulación lógica de documentos.
  * Autorización/rechazo SRI.
  * Registro y reverso de pagos.
  * Creación y modificación de convenios.
  * Restricción o liberación de boletines en portal familiar.
* Archivos XML/PDF tributarios se almacenan en storage privado.

---

## 10. ENDPOINTS CLAVE

```
# Facturación
POST   /api/v1/finance/invoices
POST   /api/v1/finance/invoices/{id}/issue-sri
GET    /api/v1/finance/invoices/{id}/sri-status
POST   /api/v1/finance/invoices/{id}/credit-notes
POST   /api/v1/finance/invoices/{id}/withholdings

# Pagos
POST   /api/v1/finance/payments
POST   /api/v1/finance/payments/{id}/allocate
GET    /api/v1/finance/accounts-receivable

# Convenios
POST   /api/v1/finance/payment-agreements
PATCH  /api/v1/finance/payment-agreements/{id}/approve
POST   /api/v1/finance/payment-agreements/{id}/installments/{installment}/pay

# Portal familiar / reportes
GET    /api/v1/family/financial-state
GET    /api/v1/family/personal-expense-report/{year}
GET    /api/v1/family/report-cards/{id}/financial-visibility
```

---

## 11. INTEGRACIONES

| Módulo | Integración |
|---|---|
| `00 Core` | Multi-tenant, storage privado, auditoría y transacciones. |
| `01 Administrativo` | Roles `CASHIER`/`TREASURY`, firma electrónica, notificaciones, configuración SRI. |
| `02 Académico` | Matrícula activa genera cobros; mora no bloquea clases ni exámenes. |
| `05 Familiar` | Padres consultan deuda, pagos, convenios, facturas y reportes de gastos personales. |

---

## 12. EVENTOS

* `InvoiceCreated`, `InvoiceIssuedToSri`, `InvoiceAuthorizedBySri`, `InvoiceRejectedBySri`.
* `CreditNoteIssued`, `WithholdingIssued`.
* `PaymentRegistered`, `PaymentAllocated`.
* `PaymentAgreementCreated`, `PaymentAgreementApproved`, `PaymentAgreementDefaulted`.
* `FinancialReportCardVisibilityRestricted`, `FinancialReportCardVisibilityReleased`.
* `PersonalExpenseReportGenerated`.
