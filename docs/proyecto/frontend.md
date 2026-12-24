# Ruta de trabajo del frontend

> Estado: **planificado** (actualizado el 2026-12-23; base visual de la Etapa 0 implementada). El backend del núcleo está implementado y probado; el frontend de Foku todavía no tiene páginas de dominio. Este documento ordena el trabajo del frontend sin comprometer fechas. Actualizar el estado de cada etapa cuando avance.

## Objetivo y alcance

Construir las páginas React que consumen los props Inertia que ya devuelven los controladores, manteniendo una sola fuente de verdad: **una tarea es el mismo registro en lista, Kanban y Eisenhower**; las vistas no duplican datos ni mantienen copias locales.

Incluido en esta ruta:

- Navegación y shell de la aplicación para los módulos de Foku.
- CRUD y papeleras de proyectos, categorías, tareas, TaskFlash y Notas.
- Filtros y búsqueda de tareas en la UI.
- Vistas Kanban y Eisenhower conectadas a sus endpoints.
- Estados vacíos, de carga, de error y confirmaciones de acciones destructivas.
- Revisión final de accesibilidad, responsive, modo oscuro y calidad.

Fuera de esta ruta (no implementar sin pedido explícito):

- GTD simplificado, Time Blocking, Pomodoro, Ivy Lee, Gantt, integraciones y distribución.
- Nuevos endpoints o cambios de modelo de datos, salvo bloqueo real detectado durante el frontend; en ese caso documentarlo antes.
- Dependencias nuevas sin aprobación previa (por ejemplo, librerías de drag & drop o de testing frontend).

## Punto de partida

- **Stack:** Laravel 13 + Inertia v3 + React 19 + TypeScript estricto + Tailwind v4 + Vite Plus (`vp`).
- **Páginas existentes:** `welcome`, `dashboard` (placeholder), auth (`auth/*`) y ajustes (`settings/*`). No existen aún `projects/*`, `categories/*`, `tasks/*`, `task-flashes/*` ni `notes/*`.
- **Base reutilizable:** layouts (`AppLayout`, `SettingsLayout`, `AuthLayout`), shell con sidebar, componentes `components/ui` (shadcn/Radix), `useFlashToast` conectado en `sonner`, `cn`, Wayfinder y modo claro/oscuro.
- **Backend listo:** CRUD, papeleras y cascadas, conversión de TaskFlash, filtros/búsqueda de tareas y endpoints Kanban/Eisenhower. Todos los controladores devuelven props Inertia preparados para React y flashes de toast.
- **Layouts:** se eligen centralmente en `resources/js/app.tsx` por nombre de página; las páginas nuevas bajo `projects/`, `categories/`, `tasks/`, `task-flashes/` y `notes/` usarán `AppLayout` por defecto.
- **Wayfinder:** genera `resources/js/routes`, `resources/js/actions` y `resources/js/wayfinder` (ignorados por Git). No editar esos archivos; importar desde `@/routes` y `@/actions` y usar variantes `.form()` con `<Form>` cuando aplique.

## Principios de implementación

1. **Props como contrato:** tipar los props de cada página en `resources/js/types/` y exportarlos desde `types/index.ts`. No hacer `fetch` adicional ni duplicar estado del servidor.
2. **Wayfinder siempre:** nada de URLs escritas a mano; usar las funciones generadas por Wayfinder para navegación, formularios y acciones.
3. **Formularios Inertia:** usar `<Form>`/`useForm` de Inertia v3, mostrar errores de validación del backend y dejar que los flashes de toast comuniquen éxito/error.
4. **Confirmaciones:** toda acción destructiva (mover a papelera, restaurar, borrar definitivamente, convertir TaskFlash) pide confirmación y explica sus consecuencias (por ejemplo, cascada de tareas y notas en proyectos).
5. **Reutilización:** componentes compartidos para encabezados, estados vacíos, badges de estado/importancia/urgencia, selector de proyecto, filtros de tareas, acciones de papelera y diálogos de confirmación. Los primitivos de `components/ui` se reutilizan; no se editan sus convenciones de lint.
6. **Una tarea, varias vistas:** Kanban, Eisenhower y la lista reutilizan los mismos componentes de tarjeta/acciones y actualizan la tarea mediante los endpoints existentes (`tasks.status` o `tasks.update` parcial).
7. **Calidad por etapa:** al cerrar cada etapa ejecutar `npm run check`, `npm run types:check`, `npm run build` y `composer test` (o el test relevante) y actualizar la documentación de estado.
8. **Sin sorpresas de backend:** si una pantalla necesita un prop o endpoint que no existe, se anota como bloqueo y se decide con el usuario antes de tocarlo.

