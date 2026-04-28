# 01_ADMINISTRATIVO

## Multi-tenant

* Todos los usuarios pertenecen a una institución
* SUPER ADMIN no pertenece a ninguna (global)

---

## Funcionalidades

### Usuarios

* CRUD con institution_id
* Validación de unicidad por institución

### Roles y permisos

* Implementación con Spatie
* Roles por institución

### Instituciones

* Crear
* Configurar
* Activar/desactivar

### Auditoría

* Logs por institución
* Acciones críticas

---

## Reglas clave

* ADMIN solo ve su institución
* SUPER ADMIN ve todo
