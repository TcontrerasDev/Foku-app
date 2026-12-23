# Funcionalidades y flujo de uso

> Estados: **implementado** (existe en el código), **planificado** (en hoja de ruta), **propuesto** (idea no decidida), **pendiente** (decisión abierta). Ver [estado-actual.md](estado-actual.md).

## Funcionalidades principales

### Gestión de tareas (núcleo funcional) — backend implementado; frontend pendiente

Como mínimo, una tarea debe poder:

- Crearse, consultarse, editarse y eliminarse (con papelera y borrado definitivo).
- Asociarse al usuario autenticado.
- Pertenecer a un solo proyecto.
- Cambiar de estado.
- Tener criterios de prioridad.

Las **Tareas rápidas** y las **Notas** son entidades separadas, no tareas sin proyecto.

Los campos definitivos de una tarea fueron confirmados: `title`, `description` (opcional), `status` (`pending`, `in_progress`, `completed`), `is_important`, `is_urgent`, `due_date` (opcional) y `completed_at` (opcional).

### Asociación de tareas a un usuario — decisión confirmada, backend implementado

Las tareas se asocian al **usuario autenticado**. Decisión actual: incluir **registro e inicio de sesión desde el inicio**, con una base escalable en el futuro. El documento original posponía la autenticación, pero el repositorio ya incluye **Fortify** (registro, login, recuperación, verificación, 2FA y passkeys), que se reutiliza. El backend ya asocia proyectos, categorías, tareas, TaskFlash y Notas al usuario autenticado (ver [estado-actual.md](estado-actual.md)).

### Categorías y proyectos — backend implementado; frontend pendiente

- **Categorías:** los proyectos pueden pertenecer a **cero, una o varias categorías** (relación N:M; por ejemplo: freelance, empresa, familia, una categoría "vida" para tareas de la vida diaria). Las categorías **no usan papelera**: se borran definitivamente (los proyectos asociados no se eliminan, solo se pierde la relación).
- **Proyectos:** agrupan tareas relacionadas con un objetivo, trabajo o resultado. Decisión confirmada: una tarea pertenece a **un solo proyecto** (relación N:1).
- Las **tareas no heredan categoría**: solo se conectan con su proyecto; la categoría se consulta a través del proyecto.

En los tableros (Kanban, Eisenhower) se podrán ver **todas las tareas al mismo tiempo** o **filtrar por proyecto**. Las relaciones Eloquent ya están implementadas, el backend permite actualizar prioridad y estado de una tarea existente, los filtros/búsqueda de tareas existen en backend y los endpoints agrupados de Kanban y Eisenhower ya están implementados; faltan las páginas React.

### TaskFlash (Tareas rápidas / flash) — backend implementado; frontend pendiente

Entidad **separada** (`TaskFlash` / `foku_task_flashes`) con los **mismos campos que una tarea** (`title`, `description`, `status`, `is_important`, `is_urgent`, `due_date`, `completed_at`, `user_id`, timestamps) **excepto `project_id`**. Funciona como un estado previo: al conectarla con un proyecto **se convierte en una tarea normal** igual a las demás; la TaskFlash se **elimina definitivamente** al convertirse (sin duplicar). Tiene papelera, restauración y borrado definitivo.

### Papelera de tareas, proyectos, TaskFlash y Notas — backend implementado; frontend pendiente

- **Tareas:** borrado lógico (_soft deletes_) con papelera que permite **restaurar** y **borrar definitivamente**.
- **Proyectos:** mismo comportamiento. Al borrar un proyecto se borran sus tareas asociadas; al restaurarlo, las tareas vuelven; al borrarlo definitivamente, se eliminan también sus tareas.
- **TaskFlash:** soft deletes con papelera, restauración y borrado definitivo.
- **Notas:** soft deletes con papelera, restauración y borrado definitivo. Se borran en cascada con su proyecto o tarea y se restauran con él (solo las borradas en esa cascada; las borradas individualmente antes siguen en papelera).
- **Categorías:** sin papelera; si se borra una categoría, se borra definitivamente.

### Filtros y búsquedas — backend implementado; frontend pendiente

Localizar tareas y reducir resultados según criterios relevantes usando consultas Eloquent. `GET /tasks` acepta `search` (título o descripción), `status`, `project_id` (proyecto propio activo), `is_important`, `is_urgent` (`1`/`0`/`true`/`false`), `due_date_from` y `due_date_to` (`Y-m-d`, rango inclusivo); los filtros se combinan con AND y la respuesta Inertia expone `filters` normalizados y `projects` propios activos. Las tareas ajenas y en papelera quedan excluidas.

