# Decisiones y temas pendientes

> Actualizado el 2026-12-23 con el sistema de diseño de Foku (paleta, tipografía y tokens en Tailwind CSS). Decisiones confirmadas para el núcleo de tareas, proyectos, categorías, TaskFlash, Notas y papelera (2026-12-21).

## Decisiones y criterios confirmados

### Producto

- Producto de productividad **personal**.
- Público principal: estudiantes y freelancers.
- Código abierto, fomentando contribuciones.
- Primera etapa usada desde el navegador.
- **No** presentarlo como solución de trabajo en equipo.
- No impone una metodología única.
- Stack: Laravel + Inertia.js + React + TypeScript.
- MySQL es la base de datos del entorno actual.
- Proyecto en `D:\Proyectos\foku-app`.
- Las tareas conservan un único registro al mostrarse o modificarse desde distintas vistas.

### Autenticación y usuario

- **Registro e inicio de sesión desde el inicio**, con una base que permita escalar en el futuro.
- El documento original posponía la autenticación; la decisión actual la incluye en el producto desde el comienzo.
- El repositorio ya trae **Fortify** (registro, login, recuperación de contraseña, verificación, 2FA y passkeys), por lo que se reutiliza en lugar de crear un sistema desde cero.
- Las tareas se asocian al **usuario autenticado**.

### Tareas

- Campos confirmados: `title`, `description` (opcional), `status` (`pending`, `in_progress`, `completed`), `is_important`, `is_urgent`, `due_date` (opcional), `completed_at` (opcional) y timestamps.
- **Toda tarea pertenece a un proyecto** (`project_id` obligatorio, relación N:1).
- Las TaskFlash **no** son tareas sin proyecto: son una entidad separada que funciona como estado previo a convertirse en tarea.

### TaskFlash (Tareas rápidas / flash)

- Entidad separada: modelo `TaskFlash`, tabla `foku_task_flashes`.
- **Mismos campos que una tarea** (`title`, `description`, `status`, `is_important`, `is_urgent`, `due_date`, `completed_at`, `user_id`, timestamps) **excepto `project_id`** (y sin `deleted_with_project`).
- Conceptualmente es **más un estado** que una entidad final: al conectarla con un proyecto **se convierte en una tarea normal** (`Task`), igual a las demás.
- **Conversión:** al asignarle un proyecto se crea la tarea con los mismos datos y `project_id`; la TaskFlash **se elimina definitivamente** al convertirse (no se conserva registro de conversión ni aparece en papelera). El flujo se implementará en transacción.
- Tiene **soft deletes, papelera, restauración y borrado definitivo**, igual que las tareas.

### Notas

- Entidad separada: modelo `Note`, tabla `foku_notes`.
- Campos: `user_id`, `title`, `content`, timestamps y soft deletes (papelera, restauración y borrado definitivo).
- Pueden relacionarse con:
    - un **proyecto**,
    - una **tarea individual**,
    - o ser **independientes** (sin relación).
- Relación polimórfica opcional (un solo destino como máximo: proyecto, tarea o ninguno). **No se relacionan con TaskFlash.**
- **Borrado en cascada:** si se borra el proyecto o la tarea relacionada, sus notas se borran con él (soft delete). Al restaurar el proyecto o la tarea vuelven las notas borradas junto con él; las notas borradas individualmente antes permanecen en la papelera. Al borrar definitivamente el proyecto o la tarea, sus notas se eliminan definitivamente.

### Categorías y proyectos

- Los **proyectos pueden pertenecer a cero, una o varias categorías** (relación N:M; por ejemplo: freelance, empresa, familia, una categoría "vida" para tareas de la vida diaria).
- Las **categorías no usan papelera**: si se borra una categoría, se borra definitivamente (los proyectos asociados no se eliminan; solo se pierde la relación con esa categoría).
- Las **tareas no heredan categoría**: solo se conectan con su proyecto. La categoría de una tarea se conoce a través del proyecto al que pertenece.
- Una tarea pertenece a **un solo proyecto** (relación N:1).
- En los tableros de la app se pueden ver **todas las tareas al mismo tiempo** o **filtrar por proyecto**.

### Papelera

