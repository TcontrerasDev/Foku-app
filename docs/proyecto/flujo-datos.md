# Flujo de datos: guardar, editar y recuperar

> Estado: **diseño técnico acordado para el núcleo**, implementado en backend (CRUD de proyectos, categorías, tareas, TaskFlash y Notas con sus papeleras, cascadas y conversión de TaskFlash a tarea, más filtros/búsqueda de tareas y vistas Kanban y Eisenhower en backend). Las páginas React de las vistas de productividad están pendientes. El modelo de datos está cerrado (ver [decisiones.md](decisiones.md)). Stack: Laravel + Inertia.js + React + TypeScript + Eloquent/MySQL.

## Idea central

No hay API REST separada ni estado duplicado en el frontend. Cada página React recibe sus datos como **props de Inertia** generadas por un controlador de Laravel, y cada acción del usuario envía una petición HTTP normal a Laravel. El backend valida, persiste con Eloquent y redirige; Inertia vuelve a renderizar la página con datos frescos de la base de datos.

```
React (página Inertia)
   │  <Form> / router (Wayfinder)  ── petición HTTP (GET/POST/PATCH/DELETE)
   ▼
Laravel: ruta → middleware auth → FormRequest (validación) → Controlador
   │
   ▼
Eloquent (Task / Project / Category / TaskFlash / Note) ──► MySQL (desarrollo) / SQLite en memoria (tests)
   │
   ▼
Controlador: Inertia::render(página, props) o redirect + flash
   │
   ▼
React recibe props nuevas y vuelve a pintar la vista
```

## Modelo de datos acordado (núcleo)

Todas las tablas propias de Foku usan el prefijo `foku_`. Una sola tabla `foku_tasks` es la **fuente única de verdad** para todas las vistas de tareas (lista, Eisenhower, Kanban).

### `foku_tasks`

| Campo                       | Tipo                                   | Notas                                                                          |
| --------------------------- | -------------------------------------- | ------------------------------------------------------------------------------ |
| `id`                        | bigint PK                              | Auto-incremental                                                               |
| `user_id`                   | FK `users.id`, obligatorio             | Tarea del usuario autenticado (Fortify)                                        |
| `project_id`                | FK `foku_projects.id`, **obligatorio** | La tarea pertenece a un solo proyecto                                          |
| `title`                     | string                                 | Obligatorio                                                                    |
| `description`               | text nullable                          | Opcional                                                                       |
| `status`                    | string / enum                          | `pending`, `in_progress`, `completed`                                          |
| `is_important`              | boolean                                | Eje de importancia (Eisenhower)                                                |
| `is_urgent`                 | boolean                                | Eje de urgencia (Eisenhower)                                                   |
| `due_date`                  | date nullable                          | Opcional                                                                       |
| `completed_at`              | timestamp nullable                     | Se marca al completar                                                          |
| `deleted_at`                | timestamp nullable                     | Soft deletes para la papelera                                                  |
| `deleted_with_project`      | boolean                                | Marca tareas borradas en cascada con su proyecto para restaurarlas solo con él |
| `created_at` / `updated_at` | timestamps                             | Estándar de Laravel                                                            |

Índices sugeridos: `(user_id, status)`, `(user_id, is_important, is_urgent)`, `(user_id, project_id)`.

La tarea **no tiene `category_id` ni hereda categoría**: la categoría se obtiene a través de su proyecto (`task → project → foku_categories`).

### `foku_projects`

| Campo                       | Tipo                       | Notas                                          |
| --------------------------- | -------------------------- | ---------------------------------------------- |
| `id`                        | bigint PK                  | Auto-incremental                               |
| `user_id`                   | FK `users.id`, obligatorio | Proyecto del usuario autenticado               |
| `name`                      | string                     | Obligatorio                                    |
| `description`               | text nullable              | Opcional                                       |
| `deleted_at`                | timestamp nullable         | Soft deletes (mismo comportamiento que tareas) |
| `created_at` / `updated_at` | timestamps                 | Estándar de Laravel                            |

Un proyecto puede tener **cero, una o varias categorías** (N:M); no lleva `category_id` directo.

### `foku_categories`

| Campo                       | Tipo                       | Notas                                          |
| --------------------------- | -------------------------- | ---------------------------------------------- |
| `id`                        | bigint PK                  | Auto-incremental                               |
| `user_id`                   | FK `users.id`, obligatorio | Categoría del usuario autenticado              |
| `name`                      | string                     | Por ejemplo: freelance, empresa, familia, vida |
| `created_at` / `updated_at` | timestamps                 | Sin `deleted_at`: no usa papelera              |

