# Plan de ejecución — F-RES-001: Responder a un comentario

- **Proyecto:** App de Comentarios
- **Feature:** F-RES-001 (responder a un comentario)
- **Versión del plan:** 1.0
- **Estado:** listo para ejecución
- **Precedencia documental:** `requirements.md → design.md → AGENTS.md`

> Documentos leídos: `specs/001-publicar-comentarios/requirements.md` (v0.5) y
> `specs/001-publicar-comentarios/design.md` (v0.5), más `AGENTS.md` de la raíz.
> El plan se presenta antes de cualquier modificación de código, según
> `AGENTS.md` §2: «No toques ni escribas código de implementación ni asumas
> soluciones ante dudas o contradicciones no resueltas sin pedir confirmación previa».

---

## 1. Alcance y decisiones cerradas

Las dudas abiertas de `design.md` §5 fueron consultadas al usuario antes de decidir.
Las respuestas confirmadas son:

| Tema | Decisión | Regla que la respalda |
|---|---|---|
| Alcance general | Solo F-RES-001. El `POST` y el `DELETE` heredados de `api/comments.php` no se modifican. | `AGENTS.md` §2: «No renombres ni reestructures lo existente … más allá de lo que exija la feature». |
| Saltos de línea `\r\n` | Normalizar a `\n` antes de `mb_strlen` y antes de guardar. | `design.md` D-02 + decisión del usuario (resuelve `design.md` §5). |
| `DELETE` heredado y FK | No tocar el endpoint; la FK queda con comportamiento `RESTRICT` por defecto. | `AGENTS.md` §2: «No implementes … edición, borrado …» y «sin exponer detalles técnicos de error». |
| CORS | Mantener `Access-Control-Allow-Origin: *` y los headers actuales también en `api/replies.php`. | `design.md` §5 + decisión del usuario. |
| Interfaz de respuesta | Formulario «Responder» siempre visible debajo de cada comentario principal. | `design.md` D-03 / D-09 + decisión del usuario. |
| JSON anidado | Cada objeto `reply` incluye `id`, `comment_id`, `author`, `content`, `created_at`. | `requirements.md` §3 + `design.md` D-05 + decisión del usuario. |

### Dentro del alcance

- Crear respuestas de un solo nivel sobre comentarios existentes (F-RES-001, CA-1 a CA-7).
- Validación obligatoria en servidor con los mensajes literalmente definidos.
- Listado `GET` con las respuestas anidadas en un solo viaje de datos.
- Render, formulario de respuesta, errores y formato de fecha en la capa de presentación.

### Fuera del alcance / deuda registrada

- Alineación del `POST` heredado de `comments.php` con F-COM-001 CA-2 a CA-5 y del
  mensaje «Aún no hay comentarios» (F-COM-002 CA-2), pendiente según
  `requirements.md` §8. Se deja para otra tarea por decisión del usuario.
- Borrado, edición, moderación, paginación, artículos, autenticación, respuestas
  anidadas y tiempo real (`requirements.md` §6, `design.md` §4, `AGENTS.md` §2).
- Si se borra un comentario con respuestas, la FK `RESTRICT` hará fallar la
  operación con un `500` genérico. Aceptado como consecuencia de mantener `DELETE`.
- No se agrega un texto de éxito nuevo: el catálogo de `requirements.md` §7 no
  define uno para respuestas. Éxito = limpiar el formulario y recargar el listado.

---

## 2. Archivos

### Nuevos

| Archivo | Responsabilidad |
|---|---|
| `api/validation.php` | Normalización y validación de `author` y `content`. Sin SQL ni salida (`design.md` §3). |
| `api/replies.php` | Endpoint `POST` de respuestas. Verifica el padre, inserta y responde JSON. |

### Modificados

| Archivo | Cambio |
|---|---|
| `sql/schema.sql` | Agregar tabla `replies`, FK e índice, y datos de ejemplo. `comments` queda igual. |
| `api/comments.php` | Solo el `GET`: orden con `id`, respuestas anidadas y una sola consulta de respuestas. `POST`/`DELETE` intactos. |
| `js/app.js` | Render de respuestas, formulario «Responder», `fetch` a `replies.php`, errores, botón deshabilitado y formato de fecha. |
| `css/style.css` | Estilos del bloque de respuestas y de su mensaje de error. |

### Sin cambios

`index.html` (el formulario se genera en JS), `config.php`, `README.md`, `AGENTS.md`
y los documentos de `specs/001-publicar-comentarios/`.

---

## 3. Ejecución por pasos

### Paso A — Base de datos: `sql/schema.sql`

**Regla aplicada (`AGENTS.md` §2, «Regla que acota alcance»):**
> «`sql/schema.sql` solo define la estructura de tablas, índices y datos de ejemplo en `InnoDB` / `utf8mb4` sin lógica de negocio»

