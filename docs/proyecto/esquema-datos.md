# Esquema final de datos

> Resumen visual del modelo acordado (2026-12-21). Las tablas ya están creadas mediante migraciones (2026-12-22) con el prefijo `foku_` (las tablas base de Laravel como `users` o `sessions` lo mantienen sin prefijo); los modelos Eloquent, sus factories y las policies de autorización también existen. El backend CRUD y los Form Requests de proyectos, categorías, tareas, TaskFlash (incluida su conversión a tarea) y Notas están implementados. Para el recorrido de peticiones ver [flujo-datos.md](flujo-datos.md); para el estado de las decisiones ver [decisiones.md](decisiones.md).

## Diagrama entidad-relación

```mermaid
erDiagram
    USERS ||--o{ PROJECTS : "tiene"
    USERS ||--o{ TASKS : "tiene"
    USERS ||--o{ TASK_FLASHES : "tiene"
    USERS ||--o{ NOTES : "tiene"
    USERS ||--o{ CATEGORIES : "tiene"

    FOKU_PROJECTS }o--o{ FOKU_CATEGORIES : "foku_category_project"
    PROJECTS ||--o{ TASKS : "contiene"
    PROJECTS |o..o{ NOTES : "noteable (opcional)"
    TASKS |o..o{ NOTES : "noteable (opcional)"

    USERS {
        bigint id PK
        string name
        string email
        string password
        timestamp email_verified_at "nullable"
        timestamp created_at
        timestamp updated_at
    }

    CATEGORIES {
        bigint id PK
        bigint user_id FK
        string name
        timestamp created_at
        timestamp updated_at
    }

    PROJECTS {
        bigint id PK
        bigint user_id FK
        string name
        text description "nullable"
        timestamp deleted_at "nullable (soft delete)"
        timestamp created_at
        timestamp updated_at
    }

    CATEGORY_PROJECT {
        bigint category_id PK "FK foku_categories.id"
        bigint project_id PK "FK foku_projects.id"
    }

    TASKS {
        bigint id PK
        bigint user_id FK
        bigint project_id FK "obligatorio"
        string title
        text description "nullable"
        string status "pending | in_progress | completed"
        boolean is_important
        boolean is_urgent
        date due_date "nullable"
        timestamp completed_at "nullable"
        timestamp deleted_at "nullable (soft delete)"
        boolean deleted_with_project "borrado en cascada"
        timestamp created_at
        timestamp updated_at
    }

    TASK_FLASHES {
        bigint id PK
        bigint user_id FK
        string title
        text description "nullable"
        string status "pending | in_progress | completed"
        boolean is_important
        boolean is_urgent
        date due_date "nullable"
        timestamp completed_at "nullable"
        timestamp deleted_at "nullable (soft delete)"
        timestamp created_at
        timestamp updated_at
    }

    NOTES {
        bigint id PK
        bigint user_id FK
        string title
        text content "nullable"
        string noteable_type "nullable: Project | Task"
        bigint noteable_id "nullable"
        timestamp deleted_at "nullable (soft delete)"
        boolean deleted_with_parent "borrado en cascada"
        timestamp created_at
        timestamp updated_at
    }
```

## Relaciones en palabras

| Relación                                  | Tipo                        | Regla                                                                                                                       |
| ----------------------------------------- | --------------------------- | --------------------------------------------------------------------------------------------------------------------------- |
| User → Project                            | 1:N                         | Cada proyecto pertenece a un usuario                                                                                        |
| User → Task / TaskFlash / Note / Category | 1:N                         | Todos los registros pertenecen al usuario autenticado                                                                       |
| Project → Task                            | 1:N                         | **Toda tarea pertenece a exactamente un proyecto** (`project_id` obligatorio)                                               |
| Project ↔ Category                        | N:M                         | Un proyecto puede tener **0, 1 o varias** categorías; una categoría agrupa varios proyectos. Pivote `foku_category_project` |
| Note → Project / Task                     | 0..1 opcional (polimórfica) | `noteable_type` + `noteable_id` apuntan a un proyecto, una tarea o `null` (independiente). Nunca a TaskFlash                |
| TaskFlash → Task                          | Conversión                  | Al asignar un proyecto se crea la `Task` con los mismos campos + `project_id` y se elimina definitivamente la TaskFlash     |

## Papelera y borrado

| Entidad   | Soft delete | Papelera / restaurar | Borrado definitivo | Efecto en cascada                                                                                                   |
| --------- | ----------- | -------------------- | ------------------ | ------------------------------------------------------------------------------------------------------------------- |
| Task      | Sí          | Sí                   | Sí                 | Borra/restaura las notas ligadas a la tarea (`deleted_with_parent`)                                                 |
| Project   | Sí          | Sí                   | Sí                 | Borra/restaura sus tareas (`deleted_with_project`) y las notas del proyecto y de sus tareas (`deleted_with_parent`) |
| TaskFlash | Sí          | Sí                   | Sí                 | No tiene hijos. Al convertirse en Task se elimina definitivamente                                                   |
| Note      | Sí          | Sí                   | Sí                 | —                                                                                                                   |
| Category  | No          | No                   | Sí (permanente)    | Elimina filas de `foku_category_project`; los proyectos no se borran                                                |

**Regla de cascada:** al restaurar un proyecto o una tarea solo vuelven los registros borrados junto con él; los que ya estaban en la papelera individualmente antes permanecen allí. El borrado definitivo elimina también los registros asociados.

## Notas importantes

- Las **tareas no tienen categoría propia ni la heredan**; la categoría se consulta a través de `task → project → foku_categories`.
- **TaskFlash** funciona como estado previo de una tarea: no tiene `project_id` y sus campos son los mismos que `Task` salvo `project_id` y `deleted_with_project`.
- **Notas** no se relacionan con TaskFlash.
- Pendiente únicamente definir el **orden/alcance de implementación**; el modelo de datos está cerrado.
