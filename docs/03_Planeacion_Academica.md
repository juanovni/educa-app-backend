# 03_PLANEACION_ACADEMICA

## 1. DESCRIPCIÓN

Este módulo permite a los docentes planificar el proceso educativo alineado a las normativas educativas del Ecuador.

---

## 2. OBJETIVO

* Organizar el contenido pedagógico
* Planificar clases, tareas y evaluaciones
* Asegurar cumplimiento curricular

---

## 3. FUNCIONALIDADES

### 3.1 Planificación Microcurricular

* Objetivos de aprendizaje
* Destrezas con criterio de desempeño
* Indicadores de evaluación

---

### 3.2 Planificación de Clases

* Tema de clase
* Actividades
* Recursos
* Tiempo estimado

---

### 3.3 Tareas y Actividades

* Creación de tareas
* Fecha de entrega
* Tipo:

  * Individual
  * Grupal

---

### 3.4 Evaluaciones

* Tipo:

  * Diagnóstica
  * Formativa
  * Sumativa
* Rubricas

---

### 3.5 Seguimiento

* Cumplimiento del plan
* Progreso por curso

---

## 4. ENTIDADES

* academic_plans
* lesson_plans
* tasks
* evaluations
* rubrics

---

## 5. REGLAS DE NEGOCIO

* Cada planificación pertenece a:

  * docente
  * materia
  * institución
* No se puede crear planificación fuera de una institución
* Las tareas deben estar ligadas a una planificación

---

## 6. MULTI-TENANT

* Todas las tablas incluyen:

  * institution_id

---

## 7. CONSIDERACIONES

* Alineado al currículo ecuatoriano
* Flexibilidad para adaptarse a cambios del Ministerio de Educación