Al borrar una categoría se elimina definitivamente su fila y sus filas en `foku_category_project`; los proyectos asociados permanecen intactos.

### `foku_category_project` (tabla pivote N:M)

| Campo                       | Tipo                    | Notas     |
| --------------------------- | ----------------------- | --------- |
| `category_id`               | FK `foku_categories.id` | Categoría |
| `project_id`                | FK `foku_projects.id`   | Proyecto  |
| `created_at` / `updated_at` | timestamps              | Opcional  |

- Un proyecto puede tener varias categorías; una categoría puede agrupar varios proyectos.
- Las **tareas no tienen `category_id` ni heredan categoría**: solo se relacionan con su proyecto. La categoría se consulta a través de la relación `task → project → foku_categories`.

### `foku_task_flashes` (TaskFlash / Tareas rápidas) — entidad separada

Mismos campos que `foku_tasks` **excepto `project_id` y `deleted_with_project`**:

| Campo                       | Tipo                       | Notas                                 |
| --------------------------- | -------------------------- | ------------------------------------- |
| `id`                        | bigint PK                  | Auto-incremental                      |
| `user_id`                   | FK `users.id`, obligatorio | Del usuario autenticado               |
| `title`                     | string                     | Obligatorio                           |
| `description`               | text nullable              | Opcional                              |
| `status`                    | string / enum              | `pending`, `in_progress`, `completed` |
| `is_important`              | boolean                    | Eje de importancia                    |
| `is_urgent`                 | boolean                    | Eje de urgencia                       |
| `due_date`                  | date nullable              | Opcional                              |
| `completed_at`              | timestamp nullable         | Se marca al completar                 |
| `deleted_at`                | timestamp nullable         | Soft deletes para la papelera         |
| `created_at` / `updated_at` | timestamps                 | Estándar de Laravel                   |

**TaskFlash es más un estado que una entidad final.** Al conectarla con un proyecto se convierte en una `Task` normal:

1. El usuario elige un proyecto para la TaskFlash.
2. En una transacción se crea la `Task` con los mismos datos (`user_id`, `title`, `description`, `status`, `is_important`, `is_urgent`, `due_date`, `completed_at`) más `project_id`.
3. La TaskFlash se **elimina definitivamente** (`forceDelete`) para no duplicar el registro; no queda en papelera.
4. Se redirige a la tarea creada (o a la vista correspondiente) con toast.
5. Si algo falla, la transacción revierte y la TaskFlash sigue existiendo.

### `foku_notes` (Notas) — entidad separada

| Campo                       | Tipo                       | Notas                                                                               |
| --------------------------- | -------------------------- | ----------------------------------------------------------------------------------- |
| `id`                        | bigint PK                  | Auto-incremental                                                                    |
| `user_id`                   | FK `users.id`, obligatorio | Del usuario autenticado                                                             |
| `title`                     | string                     | Obligatorio                                                                         |
| `content`                   | text nullable              | Contenido de la nota                                                                |
| `noteable_type`             | string nullable            | `Project`, `Task` o `null` (independiente)                                          |
| `noteable_id`               | bigint nullable            | ID del proyecto o tarea relacionada                                                 |
| `deleted_at`                | timestamp nullable         | Soft deletes para la papelera                                                       |
| `deleted_with_parent`       | boolean                    | Marca notas borradas en cascada con su proyecto/tarea para restaurarlas solo con él |
| `created_at` / `updated_at` | timestamps                 | Estándar de Laravel                                                                 |

- Relación polimórfica opcional: una nota puede pertenecer a un proyecto, a una tarea individual o ser independiente (`noteable` nulo). **No se relaciona con TaskFlash.**
- Un mismo destino puede tener varias notas (`Project hasMany notes`, `Task hasMany notes` mediante `morphMany`).
- La nota tiene como máximo un destino (proyecto **o** tarea **o** ninguno).
- **Borrado en cascada:** al borrar (soft delete) un proyecto o una tarea, sus notas se borran con él y se marcan con `deleted_with_parent = true`. Al restaurar el proyecto o la tarea solo vuelven las notas marcadas; las borradas individualmente antes permanecen en la papelera. Al borrar definitivamente el proyecto o la tarea, sus notas se eliminan definitivamente. En el caso de un proyecto, la cascada incluye las notas ligadas directamente al proyecto y las ligadas a sus tareas.