## Etapas de trabajo

### Etapa 0 — Fundaciones del frontend y navegación (parcialmente implementado)

Objetivo: preparar la base compartida antes de construir módulos.

**Implementado (2026-12-23):** sistema de diseño de Foku aplicado en `resources/css/app.css` (variables `--foku-*` claro/oscuro, alias de shadcn/ui, escala tipográfica DM Sans, radios, espaciado, breakpoints y sombras `shadow-card`/`shadow-popover`) y fuente DM Sans cargada en `vite.config.ts` (400–700); el fondo base de `app.blade.php` usa los colores del tema. Ver [decisiones.md](decisiones.md).

También se implementaron los **componentes base del sistema de diseño** en `resources/js/components/foku/`: `FokuButton` (primario/secundario/terciario), `FokuInput`, `FokuSelect`, `FokuCheckbox`, `FokuPriorityBadge`, `FokuTaskStatusBadge`, `FokuNavItem`, `FokuProgress` (con tonos `brand`, `green`, `blue` y `gold`, y etiqueta opcional), `FokuProjectCard`, `FokuTaskCard` (checkbox controlado o no controlado y estado completada con tachado), `FokuToast` (éxito/error con cierre), `FokuTooltip` (burbuja estática o Radix con `trigger`), `FokuContextMenu` (acciones con navegación por teclado), `FokuEmptyState` (con acción), `FokuTaskDetailPanel` (panel lateral de detalle/edición con checkbox, descripción, filas de propiedades, notas editables y acciones), `FokuNewTaskModal` (modal de creación con título y descripción editables, propiedades rápidas y acciones), `FokuProjectPicker` (selector de proyecto con opción seleccionada, iconos por tono y navegación con flechas/Inicio/Fin), `FokuSidebar` (barra lateral de escritorio con identidad/marca, buscador con atajo, menú principal con badges, sección Organización con Categorías desplegable, proyectos recientes con tonos por color, preferencias, avatar y perfil; callbacks de navegación y estados activos), `FokuTopbar` (barra superior con icono y título de página, botón Enfoque, notificaciones con punto condicional y botón «Nueva tarea») y `FokuPomodoroCard` (tarjeta de presentación del Pomodoro con la ilustración de paisaje reutilizable, estados `idle`/`running`, tonos `auto`/`light`/`dark` —los tonos locales permiten combinar ambos temas en una misma lámina—, tiempo y botón «Iniciar enfoque»/«Pausar»; **no** implementa el temporizador), junto con `FokuBrand` (marca y nombre; tamaño `default` 31/39 y `compact` para la barra lateral), `FokuAvatar` (36×36, radio 18, con fallback de iniciales) y `FokuFocusLandscape` (paisaje 400×188 con cielo `#EAE8FF` incluido); `FokuSidebar` reutiliza `FokuBrand` y `FokuAvatar`. Los iconos de todas las láminas viven en `icons.tsx` como SVG inline con `currentColor` (incluye `FokuPauseIcon`; salvo la marca, el punto de notificaciones y la ilustración, con tokens/colores propios). `cn` extiende `tailwind-merge` con los tokens tipográficos Foku (`text-title`, `text-action`, `text-control`...) para que no se confundan con colores. Los controles usan estados normal/hover/focus/active/disabled/loading y tokens semánticos; `FokuSelect` usa Radix Select con un menú desplegable propio estilizado con tokens Foku (panel `paper` con borde `line`, radio de 12 px y sombra de tarjeta; opciones de 40 px con hover/foco en `soft`, opción seleccionada en `violet`/`accent-strong` con check, opción deshabilitada en `muted-ink`, scroll y navegación por teclado). La página temporal `design-system` (ruta pública `/design-system`, sin layout) reproduce las láminas «Controles e interacción», «Tarjetas y mensajes», «Crear y editar», «Navegación · Escritorio», «Foku · Identidad y recursos» y «Enfoque · Temas y estados» en claro y oscuro solo para validación visual; no es una página de dominio. El avatar de ejemplo de la lámina de navegación se guarda en `resources/js/assets/foku/avatar-lucia.png` (144×144).

