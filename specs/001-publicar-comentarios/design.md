# design.md — App de Comentarios

<!-- Alumno: Martin Dominguez -->
<!-- specs/001-publicar-comentarios/requirements.md -->
<!-- v0.5: alineado con la arquitectura real del proyecto base (Semana 1): API REST JSON + PDO + fetch -->

## 1. Arquitectura general
El sistema se organiza en tres capas lógicas sobre PHP nativo sin framework, respetando la estructura existente del proyecto (`api/` + `css/` + `js/` + `sql/`):

- **Presentación:** `index.html` estático + `css/style.css` + `js/app.js` (Vanilla JS). El navegador obtiene y envía datos mediante `fetch` con JSON y renderiza el DOM en el cliente.
- **Aplicación (API REST):** endpoints PHP en `api/` que reciben y devuelven JSON (`Content-Type: application/json`), validan las reglas de negocio y deciden el código HTTP.
- **Persistencia:** MySQL accedido con `PDO` (`ERRMODE_EXCEPTION`, `charset=utf8mb4`), con credenciales centralizadas en `config.php`.

La comunicación es asíncrona desde el navegador (`fetch`) y síncrona en el servidor, alrededor de una única conversación global (D-07), sin sesiones ni actualización en tiempo real.

## 2. Decisiones técnicas (ADR)

### D-01 — Persistencia en MySQL con dos tablas relacionadas
- Contexto: Se necesita guardar comentarios y respuestas de forma permanente, con relaciones claras y consultas ordenadas por fecha. El proyecto ya tiene la tabla `comments`.
- Decisión: Mantener la tabla existente `comments` (`id`, `author`, `content`, `created_at`) y agregar `replies` (`id`, `comment_id` FK a `comments.id`, `author`, `content`, `created_at`), ambas en InnoDB / `utf8mb4_unicode_ci`, con índice en `replies(comment_id, created_at)`. El comportamiento `ON DELETE` de la FK queda pendiente (§5).
- Alternativas consideradas: Archivos JSON o CSV; tabla única autorreferenciada (descartada porque permitiría anidar respuestas y contradice D-03); renombrar las tablas al español (descartado para no romper el código existente).
- Justificación: Las relaciones son fijas y de un solo nivel; la clave foránea garantiza integridad referencial y se reutiliza el esquema ya desplegado en XAMPP.
- Requisito relacionado: RN-003 · RN-006 · RN-007 · F-COM-001 · F-COM-002 · F-RES-001

### D-02 — Validaciones en el servidor (PHP)
- Contexto: Los criterios de aceptación exigen rechazar contenidos inválidos (vacíos, solo espacios, fuera de rango de longitud, autor inválido o comentario padre inexistente).
- Decisión: Ejecutar todas las validaciones en PHP antes de persistir, en funciones reutilizables de `api/validation.php` compartidas por `api/comments.php` y `api/replies.php`: recortar espacios Unicode al inicio y al final, medir longitud con `mb_strlen` en UTF-8 y respetar el orden autor → contenido vacío → mínimo → máximo → existencia del padre. Errores de validación responden `422`, padre inexistente `404`, siempre con `{"success": false, "error": "<mensaje literal de requirements.md §7>"}`. El cliente solo aporta ayuda visual (HTML5 y Vanilla JS) y muestra el `error` recibido.
- Alternativas consideradas: Solo validación en el navegador; validación duplicada en cliente y servidor como fuente de verdad.
- Justificación: El cliente puede ser manipulado (incluso llamando a la API sin pasar por la interfaz); validar siempre en el backend es la única forma de garantizar RN-001 a RN-008.
- Requisito relacionado: RN-001 · RN-002 · RN-005 · RN-006 · RN-008 · F-COM-001 · CA-2 a CA-5 · F-RES-001 · CA-2, CA-3, CA-5, CA-6