- **Tareas:** borrado lógico (_soft deletes_). La papelera permite **restaurar** y **borrar definitivamente**.
- **Proyectos:** funcionan igual (soft deletes, restaurar y borrado definitivo).
- Al borrar un proyecto se borran (soft delete) **todas las tareas asociadas**; al restaurarlo, **las tareas vuelven**.
- Al restaurar un proyecto **solo vuelven las tareas borradas junto con él**; las que ya estaban borradas individualmente antes permanecen en la papelera (marca `deleted_with_project` en la tarea).
- Al borrar definitivamente un proyecto se eliminan definitivamente sus tareas.
- **TaskFlash:** soft deletes, papelera, restauración y borrado definitivo.
- **Notas:** soft deletes, papelera, restauración y borrado definitivo.
- **Categorías:** sin soft deletes ni papelera; el borrado es permanente.

### Identidad visual y sistema de diseño

- **Sistema de diseño de Foku** en Figma (archivo `L2whSZxjOv7eqv8tQZvCbd`, nodo `5:124`) como referencia visual oficial.
- **Tipografía:** DM Sans en pesos 400, 500, 600 y 700, cargada con el plugin de fuentes de Laravel/Vite (`vite.config.ts`).
- **Colores semánticos:** roles `bg`, `paper`, `line`, `ink`, `sub`, `brand`, `accent`, `red`, `orange`, `green`, `blue` y `gold` (progreso e indicadores), más tintes de estado (`violet`, `rose`, `cream`, `soft`, `mint`, `sky`, `strong`) y colores fijos de marca e ilustración (`lilac`, `lightBg`, `white`). Los roles cambian de valor entre tema claro y oscuro; la tarjeta Pomodoro también adapta `lightInk` y `velo-nocturno` (en claro, tinta `#292550` sin velo; en oscuro, velo nocturno `#140f3db2` y tinta `#ffffff`). Para láminas de muestra que combinan ambos temas a la vez existen los tonos locales `.foku-focus-tone-light` y `.foku-focus-tone-dark`.
- **Tokens en Tailwind v4** (`resources/css/app.css`): variables crudas `--foku-*` por tema, alias de shadcn/ui apuntando a la paleta Foku, escala tipográfica (`text-title`, `text-metric`, `text-section`, `text-subtitle`, `text-body`, `text-control`, `text-action`, `text-meta`, `text-label`), radios de 6/8/10/12/16/24 px, espaciado base de 4 px (objetivo táctil de 44 px), breakpoints tablet 768 / laptop 1280 / escritorio 1440 px, sombra de tarjeta (`shadow-card`) y sombra de menús flotantes (`shadow-popover`). Incluye los tonos de interacción `muted`, `night` y `track`; `color/muted` se expone como `muted-ink` para no chocar con el `muted` de superficies de shadcn/ui.
- **Tintes en tema oscuro:** la lámina oscura de Figma no define `violet`, `rose`, `cream`, `soft`, `mint`, `sky`, `strong` ni `gold`; se derivan mezclando el color semántico sobre `paper` (o reutilizando el tono cálido de `orange` para `gold`) y quedan documentados en `app.css` para validarlos visualmente al construir las pantallas.

## Propuestas (no decisiones definitivas)

- AGPL como licencia.
- GitHub Releases y GitHub Actions para distribuir versiones.
- OAuth con PKCE y retorno local para integraciones.
- Herramientas concretas para empaquetar y ejecutar el servidor local.
- Incorporación de Gantt y otras metodologías como módulos.

## Decisiones pendientes

1. Establecer el alcance exacto de la primera versión funcional y el orden de implementación (tareas, proyectos, TaskFlash, Notas).
2. Resolver la estrategia de empaquetado de Laravel, PHP y MySQL para usuarios finales.
3. Elegir la licencia de código abierto.
4. Diseñar la experiencia de instalación, actualización y restauración.
5. Definir alcance y permisos de Gmail y Google Calendar.
6. Decidir qué herramientas de productividad se incorporan después del núcleo.

## Mantenimiento de la documentación

Actualizar cuando:

- Una funcionalidad pase de planificada a implementada.
- Se tome una decisión técnica pendiente.
- Se modifique el alcance del MVP.
- Se elija la licencia.
- Se concrete la estrategia de distribución.
- Se definan las integraciones externas.

Mantener la diferencia entre **implementado**, **planificado**, **propuesto** y **pendiente** para no prometer capacidades que la aplicación todavía no tiene.