Pendiente de esta etapa:

- Organizar tipos por dominio en `resources/js/types/` (`task`, `project`, `category`, `task-flash`, `note`, `filters`) y exportarlos desde `types/index.ts`.
- Crear el resto de componentes compartidos de presentación y formulario: encabezado de página, diálogo de confirmación destructiva, campo de formulario con error, selector de proyecto, barra de acciones de papelera y variantes de dominio de las tarjetas y avisos.
- Definir el patrón visual de páginas de listado, formulario y papelera para que todos los módulos sean consistentes.
- Integrar `FokuSidebar` y `FokuTopbar` (componentes base ya disponibles en `/design-system`) en el shell real de la aplicación (layout/sidebar actual) con la navegación de Foku (secciones o grupos para Tareas, Kanban, Eisenhower, TaskFlash, Proyectos, Categorías, Notas y accesos a papelera), estado activo y breadcrumbs. `FokuPomodoroCard` queda como componente de presentación; el temporizador Pomodoro sigue fuera de alcance.
- Verificar que el layout de la app funcione en móvil/escritorio, modo claro/oscuro y con los toasts existentes.

Criterio de cierre: navegación y componentes base disponibles; `vp check` y `tsc --noEmit` sin errores.

### Etapa 1 — Categorías (planificado)

Objetivo: CRUD completo de categorías (sin papelera).

- `categories/index`: listado con nombre y contador `projects_count`, acciones editar/eliminar.
- `categories/create` y `categories/edit`: formulario de nombre con errores de validación.
- Eliminar: confirmación indicando que es **definitivo** y que solo desvincula proyectos, sin borrarlos.
- Props: `categories` en índice; `category` en edición.

Criterio de cierre: CRUD usable contra el backend existente y verificado en navegador.

### Etapa 2 — Proyectos y su papelera (planificado)

Objetivo: CRUD de proyectos, relación N:M con categorías y papelera en cascada.

- `projects/index`: listado con descripción y categorías, acciones editar/eliminar.
- `projects/create` y `projects/edit`: formulario de nombre, descripción y selección múltiple de categorías propias; estados vacíos si no hay categorías.
- Eliminar: confirmación que advierte que las tareas y notas del proyecto se mueven a la papelera con él.
- `projects/trash`: listado de proyectos borrados, restaurar y borrar definitivamente con confirmaciones que expliquen la cascada y que restaurar solo devuelve lo borrado junto con el proyecto.
- Props: `projects` (índice/trash), `categories` (opciones en create/edit), `project` (edit).

Criterio de cierre: CRUD, papelera y cascada visibles y coherentes con los mensajes del backend.

### Etapa 3 — Tareas: lista, formulario, filtros y papelera (planificado)

Objetivo: gestionar tareas y preparar los componentes que reutilizarán Kanban y Eisenhower.