**Regla aplicada (`design.md` D-01):**
> Mantener `comments` y agregar `replies` (`id`, `comment_id` FK a `comments.id`, `author`, `content`, `created_at`), en `InnoDB` / `utf8mb4_unicode_ci`, con índice en `replies(comment_id, created_at)`.

Acción:

- Crear `replies` con `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP` (RN-007 / D-08).
- FK `comment_id → comments.id` sin `ON DELETE` explícito (`RESTRICT`, decisión confirmada).
- Índice `(comment_id, created_at)`.
- Insertar respuestas de ejemplo vinculadas a comentarios ya existentes.
- No alterar `comments` ni agregar columnas de artículos o usuarios (D-04, D-07).

**Nota operativa:** si la base ya fue importada, `CREATE TABLE IF NOT EXISTS` no agregará
la tabla nueva; ejecutar el `CREATE TABLE replies …` por separado en phpMyAdmin.

---

### Paso B — Validación: `api/validation.php` (nuevo)

**Regla aplicada (`AGENTS.md` §2):**
> «Validar siempre en el servidor (`api/validation.php`) recortando espacios en los extremos, midiendo longitud con `mb_strlen` en UTF-8 y respetando el orden: autor (`2..50`), contenido vacío, mínimo (`3`), máximo (`500`) y existencia del comentario padre (`404` si no existe, `422` si falla validación, `200` con `{"success": true, "id"}` en éxito)»

**Regla aplicada (`design.md` §3):**
> `api/validation.php`: «funciones de normalización y validación de `author` y `content`, sin SQL ni salida».

Acción:

- Normalizar `\r\n → \n` y recortar espacios Unicode en extremos (decisión confirmada).
- Medir con `mb_strlen(..., 'UTF-8')` sobre el texto ya normalizado.
- Orden estricto: autor → contenido vacío → mínimo → máximo.
- La existencia del padre se comprueba después, en `api/replies.php`, para no
  introducir SQL en `validation.php` y respetar el orden de D-02.
- Sin `echo`, sin acceso a base de datos y sin lógica de persistencia.

---

### Paso C — Endpoint: `api/replies.php` (nuevo)

**Reglas aplicadas (`AGENTS.md` §2):**
> «Mantener respuestas de un solo nivel vinculadas únicamente a `comments.id` (`replies.comment_id`), impidiendo responder a una respuesta tanto en la interfaz como en `api/replies.php`»  
> «Usar exclusivamente sentencias preparadas de `PDO` para consultas SQL con datos del usuario … sin exponer detalles técnicos de error»  
> «Utilizar exactamente los textos de error y estado del catálogo de `requirements.md` §7»

**Regla aplicada (`design.md` D-03):**
> `api/replies.php` solo acepta un `comment_id` que exista en `comments`; nunca un `replies.id`.

Acción:

- Headers JSON y CORS idénticos a `api/comments.php` (decisión confirmada).
- Aceptar solo `POST`; cualquier otro método responde `405` con
  `{"success": false, "error": "Método no permitido"}` (mismo literal heredado).
- Leer cuerpo JSON; aplicar `validation.php`; validar `comment_id`.
- `comment_id` ausente o no numérico se trata como padre inexistente → `404`.
- `SELECT` preparado sobre `comments` para verificar el padre.
- `INSERT` preparado con `NOW()`; ignorar cualquier `created_at` enviado por el cliente.
- Respuestas: `200` con `{"success": true, "id": …}`, `422`, `404` y `500` genérico
  (`"Error de conexión a la base de datos"`, sin detalles de PDO).

---

### Paso D — Listado: `api/comments.php` (solo `GET`)

**Regla aplicada (`AGENTS.md` §2):**
> «Ordenar los comentarios con `ORDER BY created_at DESC, id DESC` y las respuestas con `ORDER BY created_at ASC, id ASC`, devolviéndolas anidadas en `GET api/comments.php` con una sola consulta de respuestas»

**Regla aplicada (`design.md` D-05):**
> `{"success": true, "comments": [{ "id", "author", "content", "created_at", "replies": [ … ] }]}`

Acción:

- Reemplazar `ORDER BY created_at DESC` por `ORDER BY created_at DESC, id DESC`.
- Traer todas las respuestas en **una sola consulta** con
  `ORDER BY created_at ASC, id ASC`; agruparlas en PHP por `comment_id`.
- Serializar cada respuesta con `id`, `comment_id`, `author`, `content`, `created_at`.
- Mantener `POST` y `DELETE` exactamente como están.

---

### Paso E — Presentación: `js/app.js` y `css/style.css`

