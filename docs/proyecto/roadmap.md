# Hoja de ruta y plan de implementación

> La hoja de ruta reúne prioridades conocidas. **No representa fechas comprometidas.**

## Plan de aprendizaje e implementación de Laravel

Desarrollo como proceso de aprendizaje progresivo: cada etapa introduce conceptos de Laravel mientras construye funcionalidad real.

| Etapa                     | Conceptos                                   | Objetivo                                                                                                                                          |
| ------------------------- | ------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1. CRUD de tareas         | Rutas, controladores, modelos y migraciones | Crear, consultar, actualizar y eliminar tareas                                                                                                    |
| 2. Categorías y proyectos | Relaciones de Eloquent                      | Organizar tareas mediante proyectos (N:1) y categorías (N:M con proyectos, sin papelera); proyectos con papelera en cascada                       |
| 3. Asociación a usuario   | Relaciones entre modelos y claves foráneas  | Asociar tareas al usuario autenticado (registro/login con Fortify ya disponible desde el inicio)                                                  |
| 4. Filtros y búsquedas    | Consultas de Eloquent                       | Recuperar tareas según criterios de búsqueda y filtrado                                                                                           |
| 5. Matriz de Eisenhower   | Lógica de negocio                           | Clasificar por importancia y urgencia; modificar prioridad                                                                                        |
| 6. Kanban                 | Actualización de registros y estados        | Mover tareas entre pendiente, en progreso y completada manteniendo un único registro                                                              |
| 7. Validaciones avanzadas | Form Requests y reglas personalizadas       | Centralizar y reforzar validaciones para proteger la integridad                                                                                   |
| Posterior: autenticación  | Login, registro y cuentas                   | Decisión actual: incluida desde el inicio con Fortify (base existente, escalable); la asociación de tareas al usuario se implementa en la etapa 3 |

## Hoja de ruta consolidada

| Fase                           | Objetivo                                          | Estado                                                                                                                |
| ------------------------------ | ------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------- |
| 0. Preparación                 | Crear Laravel, configurar Git y conectar MySQL    | **Configuración completada según el último estado informado**                                                         |
| 1. CRUD de tareas              | Crear, consultar, editar y eliminar tareas        | Backend implementado (2026-12-22); frontend pendiente                                                                 |
| 2. Categorías y proyectos      | Organizar tareas mediante relaciones Eloquent     | Backend implementado (2026-12-22); frontend pendiente                                                                 |
| 3. Usuario asociado            | Relacionar tareas con el usuario autenticado      | Backend implementado en proyectos, categorías, tareas, TaskFlash y Notas (2026-12-22); auth con Fortify ya disponible |
| 4. Filtros y búsquedas         | Consultar tareas mediante criterios               | Backend implementado (2026-12-22); frontend pendiente                                                                 |
| 5. Eisenhower                  | Clasificar por importancia y urgencia             | Backend implementado (2026-12-22); frontend pendiente                                                                 |
| 6. Kanban                      | Gestionar estados de tareas                       | Backend implementado (2026-12-22); frontend pendiente                                                                 |
| 7. Validaciones                | Incorporar Form Requests y reglas personalizadas  | Parcial: Form Requests de proyectos, categorías, tareas, TaskFlash y Notas implementados                              |
| 8. Ampliación de productividad | Evaluar Time Blocking, Pomodoro, Ivy Lee y otras  | Futuro                                                                                                                |
| 9. Integraciones               | Gmail y Google Calendar de forma opcional         | Futuro                                                                                                                |
| 10. Distribución               | Instalación sencilla, actualizaciones y respaldos | Futuro                                                                                                                |
| 11. Autenticación              | Registro, inicio de sesión y gestión de cuentas   | Decisión actual (2026-12-21): incluida desde el inicio con Fortify                                                    |
| 12. Escritorio                 | Evaluar distribución de escritorio                | Futuro, sin decisión técnica definitiva                                                                               |

> Notas sobre decisiones posteriores (2026-12-21): **TaskFlash** (`foku_task_flashes`, campos de tarea salvo `project_id`) se convierte en `Task` al asignarle un proyecto (eliminándose definitivamente) y tiene papelera; las **Notas** (`foku_notes`) pueden relacionarse con proyecto, tarea o ser independientes (nunca con TaskFlash), tienen papelera y se borran/restauran en cascada con su proyecto/tarea; las tareas pertenecen siempre a un proyecto; los proyectos pueden tener cero o más categorías (sin papelera para categorías). Ver [decisiones.md](decisiones.md) y [flujo-datos.md](flujo-datos.md).

> El estado real del código puede diferir de esta tabla (p. ej. el starter kit ya trae auth con Fortify). Ver [estado-actual.md](estado-actual.md) y actualizar esta tabla cuando cambie el estado. El orden de trabajo propuesto para la parte React está en [frontend.md](frontend.md).