## Recuperar datos (lectura)

Ejemplo: `GET /tasks` → nombre de ruta `tasks.index`.

1. **React** navega con `<Link href={index()}>` o carga inicial de la página.
2. **Laravel** resuelve la ruta (`auth`) y llama a `TaskController@index`.
3. El controlador consulta Eloquent acotado al usuario autenticado (`$request->user()->tasks()`), aplica filtros/búsqueda desde el query string y ordena/pagina. Los soft-deleted quedan excluidos automáticamente por Eloquent.
4. Devuelve `Inertia::render('tasks/index', ['tasks' => ..., 'filters' => ..., 'projects' => ...])` con solo los campos necesarios (Resource/DTO o `select` acotado).
5. **Inertia** entrega las props a la página React, que las pinta. La página no hace `fetch` ni guarda una copia propia.
6. **Filtros y búsqueda:** `GET /tasks` valida con `IndexTaskRequest` los query params `search` (busca en título y descripción), `status`, `project_id` (proyecto propio activo), `is_important`, `is_urgent` (`1`/`0`/`true`/`false`), `due_date_from` y `due_date_to` (`Y-m-d`, rango inclusivo). Los filtros se combinan con AND; la respuesta incluye `tasks`, `filters` normalizados y `projects` propios activos para la UI. El input actualiza el query string con `router.get(index(), {...}, { preserveState: true, replace: true, only: ['tasks'] })` y Laravel vuelve a consultar.

Otras vistas reutilizan el mismo modelo `Task` con distinta consulta/agrupación y los mismos filtros de `IndexTaskRequest`/`FilterTasks`:

- **Kanban:** `GET /tasks/kanban` (`tasks.kanban`) agrupa las mismas tareas activas del usuario en `columns` con claves `pending`, `in_progress` y `completed` (siempre presentes, aunque estén vacías). Devuelve también `filters` normalizados y `projects` propios activos; puede mostrar todas las tareas o filtrarse por proyecto.
- **Eisenhower:** `GET /tasks/eisenhower` (`tasks.eisenhower`) agrupa las mismas tareas en `quadrants` con claves `important_urgent`, `important_not_urgent`, `not_important_urgent` y `not_important_not_urgent` (siempre presentes, aunque estén vacías). Devuelve también `filters` y `projects`; permite vista global o por proyecto.
- Ambas vistas excluyen tareas borradas, de otros usuarios y de proyectos inactivos, y ordenan cada grupo por `created_at`/`id` descendente.
- **Dashboard:** puede usar props diferidas (`Inertia::defer(...)`) para resúmenes.
- **TaskFlash y Notas:** cada una tiene sus propias rutas y controladores (`/task-flashes`, `/notes`), con el mismo patrón de props de Inertia.

## Guardar datos (crear)

1. `GET /tasks/create` renderiza el formulario (`tasks/create.tsx`).
2. El formulario usa `<Form {...storeTask.form()}>` de Wayfinder o `useForm`, enviando `POST /tasks`.
3. La ruta llama a `TaskController@store(StoreTaskRequest $request)`.
4. `StoreTaskRequest` valida y autoriza (título obligatorio, `status` válido con `Rule::enum`, booleanos, `project_id` obligatorio y existente/del usuario, etc.). Si falla, Laravel redirige atrás con errores en sesión y React los muestra en el formulario.
5. El controlador crea el registro con datos validados: `$request->user()->tasks()->create($request->validated())`.
6. Eloquent hace el `INSERT`; los casts convierten `status` al enum y los booleanos.
7. El controlador lanza un toast (`Inertia::flash('toast', [...])`) y redirige con `to_route('tasks.index')` (patrón PRG: Post/Redirect/Get).
8. Inertia sigue la redirección con un `GET`, Laravel devuelve props frescas y la lista se actualiza sola.

Las **TaskFlash** y las **Notas** tienen sus propios controladores, Form Requests y formularios; no comparten la tabla `foku_tasks`. Las TaskFlash se crean sin proyecto; al asignarles uno se convierten en tarea (ver arriba).

## Editar datos (actualizar)

