# Arquitectura, entorno y futuro técnico

## Stack seleccionado

| Capa                        | Tecnología | Responsabilidad                                                                       |
| --------------------------- | ---------- | ------------------------------------------------------------------------------------- |
| Backend                     | Laravel    | Lógica de negocio, rutas, controladores, validaciones y acceso a datos                |
| Frontend                    | React      | Interfaz y componentes interactivos                                                   |
| Lenguaje frontend           | TypeScript | Tipado estático y claridad                                                            |
| Integración                 | Inertia.js | Conectar Laravel con páginas React sin API REST separada para la navegación principal |
| Base de datos de desarrollo | MySQL      | Persistencia de tareas y demás información                                            |
| Herramientas frontend       | Vite       | Servidor de desarrollo y compilación de recursos                                      |
| Control de versiones        | Git        | Historial y trabajo colaborativo                                                      |
| Repositorio previsto        | GitHub     | Publicación del código y participación comunitaria                                    |

### Responsabilidades

- **Laravel:** rutas, solicitudes, lógica de negocio, modelos y relaciones Eloquent, validaciones, acceso a BD y entrega de datos a React vía Inertia.
- **React:** interfaces, componentes, interacciones, presentación de tareas, formularios, filtros y vistas de productividad.
- **TypeScript:** tipos en React, detección temprana de errores y mantenibilidad.
- **Inertia.js:** conecta rutas/controladores Laravel con páginas React; navegación moderna sin arquitectura separada para el flujo principal.

### ¿React Router?

No se considera necesario: Laravel maneja las rutas principales e Inertia gestiona la navegación entre páginas.

## Base de datos

- **MySQL** es la BD seleccionada para el entorno de desarrollo actual (enfoque relacional y escalable).
- SQLite se propuso antes para distribución local sencilla, pero **no** es la decisión actual del entorno de desarrollo.
- La estrategia definitiva para empaquetar/distribuir la BD con la aplicación está por resolver; no asumir que la configuración de desarrollo es la solución de instalación para usuarios finales.

## Entorno de desarrollo actual (según documento)

- Sistema operativo: Windows.
- Carpeta del proyecto: `D:\Proyectos\foku-app`.
- Entorno local: MAMP (`C:\MAMP`), PHP 8.3.
- Base de datos: MySQL, puerto `3306`, base `foku_app`.
- Framework: Laravel. Frontend: React + TypeScript. Integración: Inertia.js. Git inicializado.

Estado confirmado en el documento: proyecto Laravel creado, Git inicializado, acceso a MySQL vía MAMP configurado y conexión funcionando. Esto confirma el entorno, no que las funcionalidades de Foku estén implementadas.

### Ejecución en desarrollo

- Laravel ejecuta el backend y atiende las rutas.
- Vite ejecuta el servidor de desarrollo del frontend.
- MySQL (desde MAMP) almacena los datos.

MAMP da el entorno PHP/MySQL pero no reemplaza las herramientas de Laravel y Vite. La forma definitiva de ejecutar y empaquetar para usuarios finales forma parte del trabajo de distribución.

## Seguridad y privacidad

El enfoque local reduce la dependencia de un servicio central, pero no elimina medidas de seguridad:

- Validar y sanear datos recibidos.
- Aplicar protecciones de Laravel contra solicitudes no autorizadas y ataques comunes.
- Gestionar sesiones correctamente cuando se incorpore autenticación.
- Proteger credenciales y tokens de integraciones externas.
- No exponer secretos en frontend ni en el repositorio.
- Mantener copias de seguridad recuperables.
- Permisos mínimos para integraciones con Google.
- Documentar qué datos se almacenan localmente y cuáles se envían a servicios externos.

La política de almacenamiento y sincronización debe documentarse antes de lanzar integraciones externas.

## Integraciones futuras (visión, no funcionalidad actual)

### Google Calendar

Consultar y gestionar eventos desde Foku; relacionar tareas con fechas y bloques de tiempo; planificar desde un mismo lugar; reducir el cambio de aplicaciones.

### Gmail

Consultar correos, acceder a conversaciones, relacionar mensajes con tareas/proyectos y convertir información de un correo en actividad de seguimiento.

### Consideraciones técnicas

- API oficiales de Gmail y Google Calendar.
- Proyecto y credenciales en Google Cloud.
- OAuth 2.0 con _scopes_ mínimos y justificados.
- Gestión segura de tokens de acceso y actualización; errores, revocación y expiración.
- Se consideraron PKCE y flujo de retorno local (_loopback_) para app local; implementación exacta por diseñar y validar.
- Las integraciones deben ser **opcionales**: Foku sigue siendo útil sin conectar Google.

## Distribución e instalación (futuro)

Objetivo: que una persona sin conocimientos de programación instale y use Foku desde el navegador, sin instalar manualmente PHP, Composer, Node.js ni configurar MySQL.

Requisitos deseados:

- Instalación guiada o automatizada y configuración inicial sencilla.
- Inicio/detención comprensible del servicio local.
- Acceso desde el navegador.
- Actualizaciones guiadas y migraciones controladas.
- Copias de seguridad y restauración.
- Documentación para problemas habituales.

### Actualizaciones y respaldos

No deben sobrescribir datos del usuario: comprobar versión, informar cambios, respaldar antes de modificar la BD, ejecutar migraciones, verificar arranque y definir recuperación ante fallo. El sistema concreto está sin cerrar.

### GitHub Releases y Actions

Considerados para publicar versiones estables y distribuir paquetes/instaladores, y automatizar parte del proceso. Dirección posible, no implementación terminada.

### Escritorio

La primera etapa se limita al navegador; una app de escritorio podría evaluarse cuando el producto y su distribución local maduren.

## Código abierto y comunidad

Foku se plantea como proyecto open source en GitHub. Objetivos: código revisable, reportes de errores y sugerencias, contribuciones, compartir mejoras y evitar depender de un modelo comercial cerrado.

Documentación necesaria progresivamente: descripción del proyecto, requisitos técnicos, instalación para desarrollo, uso/instalación para usuarios finales, guía de contribución, convenciones de código, registro de cambios, reporte de errores y hoja de ruta.

### Licencia — pendiente

La licencia definitiva no está confirmada. Se consideró **AGPL** como posible alternativa, pero **no debe presentarse como ya elegida**. Preocupación concreta: evitar que una empresa tome el proyecto, lo modifique y ofrezca una versión derivada como servicio sin las obligaciones esperadas. Antes de publicar una versión estable hay que comparar licencias y decidir obligaciones para redistribución o servicio.
