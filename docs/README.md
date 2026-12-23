# Foku — Contexto del proyecto

Foku es una aplicación web de **productividad personal**, de código abierto, orientada a estudiantes y freelancers. Busca centralizar tareas, proyectos, prioridades y tiempo en un solo lugar, sin imponer una metodología única (GTD, Eisenhower, Kanban, etc. se combinan de forma flexible).

> **Regla de oro para agentes:** distinguir siempre entre **implementado** (existe en el código), **planificado** (en la hoja de ruta), **propuesto** (idea no decidida) y **pendiente** (decisión abierta). No presentar como hechas funcionalidades que solo están planificadas.

## Índice

| Documento                                                        | Contenido                                                                            |
| ---------------------------------------------------------------- | ------------------------------------------------------------------------------------ |
| [proyecto/vision.md](proyecto/vision.md)                         | Resumen, problema, visión, objetivos, público y criterios de éxito                   |
| [proyecto/principios-alcance.md](proyecto/principios-alcance.md) | Principios de producto, alcance inicial/futuro y criterios de evaluación             |
| [proyecto/funcionalidades.md](proyecto/funcionalidades.md)       | Funcionalidades principales, flujo de uso y metodologías consideradas                |
| [proyecto/flujo-datos.md](proyecto/flujo-datos.md)               | Cómo se guardan, editan y recuperan los datos (Laravel + Inertia + React + Eloquent) |
| [proyecto/esquema-datos.md](proyecto/esquema-datos.md)           | Resumen visual final: diagrama entidad-relación, relaciones y reglas de papelera     |
| [proyecto/arquitectura.md](proyecto/arquitectura.md)             | Stack, responsabilidades, entorno local, seguridad, integraciones y distribución     |
| [proyecto/roadmap.md](proyecto/roadmap.md)                       | Plan de aprendizaje/implementación y hoja de ruta consolidada                        |
| [proyecto/frontend.md](proyecto/frontend.md)                     | Ruta de trabajo del frontend: etapas, orden, componentes y decisiones pendientes     |
| [proyecto/decisiones.md](proyecto/decisiones.md)                 | Decisiones confirmadas, propuestas, pendientes y mantenimiento                       |
| [proyecto/estado-actual.md](proyecto/estado-actual.md)           | Qué existe hoy en el repositorio vs. qué falta                                       |

## Resumen para agentes

- **Producto:** productividad **personal** (no trabajo en equipo), primera etapa como app web local desde el navegador.
- **Stack:** Laravel + Inertia.js + React + TypeScript + Vite. Base de datos de desarrollo: MySQL (MAMP, `foku_app`); tests en SQLite `:memory:`.
- **Núcleo en construcción:** CRUD de tareas (campos confirmados, `project_id` obligatorio, soft deletes + papelera con borrado definitivo) → proyectos y categorías N:M (categoría opcional, sin papelera; tareas no heredan categoría; papelera en cascada) → entidades separadas TaskFlash (campos de tarea, conversión a tarea al asignar proyecto eliminando la TaskFlash, papelera) y Notas (relación opcional con proyecto/tarea o independientes, nunca TaskFlash; papelera y cascada con su proyecto/tarea) → usuario autenticado → filtros/búsqueda → Eisenhower → Kanban → validaciones avanzadas. Modelo de datos cerrado; pendiente orden de implementación.
- **Fuente única de verdad:** una tarea es el mismo registro en todas las vistas; Eisenhower y Kanban no duplican datos y pueden mostrar todas las tareas o filtrar por proyecto.
- **Fuera de alcance actual:** colaboración/equipos, apps nativas, sincronización en la nube, automatizaciones complejas.
- **Autenticación:** decisión actual: registro e inicio de sesión desde el inicio con Fortify (ya instalado en el repo); las tareas pertenecen al usuario autenticado. Ver [proyecto/estado-actual.md](proyecto/estado-actual.md).

## Cómo mantener esta documentación

Cuando una funcionalidad pase de planificada a implementada, se tome una decisión pendiente o cambie el alcance, actualizar el archivo correspondiente y, si aplica, [proyecto/estado-actual.md](proyecto/estado-actual.md). Mantener el lenguaje de estado (implementado / planificado / propuesto / pendiente).