**Reglas aplicadas (`AGENTS.md` §2):**
> «Los atributos nativos HTML5 (`required`, `minlength`, `maxlength`) y las ayudas de Vanilla JS … solo aplican a la capa de presentación … como refuerzo visual»  
> «Generar `created_at` en MySQL … y mostrarla como `dd/mm/aaaa hh:mm` formateando la cadena en `js/app.js` sin `new Date()`»  
> «El escape se hace en `js/app.js` al renderizar (`escapeHtml` / `textContent`)»

**Regla aplicada (`design.md` D-09):**
> los formularios se envían con `fetch` + JSON; al éxito se limpia y recarga; al error se muestra el mensaje junto al formulario conservando lo escrito; el botón se deshabilita durante la petición.

Acción:

- Render de cada comentario con sus `replies` debajo, usando `escapeHtml`/`textContent`
  y CSS `white-space: pre-line` para saltos de línea (D-06).
- Formulario «Responder» siempre visible **solo en comentarios principales**; nunca
  dentro de una respuesta (RN-004 / D-03). Campos: autor y contenido, con
  `required`, `minlength`, `maxlength` como refuerzo visual.
- `fetch` a `api/replies.php` con `Content-Type: application/json`; deshabilitar el
  botón mientras la petición está en curso.
- Error: mostrar `data.error` dentro del formulario de esa respuesta y conservar lo escrito.
- Éxito: limpiar el formulario y volver a cargar el listado; no inventar texto de éxito.
- Unificar `formatDate` para partir `YYYY-MM-DD HH:MM:SS` y devolver `dd/mm/aaaa hh:mm`
  sin `new Date()`; afecta también a comentarios, sin tocar el backend heredado.
- Estilos nuevos para `.reply-*`, su botón y su mensaje de error, reutilizando variables CSS.

---

### Paso F — Verificación manual en XAMPP

**Regla aplicada (`AGENTS.md` §5):**
> «Verificar primero las tablas … la clave foránea simple, los índices y el charset/motor en XAMPP antes de construir el resto»

Comprobaciones:

1. Importar/ejecutar `schema.sql`; confirmar `replies`, FK, índice y `utf8mb4_unicode_ci`.
2. `GET api/comments.php`: comentarios de más nuevo a más viejo (`created_at DESC, id DESC`)
   y respuestas de más vieja a más nueva (`created_at ASC, id ASC`), anidadas.
3. `POST api/replies.php` válido → `200` con `id`; aparece debajo de su padre.
4. Contenido > 500, vacío/solo espacios y de 1–2 caracteres → `422` con mensaje literal.
5. Autor vacío, < 2 o > 50 → `422` con mensaje literal.
6. Padre inexistente o `comment_id` inválido → `404` con mensaje literal.
7. No existe botón/formulario «Responder» dentro de una respuesta; intentarlo por API se rechaza.
8. Fechas visibles como `dd/mm/aaaa hh:mm`, sin `new Date()`.
9. Texto con etiquetas HTML se muestra escapado, nunca ejecutado.
10. Botón deshabilitado durante el envío y error mostrado sin perder lo tipeado.
11. Borrar un comentario con respuestas produce `500` genérico (aceptado, fuera de alcance).

---

## 4. Catálogo de mensajes utilizados

Tomados literalmente de `requirements.md` §7:

| Situación | Mensaje | Código |
|---|---|---|
| Respuesta > 500 caracteres | La respuesta no puede superar los 500 caracteres | `422` |
| Respuesta vacía / solo espacios | La respuesta no puede estar vacía | `422` |
| Respuesta < 3 caracteres | La respuesta debe tener al menos 3 caracteres | `422` |
| Autor inválido | El nombre del autor debe tener entre 2 y 50 caracteres | `422` |
| Comentario padre inexistente | El comentario que intentas responder no existe | `404` |

---

## 5. Trazabilidad de criterios de aceptación

| CA | Cobertura |
|---|---|
| F-RES-001 CA-1 | Paso C (`POST` + `200`) y Paso D/E (render anidado con autor y fecha). |
| F-RES-001 CA-2 | Paso B/C: vacío y > 500 con mensajes del catálogo. |
| F-RES-001 CA-3 | Paso B/C: autor 2..50 con mensaje del catálogo. |
| F-RES-001 CA-4 | Paso C (solo `comments.id`) y Paso E (sin formulario en respuestas). |
| F-RES-001 CA-5 | Paso B/C: mínimo 3 caracteres. |
| F-RES-001 CA-6 | Paso C: `SELECT` preparado y `404`. |
| F-RES-001 CA-7 | Paso C (`NOW()`) y Paso E (`formatDate` sin `new Date()`). |

---

## 6. Cierre

Este documento registra la estructura y el orden de ejecución acordados. Cualquier
cambio de alcance, mensaje o contrato JSON debe volver a consultarse antes de
modificar código, en línea con `AGENTS.md` §2 y la precedencia
`requirements.md → design.md → AGENTS.md`.