### D-03 — Respuestas de un solo nivel (sin anidamiento)
- Contexto: El dominio prohíbe responder a una respuesta (RN-004).
- Decisión: La tabla `replies` solo referencia `comments.id`; `api/replies.php` solo acepta un `comment_id` que exista en `comments`; `js/app.js` solo dibuja el botón/formulario "Responder" en comentarios principales, nunca dentro de una respuesta.
- Alternativas consideradas: Árbol de comentarios con profundidad ilimitada; profundidad máxima configurable.
- Justificación: Simplifica el modelo de datos, las consultas y la interfaz cumpliendo exactamente el alcance de la v1.
- Requisito relacionado: RN-004 · F-RES-001 · CA-4

### D-04 — Autor como texto libre (sin autenticación)
- Contexto: No existen usuarios registrados; el autor es únicamente un nombre visible.
- Decisión: Solicitar el campo `author` como texto libre en cada formulario de comentario o respuesta, sin entidad Usuario ni sesiones.
- Alternativas consideradas: Sistema de login mínimo; publicación anónima sin nombre de autor.
- Justificación: Mantiene el alcance mínimo y evita gestión de usuarios fuera de alcance.
- Requisito relacionado: RN-003 · RN-005 · F-COM-001 · F-RES-001

### D-05 — Ordenamiento del listado y forma de la respuesta JSON
- Contexto: Primero los comentarios más recientes; las respuestas se leen cronológicamente.
- Decisión: `GET api/comments.php` ordena comentarios con `ORDER BY created_at DESC, id DESC`, carga todas las respuestas en una única consulta con `ORDER BY created_at ASC, id ASC`, las agrupa en PHP y las devuelve anidadas: `{"success": true, "comments": [{ "id", "author", "content", "created_at", "replies": [ ... ] }]}`.
- Alternativas consideradas: Un `fetch` por comentario para pedir sus respuestas (N+1); endpoint `GET api/replies.php` separado.
- Justificación: Una sola petición desde el navegador y dos consultas en total, sin problema N+1.
- Requisito relacionado: F-COM-002 · CA-1 · CA-3

### D-06 — Seguridad de entrada y salida
- Contexto: La aplicación recibe texto libre de usuarios sin autenticar y lo muestra a todos los lectores.
- Decisión: Usar exclusivamente sentencias preparadas de `PDO` (`prepare` + `execute`) para toda consulta con datos del usuario. La API devuelve el texto crudo en JSON y el escape se hace en el cliente al renderizar (`escapeHtml` / `textContent`, nunca interpolar texto de usuario en `innerHTML` sin escapar); los saltos de línea se muestran con CSS `white-space: pre-line`. Ante errores de base se responde `500` con un mensaje genérico, sin detalles técnicos.
- Alternativas consideradas: Escape manual de cadenas SQL; escapar con `htmlspecialchars` en el servidor (descartado: la API devuelve datos, no HTML, y causaría doble escape).
- Justificación: Las sentencias preparadas y el escape contextual en el punto de renderizado son la defensa estándar contra inyección SQL y XSS.
- Requisito relacionado: RN-001 · RN-002 · F-COM-001 · F-RES-001

### D-07 — Conversación única global (sin entidad Artículo)
- Contexto: Los requisitos no contemplan múltiples artículos.
- Decisión: Una única conversación global sin tabla `articles` ni columna `article_id`; todos los comentarios se muestran en `index.html`.
- Alternativas consideradas: Un `article_id` fijo en cada comentario; una entidad Artículo completa.
- Justificación: Evita complejidad innecesaria en v1, dejando abierta una migración futura.
- Requisito relacionado: F-COM-002 · CA-1

### D-08 — Generación y formato de la fecha
- Contexto: La marca temporal no debe depender del reloj del cliente (RN-007) y se muestra como `dd/mm/aaaa hh:mm`.
- Decisión: La fecha la genera MySQL (`DEFAULT CURRENT_TIMESTAMP` en la columna, o `NOW()` en el `INSERT` como ya hace el código existente); la API nunca lee una fecha enviada por el cliente. La API devuelve `created_at` como `YYYY-MM-DD HH:MM:SS` y `js/app.js` la formatea a `dd/mm/aaaa hh:mm` partiendo la cadena (sin `new Date()`, para evitar desfasajes de zona horaria del navegador).
- Alternativas consideradas: Generar la fecha en PHP con `date()`; formatear con `toLocaleDateString` (formato actual del código, no cumple F-COM-002 CA-4).
- Justificación: Centralizar la generación en el motor de base de datos y formatear sin conversiones garantiza el formato exigido.
- Requisito relacionado: RN-003 · RN-007 · F-COM-001 · CA-6 · F-COM-002 · CA-4 · F-RES-001 · CA-7