- `tasks/index`: listado con proyecto, título, estado, importancia/urgencia y fecha de vencimiento; acciones editar, cambiar estado rápido, eliminar y acceder a Kanban/Eisenhower/papelera.
- **Filtros y búsqueda:** sincronizar con el query string (`search` con debounce, `status`, `project_id`, `is_important`, `is_urgent`, `due_date_from`, `due_date_to`), botón de limpiar filtros y conservación de filtros al cambiar de vista. Usar `router.get(tasks.index(), ...)` con `preserveState`/`replace` según convenga; el backend devuelve `filters` normalizados y `projects` propios activos.
- `tasks/create` y `tasks/edit`: formulario con proyecto obligatorio (selector de proyectos activos), título, descripción, estado, importancia, urgencia y fecha de vencimiento. El backend gestiona `completed_at` automáticamente.
- Cambio de estado rápido con `PATCH tasks.status` (actualiza `completed_at` en backend y redirige atrás).
- `tasks/trash`: listado con proyecto, título, estado y fecha de borrado; restaurar y borrar definitivamente con confirmación. Las tareas borradas con su proyecto no aparecen aquí (se gestionan desde la papelera del proyecto).
- Props: `tasks` + `filters` + `projects` (índice), `projects` (create), `task` + `projects` (edit), `tasks` (trash).

Criterio de cierre: crear, editar, filtrar, cambiar estado, borrar, restaurar y eliminar definitivamente tareas desde la UI.

### Etapa 4 — Vistas de productividad: Kanban y Eisenhower (planificado)

Objetivo: consumir los endpoints agrupados reutilizando tareas, filtros y acciones.

- **Kanban (`tasks/kanban`):** tres columnas con claves `pending`, `in_progress` y `completed` (siempre visibles, aunque estén vacías), tarjetas con datos de tarea y proyecto, contador por columna. Mover una tarea entre columnas mediante `PATCH tasks.status` actualizando el mismo registro. Filtros compartidos con la lista (incluida la vista global o por proyecto).
- **Eisenhower (`tasks/eisenhower`):** cuatro cuadrantes (`important_urgent`, `important_not_urgent`, `not_important_urgent`, `not_important_not_urgent`) siempre visibles, con etiquetas claras de cada cuadrante. Cambiar importancia/urgencia mediante `PATCH tasks.update` parcial (solo los campos modificados). Filtros compartidos.
- Drag & drop en Kanban queda como **decisión pendiente**: la primera versión puede usar acciones de estado (menú/selector) sin añadir dependencias; si se quiere arrastrar, decidir entre HTML5 nativo o librería aprobada.
- Props: `columns` o `quadrants` + `filters` + `projects`.

Criterio de cierre: ambas vistas muestran los mismos registros que la lista, respetan filtros y actualizan estado/prioridad sin duplicar tareas.

### Etapa 5 — TaskFlash y conversión a tarea (planificado)

Objetivo: gestionar tareas rápidas y convertirlas en tareas normales.

- `task-flashes/index`: listado con título, estado, prioridad, vencimiento; acciones editar, cambiar estado, eliminar y **convertir a tarea**.
- Conversión: diálogo/formulario para elegir un proyecto propio activo y confirmar; enviar `POST task-flashes/{taskFlash}/convert`. El backend crea la tarea, elimina definitivamente la TaskFlash y redirige a `tasks/edit`; la UI debe reflejar que la TaskFlash ya no existe.
- `task-flashes/create` y `task-flashes/edit`: formulario con los campos de tarea excepto proyecto; el índice dispone de `projects` para la conversión.
- `task-flashes/trash`: restaurar y borrar definitivamente con confirmación.
- Sin relación con Notas (regla del modelo).

Criterio de cierre: CRUD, papelera y conversión funcionando con redirección a la edición de la tarea creada.

### Etapa 6 — Notas (planificado)

Objetivo: CRUD de notas independientes o vinculadas a proyecto/tarea.

- `notes/index`: listado con título, resumen de contenido y destino (`noteable` con `type` y `label`, o indicación de nota independiente); acciones editar/eliminar.
- `notes/create` y `notes/edit`: formulario de título y contenido, más selector de destino con opciones **independiente**, **proyecto** o **tarea**; al elegir destino, seleccionar el registro entre los proyectos/tareas propios activos que envía el backend (`noteable_type` como `project`/`task`, `noteable_id`). En edición, precargar el destino actual.
- `notes/trash`: listado, restaurar y borrar definitivamente con confirmación. Las notas borradas en cascada con su proyecto/tarea no aparecen aquí ni se gestionan individualmente (el backend lo impide).
- Props: `notes` (índice/trash), `projects` + `tasks` (create/edit), `note` (edit) con `noteable_type`, `noteable_id` y `noteable`.