1. `GET /tasks/{task}/edit` resuelve la tarea por _route model binding_ (404 si no existe o está borrada) y verifica que pertenezca al usuario (Policy o consulta acotada).
2. El controlador renderiza `tasks/edit` con la tarea actual como prop.
3. El formulario precargado envía `PATCH /tasks/{task}` con Wayfinder (`update.form(task)`).
4. `UpdateTaskRequest` valida; el controlador hace `$task->update($request->validated())`.
5. Eloquent ejecuta un `UPDATE` sobre **la misma fila**; se redirige con toast y props frescas.

### Cambios desde Kanban y Eisenhower

- **Mover en Kanban:** `PATCH /tasks/{task}/status` con el nuevo `status`; actualiza el mismo registro (y `completed_at` al completar) y redirige de vuelta.
- **Cambiar cuadrante en Eisenhower:** `PATCH /tasks/{task}` con `is_important` / `is_urgent`; actualiza el mismo registro.
- Ninguna vista crea una tarea nueva ni mantiene copias: solo cambian campos de la tarea existente.

## Eliminar, restaurar y borrar definitivamente

### Tareas

- El modelo `Task` usa `SoftDeletes`.
- **Eliminar:** `DELETE /tasks/{task}` → autorización → `$task->delete()` marca `deleted_at` sin borrar la fila → redirección con toast. La tarea desaparece de listas, Kanban y Eisenhower.
- **Papelera:** `GET /tasks/trash` consulta `onlyTrashed()` acotado al usuario y lista las tareas eliminadas.
- **Restaurar:** `PATCH /tasks/{task}/restore` resuelve la tarea con `withTrashed()` y hace `$task->restore()` → vuelve a aparecer en las vistas normales.
- **Borrar definitivamente:** `DELETE /tasks/{task}/force` con `withTrashed()` → `$task->forceDelete()` elimina la fila definitivamente.

### Proyectos

Mismo patrón que las tareas, con efecto en cascada:

- **Eliminar proyecto:** en una transacción, soft delete del proyecto, de todas sus tareas no borradas (`deleted_with_project = true`) y de las notas ligadas al proyecto o a sus tareas (`deleted_with_parent = true`).
- **Papelera de proyectos:** `GET /projects/trash` con `onlyTrashed()`.
- **Restaurar proyecto:** restaura el proyecto, las tareas marcadas con `deleted_with_project = true` y las notas marcadas con `deleted_with_parent = true`; las tareas y notas borradas individualmente antes permanecen en la papelera.
- **Borrar definitivamente proyecto:** `forceDelete()` del proyecto y de todas sus tareas y notas asociadas (incluidas las que estén en papelera), para no dejar registros huérfanos.

### TaskFlash

- Mismo patrón que tareas: `SoftDeletes`, `GET /task-flashes/trash`, `PATCH /task-flashes/{taskFlash}/restore` con `withTrashed()` y `DELETE /task-flashes/{taskFlash}/force` con `withTrashed()`.
- Al convertirse en tarea, la TaskFlash se elimina definitivamente (`forceDelete`); no queda duplicada ni pasa a la papelera.

### Notas

- Mismo patrón: `SoftDeletes`, `GET /notes/trash`, `PATCH /notes/{note}/restore` con `withTrashed()` y `DELETE /notes/{note}/force` con `withTrashed()`.
- Al crear o editar, el destino opcional se indica con `noteable_type` (`project` o `task`, o `null` para independiente) y `noteable_id`; debe pertenecer al usuario y estar activo, y nunca puede ser una TaskFlash. La relación se guarda con `associate`/`dissociate`, no por asignación masiva.
- **Borrado en cascada:** al borrar (soft delete) un proyecto o una tarea, sus notas se borran con él y se marcan con `deleted_with_parent = true`. Al restaurar el proyecto o la tarea solo vuelven las notas marcadas; las borradas individualmente antes permanecen en la papelera. Al borrar definitivamente el proyecto o la tarea, sus notas se eliminan definitivamente. En un proyecto, la cascada incluye notas ligadas directamente al proyecto y notas ligadas a sus tareas.
- **Papelera de notas:** solo muestra notas borradas individualmente (`deleted_with_parent = false`) y con un padre activo o independientes; las notas borradas en cascada o cuyo padre está en la papelera no se restauran ni eliminan individualmente desde la papelera de notas (se gestionan desde la papelera del padre).

### Categorías

- No usan soft deletes ni papelera.
- **Eliminar:** `DELETE /categories/{category}` elimina definitivamente la categoría y sus filas en `foku_category_project`; los proyectos asociados no se borran.

## Seguridad y validación