### D-09 — Flujo de envío: `fetch` + JSON
- Contexto: El proyecto ya publica comentarios con `fetch` sin recargar la página.
- Decisión: Los formularios de comentario y de respuesta se envían con `fetch` (`POST`, cuerpo JSON). Éxito: `200` con `{"success": true, "id": <id>}`; el cliente limpia el formulario y vuelve a cargar el listado. Error: `422`/`404` con `{"success": false, "error": "..."}`; el cliente muestra el mensaje junto al formulario correspondiente y conserva lo escrito. El botón se deshabilita mientras la petición está en curso.
- Alternativas consideradas: Formularios HTML con POST → Redirect → GET (descartado para no reescribir la app existente); actualización optimista del DOM.
- Justificación: Mantiene la coherencia con el código existente y evita envíos duplicados deshabilitando el botón.
- Requisito relacionado: F-COM-001 · CA-1 a CA-5 · F-RES-001 · CA-1 a CA-6

## 3. Estructura de módulos
- `index.html` — estructura de la página: formulario de nuevo comentario y contenedor del listado.
- `js/app.js` — presentación: carga el listado (`GET api/comments.php`), renderiza comentarios con sus respuestas, formulario "Responder" solo en comentarios principales, envía con `fetch`, muestra errores del servidor y formatea fechas.
- `css/style.css` — estilos, incluidos los de respuestas y mensajes de error.
- `api/comments.php` — endpoint de comentarios: `GET` (listado con respuestas anidadas) y `POST` (crear comentario).
- `api/replies.php` — endpoint de respuestas: `POST` (crear respuesta sobre un comentario existente).
- `api/validation.php` — funciones de normalización y validación de `author` y `content`, sin SQL ni salida.
- `config.php` — credenciales de la base de datos.
- `sql/schema.sql` — creación de la base, tablas `comments` y `replies`, índices y datos de ejemplo.

## 4. Fuera de alcance técnico
- Comunicación en tiempo real (WebSockets o Server-Sent Events): no hay requisito de actualización automática.
- Frameworks frontend o backend (React, Vue, Angular, jQuery, Tailwind, Laravel, Symfony): la consigna exige PHP y JavaScript nativos.
- Autenticación o sesiones de usuario: fuera del alcance funcional.
- Caché o colas: la baja concurrencia en XAMPP no lo justifica.
- Entidad Artículo y múltiples conversaciones: D-07.
- Composer o librerías externas: ejecución directa sobre PHP nativo en XAMPP.

## 5. Dudas técnicas pendientes
- **Saltos de línea:** el navegador envía `\r\n` y `mb_strlen` lo cuenta como 2 caracteres, mientras que `maxlength` en HTML cuenta 1. ¿Se normaliza `\r\n` → `\n` antes de medir y guardar?
- **`DELETE` heredado en `api/comments.php`:** el borrado está fuera de alcance (requirements §6), pero el endpoint existe. Si se mantiene, borrar un comentario con respuestas falla con la FK por defecto (`RESTRICT`). ¿Se elimina el endpoint, se deja con `ON DELETE CASCADE` o con `RESTRICT`?
- **`POST api/comments.php` heredado no cumple F-COM-001:** hoy valida con `strlen` contra 100/1000, responde `400` con mensajes fuera del catálogo y `index.html` muestra "No hay comentarios todavía…" en vez de "Aún no hay comentarios". ¿Se alinea dentro de esta tarea o en una tarea aparte?
- **CORS abierto (`Access-Control-Allow-Origin: *`) en la API heredada:** ¿se mantiene en v1?
- **Escala futura:** si crece el volumen o se agregan artículos, ¿qué estrategia de paginación, índices y migración conviene sin romper la estructura actual?
