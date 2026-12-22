# Estado actual del repositorio

> Este archivo refleja el estado real del código y complementa la documentación de producto (que describe dirección y planificación). Actualizarlo cuando se implementen o cambien funcionalidades. Última revisión: 2026-12-21.

## Implementado en el código

- Laravel 13 + Inertia v3 + React 19 + TypeScript + Vite (proyecto único, no monorepo).
- Starter kit con autenticación mediante **Fortify**: registro, restablecimiento de contraseña, verificación de email, 2FA y passkeys.
- Páginas existentes: `welcome`, `dashboard`, auth (`auth/*`) y ajustes (`settings/*`).
- Controladores de ajustes: `ProfileController` y `SecurityController`.
- Layouts, componentes UI (shadcn/Radix), Tailwind v4 y Wayfinder configurados.
- Modelo `User` y migraciones base (users, cache, jobs, passkeys, 2FA).
- Tests con Pest 4; `phpunit.xml` fuerza SQLite `:memory:`, cache/session array, queue sync y mail array.
- Calidad: Pint, PHPStan/Larastan nivel 7, `vp check` y `tsc --noEmit`; CI vía `composer ci:check`.

## Entorno

- `.env` local apunta a MySQL (`DB_CONNECTION=mysql`, base `foku_app`, puerto `3306`), coherente con el documento.
- Base de datos de tests: SQLite en memoria.
- Documentación base: `AGENTS.md` (convenciones y comandos) y esta carpeta `docs/`.

## No implementado todavía (núcleo de Foku)

- Modelos, migraciones y CRUD de **tareas** (incluidos campos confirmados, `project_id` obligatorio y soft deletes).
- **TaskFlash** como entidad separada (`TaskFlash` / `task_flashes`), con campos de tarea salvo `project_id`, papelera y conversión a tarea al asignarle un proyecto (la TaskFlash se elimina definitivamente al convertir).
- **Notas** como entidad separada (`Note` / `notes`) con papelera, relacionables opcionalmente con un proyecto o tarea o independientes, con borrado/restauración en cascada con su proyecto o tarea.
- **Papelera** de tareas, proyectos, TaskFlash y Notas con restauración y borrado definitivo (categorías sin papelera).
- Modelo, migraciones y CRUD de **proyectos** y **categorías** (N:M proyecto↔categoría mediante pivote; las tareas no heredan categoría; categorías opcionales y con borrado definitivo sin papelera), con papelera en cascada en proyectos (borrar/restaurar/borrar definitivamente sus tareas; al restaurar solo vuelven las tareas borradas con el proyecto) y vistas globales o filtradas por proyecto.
- Asociación de tareas al usuario autenticado (el modelo `User` y Fortify ya existen).
- **Filtros y búsquedas** de tareas.
- Vistas **Eisenhower** y **Kanban**.
- Form Requests y validaciones específicas de dominio.
- Bandeja de entrada, próximas acciones y revisión de pendientes (GTD simplificado).
- Time Blocking, Pomodoro, Ivy Lee, Gantt.
- Integraciones Gmail / Google Calendar.
- Distribución, instalador, actualizaciones y respaldos.

## Discrepancias a tener en cuenta

- El documento original posponía la autenticación; **decisión actual (2026-12-21): registro e inicio de sesión desde el inicio**, reutilizando Fortify. Las tareas se asociarán al usuario autenticado.
- El documento menciona MySQL/MAMP como entorno actual; `AGENTS.md` describe SQLite como valor por defecto del proyecto y `.env` local usa MySQL. Los tests siempre usan SQLite en memoria.
- La licencia del `composer.json` sigue siendo `MIT` del starter kit; la licencia definitiva del proyecto está pendiente de decisión.

## Próximo paso según la hoja de ruta

Fase 1: **CRUD de tareas** (rutas, controladores, modelos, migraciones), respetando la regla de fuente única de información, soft deletes con papelera y la arquitectura Laravel + Inertia + React existente. **No iniciar hasta cerrar las decisiones pendientes del modelo** (ver [decisiones.md](decisiones.md)).
