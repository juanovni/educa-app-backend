# 02_ACADEMICO

## Multi-tenant

* Todas las entidades incluyen `institution_id`

---

## Cambios importantes

### Estudiantes

* Tabla: students
* Relación:

  * 1 institución obligatoria

---

### Docentes

* Relación:

  * many-to-many con instituciones

---

### Reglas

* No se pueden mezclar estudiantes entre instituciones
* Calificaciones filtradas por institución

---

## Nuevas validaciones

* Middleware tenant aplicado en todos los endpoints
* Policies por institución