### Vistas de productividad — backend implementado; frontend pendiente

- **Matriz de Eisenhower:** clasifica por importancia y urgencia; modificar prioridad actualiza la tarea existente, no crea una nueva. Backend: `GET /tasks/eisenhower` devuelve `quadrants` (`important_urgent`, `important_not_urgent`, `not_important_urgent`, `not_important_not_urgent`), `filters` y `projects`.
- **Kanban:** columnas/estados iniciales **Pendiente**, **En progreso**, **Completada**; mover una tarea actualiza el mismo registro, sin duplicados. Backend: `GET /tasks/kanban` devuelve `columns` (`pending`, `in_progress`, `completed`), `filters` y `projects`.
- Ambas vistas pueden mostrar todas las tareas o filtrarse por proyecto, reutilizan los mismos filtros/búsqueda que `GET /tasks` y excluyen tareas borradas, ajenas o de proyectos inactivos. Las columnas/cuadrantes vacíos se devuelven igualmente. Faltan las páginas React.

Ambas vistas representan y modifican las **mismas entidades** de tareas, sin copias separadas.

### Notas — backend implementado; frontend pendiente

Entidad **separada** (`Note` / `foku_notes`) con campos `user_id`, `title`, `content`, timestamps y soft deletes. Puede relacionarse con un **proyecto**, con una **tarea individual** o ser **independiente** (relación polimórfica opcional; nunca con TaskFlash). El destino debe ser propio y estar activo. Se borra en cascada con su proyecto/tarea y se restaura con él. Tiene papelera, restauración y borrado definitivo. No se guardan como tareas ni como TaskFlash.

## Flujo de uso esperado

Referencia conceptual, no secuencia obligatoria (el usuario adopta solo lo que le sirva):

1. **Capturar:** registrar una TaskFlash (bandeja de captura) o directamente una tarea.
2. **Aclarar:** revisar qué hacer y convertir la idea en acción concreta.
3. **Organizar:** asignar un proyecto (si era una TaskFlash, al conectarla con un proyecto se convierte en tarea); el proyecto puede tener categoría.
4. **Priorizar:** decidir importancia y urgencia (Eisenhower si es útil).
5. **Planificar:** determinar cuándo realizarla (más adelante bloques de tiempo o calendario).
6. **Ejecutar:** trabajar en la tarea y usar herramientas de concentración si hace falta.
7. **Actualizar:** cambiar estado en Kanban o vista correspondiente.
8. **Revisar:** comprobar pendientes y reorganizar.

## Metodologías y herramientas consideradas

No todas deben convertirse en módulos independientes ni entrar en la primera versión.

| Herramienta                  | Rol en Foku                                                                                                       | Estado                                   |
| ---------------------------- | ----------------------------------------------------------------------------------------------------------------- | ---------------------------------------- |
| **GTD simplificado**         | Base de organización: bandeja de entrada, tareas, proyectos personales, próximas acciones, revisión de pendientes | Referencia del núcleo                    |
| **Matriz de Eisenhower**     | Prioridad por importancia y urgencia, sobre las mismas tareas                                                     | Backend implementado; frontend pendiente |
| **Kanban**                   | Seguimiento del estado (Pendiente / En progreso / Completada)                                                     | Backend implementado; frontend pendiente |
| **Time Blocking**            | Reservar bloques de tiempo; posible conexión con calendario interno y luego Google Calendar                       | Futuro                                   |
| **Pomodoro**                 | Sesiones de concentración y pausas como apoyo a la ejecución                                                      | Futuro / propuesto                       |
| **Regla de los dos minutos** | Criterio o sugerencia en el flujo de tareas                                                                       | No prioritaria                           |
| **Método Ivy Lee**           | Referencia para vista de planificación diaria con pocas tareas importantes                                        | Futuro / propuesto                       |
| **Diagrama de Gantt**        | Posible visualización de tareas y plazos en proyectos                                                             | Alcance y prioridad por evaluar          |
| **Scrum, XP y Lean**         | Exploradas inicialmente; asociadas a equipos/procesos de desarrollo                                               | No decididas como módulos                |

**Criterio general:** tomar ideas útiles de distintas metodologías manteniendo orientación a productividad personal, sin convertirse en plataforma de gestión de equipos antes de existir necesidad e implementación reales.