Criterio de cierre: crear/editar notas con y sin destino, borrar/restaurar y ver el destino correctamente.

### Etapa 7 — Dashboard y pulido final (planificado)

Objetivo: cerrar la experiencia y dejar la app lista para uso diario.

- **Dashboard:** hoy es un placeholder. Decidir si se convierte en un panel de accesos rápidos y resúmenes simples usando endpoints existentes, o si se pospone hasta definir un endpoint de resumen con props diferidas (`Inertia::defer`). No inventar backend nuevo sin pedido.
- Revisión transversal de accesibilidad (foco, teclado, etiquetas), responsive, modo oscuro, estados vacíos/carga/error, textos consistentes y confirmaciones destructivas.
- Revisión de que todas las páginas tienen metadata (`Page.layout` con breadcrumbs/título/descripción) y navegación activa correcta.
- Ejecutar `npm run check`, `npm run types:check`, `npm run build` y `composer ci:check`; probar manualmente cada flujo en navegador.
- Actualizar `estado-actual.md`, `funcionalidades.md`, `roadmap.md` y este documento con el estado real.

## Contrato backend de referencia

| Módulo     | Páginas Inertia                                                  | Rutas principales                               | Props principales                                              |
| ---------- | ---------------------------------------------------------------- | ----------------------------------------------- | -------------------------------------------------------------- |
| Categorías | `categories/index`, `create`, `edit`                             | `categories.*`                                  | `categories`, `category`                                       |
| Proyectos  | `projects/index`, `create`, `edit`, `trash`                      | `projects.*`                                    | `projects`, `project`, `categories` (opciones)                 |
| Tareas     | `tasks/index`, `create`, `edit`, `trash`, `kanban`, `eisenhower` | `tasks.*`                                       | `tasks`, `task`, `filters`, `projects`, `columns`, `quadrants` |
| TaskFlash  | `task-flashes/index`, `create`, `edit`, `trash`                  | `task-flashes.*` (incluye `convert` y `status`) | `taskFlashes`, `taskFlash`, `projects` (índice)                |
| Notas      | `notes/index`, `create`, `edit`, `trash`                         | `notes.*`                                       | `notes`, `note`, `projects`, `tasks`                           |

Los flashes de toast (`Inertia::flash('toast', ...)`) ya se muestran con `useFlashToast`; las acciones redirigen a índice, papelera o `tasks.edit` según el caso.

## Decisiones pendientes antes de avanzar

1. **Idioma de la interfaz:** el starter kit y los mensajes del backend están en inglés; definir si Foku se muestra en español, inglés o con traducciones.
2. **Crear/editar como páginas o modales:** el backend ya expone páginas `create`/`edit`; se recomienda usarlas inicialmente para simplificar y evaluar modales después.
3. **Drag & drop en Kanban:** decidir si la primera versión usa acciones de estado y si más adelante se añade arrastre nativo o una dependencia aprobada.
4. **Alcance del dashboard:** accesos rápidos con datos existentes o esperar a un endpoint de resumen con props diferidas.
5. **Testing frontend:** no hay runner de tests JS configurado; si se quiere automatizar, proponer herramienta y pedir aprobación antes de añadir dependencias.
6. **Identidad visual:** **tokens resueltos e implementados** (sistema de diseño de Figma aplicado en `app.css` y DM Sans). Los iconos, la marca y la ilustración del Pomodoro ya están integrados como SVG inline en los componentes base, y el avatar de ejemplo en `resources/js/assets/foku/avatar-lucia.png`. Queda pendiente integrar el resto de assets definitivos al construir las pantallas.