- Rutas de tareas, proyectos, categorías, TaskFlash y Notas dentro de middleware `auth` (y `verified` si aplica). El registro/login se apoya en Fortify.
- Toda consulta y mutación acotada al usuario actual para evitar acceso a registros ajenos (Policy o `$user->tasks()` / `$user->projects()`); las rutas de restaurar/borrar definitivamente deben verificar también la propiedad del registro en papelera.
- Validación siempre en Form Requests; persistir solo `$request->validated()`.
- CSRF automático de Laravel en formularios Inertia.
- No exponer campos internos innecesarios en las props.

## Archivos previstos para la Fase 1 (CRUD de tareas + papelera)

```
app/
├── Enums/TaskStatus.php
├── Http/Controllers/TaskController.php
├── Http/Requests/StoreTaskRequest.php
├── Http/Requests/UpdateTaskRequest.php
├── Models/Task.php
└── Policies/TaskPolicy.php
database/
├── factories/TaskFactory.php
└── migrations/xxxx_create_foku_tasks_table.php
resources/js/
├── components/tasks/...        # TaskForm, TaskCard, filtros, papelera
├── pages/tasks/index.tsx
├── pages/tasks/create.tsx
├── pages/tasks/edit.tsx
├── pages/tasks/trash.tsx
└── types/task.ts               # exportado desde types/index.ts
routes/tasks.php                # requerido desde routes/web.php
tests/Feature/Tasks/TaskCrudTest.php
tests/Feature/Tasks/TaskTrashTest.php
```

Proyectos y categorías (Fase 2) añadirán `Project`, `Category`, pivote `foku_category_project`, controladores, Form Requests y páginas; proyectos con papelera en cascada y categorías con borrado permanente. TaskFlash y Notas tendrán sus propios modelos (`TaskFlash`, `Note`), controladores, páginas, rutas (`task-flashes`, `notes`) y papelera.

Rutas previstas de tareas:

```php
Route::middleware(['auth', 'verified'])->group(function () {
    // Rutas estáticas antes del resource para que no las capture tasks/{task}
    Route::get('tasks/trash', [TaskController::class, 'trash'])->name('tasks.trash');
    Route::get('tasks/kanban', [TaskController::class, 'kanban'])->name('tasks.kanban');
    Route::get('tasks/eisenhower', [TaskController::class, 'eisenhower'])->name('tasks.eisenhower');

    Route::resource('tasks', TaskController::class)->except(['show']);
    Route::patch('tasks/{task}/status', [TaskController::class, 'updateStatus'])
        ->name('tasks.status');
    Route::patch('tasks/{task}/restore', [TaskController::class, 'restore'])
        ->withTrashed()
        ->name('tasks.restore');
    Route::delete('tasks/{task}/force', [TaskController::class, 'forceDestroy'])
        ->withTrashed()
        ->name('tasks.force-destroy');
});
```

## Decisiones confirmadas

- **Usuario:** registro e inicio de sesión desde el inicio (Fortify ya disponible); los registros pertenecen al usuario autenticado.
- **Campos de tarea:** confirmados los de la tabla de `foku_tasks`.
- **Categorías/proyectos:** los proyectos pueden pertenecer a cero, una o varias categorías (N:M mediante `foku_category_project`); las categorías no usan papelera y su borrado es definitivo. Las tareas no heredan categoría y solo se conectan con su proyecto. Toda tarea pertenece a un solo proyecto; los tableros pueden mostrar todas las tareas o filtrar por proyecto.
- **TaskFlash:** entidad separada con los mismos campos que una tarea salvo `project_id`; al conectarla con un proyecto se convierte en una `Task` normal y la TaskFlash se elimina definitivamente. Tiene papelera, restauración y borrado definitivo.
- **Notas:** entidad separada (`foku_notes`) relacionable opcionalmente con un proyecto o una tarea, o independiente (nunca con TaskFlash); con papelera, restauración y borrado definitivo. Se borran en cascada con su proyecto/tarea y se restauran con él.
- **Borrado:** soft deletes con papelera, restauración y borrado definitivo para tareas, proyectos, TaskFlash y Notas. En proyectos, borrado/restauración/borrado definitivo en cascada sobre sus tareas y notas; al restaurar un proyecto solo vuelven las tareas y notas borradas con él. Categorías: borrado definitivo sin papelera.

## Decisiones aún pendientes

1. **Alcance y orden de implementación:** qué se construye primero (tareas, proyectos, TaskFlash, Notas).
