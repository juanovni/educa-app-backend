# 00_CORE_ARCHITECTURE

## 1. OBJETIVO DEL SISTEMA

Desarrollar un sistema académico integral tipo SaaS, multi-institución (multi-tenant), escalable y seguro, inspirado en plataformas como Runachay.

---

## 2. MODELO MULTI-TENANT

El sistema implementará un modelo **multi-tenant con base de datos compartida (Shared DB)**.

### Características:

* Todas las instituciones comparten la misma base de datos
* Cada registro estará asociado a:

  * `institution_id`
* Aislamiento lógico de datos garantizado

---

### Reglas clave:

* Un estudiante → pertenece a **una sola institución**
* Un docente → puede pertenecer a **múltiples instituciones**
* Cada institución:

  * Tiene su propio ADMIN
* Los datos siempre deben filtrarse por `institution_id`

---

### Implementación técnica:

#### Global Scope (Laravel)

* Aplicar automáticamente:

```php
where('institution_id', auth()->user()->institution_id)
```

#### Middleware Tenant

* Detecta institución del usuario
* Inyecta contexto global

#### Seguridad

* Evitar queries sin scope
* Validación en Services y Policies

---

## 3. REGLAS DE NEGOCIO

* Usuarios con rol:

  * STUDENT → 1 institución
  * TEACHER → múltiples instituciones
* STUDENT y TEACHER:

  * Solo 1 sesión activa
* ADMIN:

  * Solo gestiona su institución
* SUPER ADMIN:

  * Acceso global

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
* API REST
* Arquitectura:

  * Services
  * DTOs
  * Policies
  * Middleware tenant

---

### Frontend

* Next.js (React)
* SSR + CSR híbrido
* Manejo de estado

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
