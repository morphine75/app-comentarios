# Plan de orquestación — Semana 9

## 0. Datos

- **Alumno:** Martin Dominguez
- **Fecha:** 01/12/2026
- **Proyecto:** App de Comentarios (PHP 8.2 + MySQL + Vanilla JS, XAMPP)
- **Rama base:** `master`
- **Precedencia documental:** `requirements.md` → `design.md` → `AGENTS.md`

---

## 1. Tarea y frentes

**Tarea elegida:** alinear la publicación y el listado de comentarios con la spec. Hoy el `POST` heredado de `api/comments.php` valida con `strlen` contra 100/1000, responde `400` con mensajes que no están en el catálogo, y la interfaz muestra "No hay comentarios todavía…" en lugar de "Aún no hay comentarios". Esta deuda está registrada en `requirements.md` §8 y en `design.md` §5.

**IDs de la spec involucrados:**

| Tipo | ID | Qué exige |
|---|---|---|
| Funcional | **F-COM-001** CA-2 a CA-6 | Rechazar contenido > 500, vacío, < 3 y autor inválido con el mensaje literal, sin guardar nada. La fecha la asigna el sistema. |
| Funcional | **F-COM-002** CA-2 | Sin comentarios se muestra "Aún no hay comentarios". |
| No funcional (regla) | **RN-001, RN-002, RN-005, RN-008** | Límites de longitud medidos en el servidor sobre el texto recortado. |
| No funcional (regla) | **RN-007** | `created_at` lo genera MySQL. |
| Decisiones técnicas | **D-02, D-06, D-09** | Validación en el servidor, `422` + `{"success": false, "error"}`, sin detalles técnicos, envío con `fetch` y botón deshabilitado. |

**Frentes:**

| Frente | Qué resuelve |
|---|---|
| **A. Frontend** | F-COM-002 CA-2 y el comportamiento del formulario de comentario según D-09: mostrar el `error` del servidor, deshabilitar el botón, conservar lo escrito y usar solo textos del catálogo. |
| **B. Backend** | F-COM-001 CA-2 a CA-6 en el `POST` de `api/comments.php`, reutilizando `api/validation.php` (RN-001, RN-002, RN-005, RN-008). |

> **Nota sobre la estructura de agentes:** las especialidades CSS, JS, DBA y PHP no son agentes separados. Son pasos dentro del contrato de cada worker. No hay cambios de esquema (`sql/schema.sql` no se toca), así que un worker DBA no tendría trabajo propio.

---

## 2. Prueba de independencia

| Pregunta | Respuesta | Justificación |
|---|---|---|
| ¿El worker B necesita leer el resultado a medio hacer del worker A (o al revés)? | **No.** | El contrato de datos ya está fijado en `design.md` D-02 y D-09: éxito `200` + `{"success": true, "id"}`, error `422` + `{"success": false, "error": "<mensaje del catálogo>"}`. El frontend solo lee `data.success` y `data.error` y no depende del código HTTP ni del texto exacto. |
| ¿Comparten un archivo o un contrato crítico? | **No comparten archivos. El contrato está fijado antes de empezar.** | A toca `index.html`, `js/app.js` y `css/style.css`. B toca solo `api/comments.php` (función `createComment`). `api/validation.php` se reutiliza sin modificarlo. El contrato JSON no cambia de forma: solo cambian el código (`400` → `422`) y los textos. |
| ¿Cada worker tiene una salida verificable por separado? | **Sí.** | B se verifica con peticiones HTTP directas al endpoint (sin interfaz). A se verifica en el navegador con la base vacía y con el backend actual, porque muestra cualquier `data.error` que llegue. |

**Resultado:** la división pasa la prueba en el caso "endpoint y cliente con contrato definido en la spec: sí, con cuidado". El "cuidado" son las decisiones implícitas de la §5, que se cierran antes de crear los worktrees.

---

## 3. Orquestador

- **Quién:** Martin (persona), con la sesión principal de Claude Code como asistente.
- **Responsabilidades:** cerrar las decisiones previas (§5.1), escribir los contratos, crear y limpiar los worktrees, revisar los diffs, correr la prueba de humo e integrar.
- **No hace:** no reimplementa el trabajo de los workers ni resuelve conflictos de criterio por su cuenta. Los resuelve la spec y, si la spec no alcanza, decide Martin.

---

## 4. Workers, ramas y worktrees

### 4.1 Comandos

```bash
# 0. Repo limpio antes de empezar
git status
git switch master
git pull

# 1. Un worktree y una rama por worker (carpetas hermanas dentro de htdocs)
git worktree add -b feature/alinear-comentarios-ui  ../app-comentarios-frontend master
git worktree add -b feature/alinear-comentarios-api ../app-comentarios-backend  master

# 2. Verificar antes de lanzar los workers
git worktree list
```

Cada worktree queda servido por XAMPP de forma independiente:

- A: `http://localhost/app-comentarios-frontend/`
- B: `http://localhost/app-comentarios-backend/api/comments.php`

Los dos usan la misma base local porque `config.php` está versionado. No se crean datos nuevos de esquema.

### 4.2 Worker A — Frontend

| Parte del contrato | Contenido |
|---|---|
| **Objetivo** | Cumplir F-COM-002 CA-2 y D-09 en el formulario de nuevo comentario, usando solo textos del catálogo de `requirements.md` §7. |
| **Contexto** | `requirements.md` §5 (F-COM-001, F-COM-002) y §7. `design.md` D-06, D-08 y D-09. `AGENTS.md` (Convenciones y Alcance por capa). Decisiones cerradas de la §5.1 de este plan. |
| **Rama / worktree** | `feature/alinear-comentarios-ui` · `../app-comentarios-frontend` |
| **Alcance** | `index.html`, `js/app.js`, `css/style.css`. **No tocar** `api/`, `sql/`, `config.php` ni las specs. No modificar el flujo de respuestas (`setupReplyHandlers`, `renderReplies`), salvo los textos de error compartidos de la decisión 5.1-c. |
| **Pasos (especialidades)** | *HTML:* agregar `minlength="2" maxlength="50"` al autor y `minlength="3" maxlength="500"` al contenido, solo como refuerzo visual. *JS:* reemplazar el estado vacío por "Aún no hay comentarios"; quitar la validación propia "Por favor completá todos los campos"; deshabilitar el botón durante el `fetch`; mostrar `data.error` tal cual; conservar lo escrito ante un error; aplicar las decisiones 5.1-b y 5.1-c. *CSS:* ajustar estilos solo si el estado vacío o el error lo necesitan, reutilizando las clases existentes (`.empty-state`, `.error-message`). |
| **Skill** | `vista-vanilla-js` (SKILLS.md) |
| **Formato de salida** | Diff acotado a los tres archivos, lista de cambios con el CA o la decisión que cubre cada uno, y capturas de: estado vacío, error mostrado con el texto conservado y botón deshabilitado durante el envío. |
| **Criterio de listo** | (1) Con la tabla `comments` vacía se ve exactamente "Aún no hay comentarios". (2) Ningún texto visible queda fuera del catálogo §7 (verificar con `grep` en `js/app.js` e `index.html`). (3) Si el servidor responde error, el mensaje se ve junto al formulario y los campos conservan lo escrito. (4) El botón "Publicar" queda deshabilitado mientras la petición está en curso. (5) El listado y las respuestas siguen funcionando igual que antes (prueba manual de publicar y responder). |
| **Condición de detención** | Detenerse y consultar si hace falta un texto que no está en el catálogo, si para cumplir el objetivo hay que tocar `api/`, o si el contrato JSON de D-09 no alcanza para decidir qué mostrar. |

### 4.3 Worker B — Backend

| Parte del contrato | Contenido |
|---|---|
| **Objetivo** | Cumplir F-COM-001 CA-2 a CA-6 en `POST api/comments.php`, validando en el servidor con `api/validation.php` (RN-001, RN-002, RN-005, RN-008, RN-007). |
| **Contexto** | `requirements.md` §4, §5 (F-COM-001) y §7. `design.md` D-02, D-06 y D-08. `AGENTS.md` (Validación, Seguridad y datos). Implementación de referencia: `api/replies.php`. Decisiones cerradas de la §5.1 de este plan. |
| **Rama / worktree** | `feature/alinear-comentarios-api` · `../app-comentarios-backend` |
| **Alcance** | Solo `api/comments.php`, función `createComment` (y el `require_once` de `validation.php`). **No tocar** `getComments` ni `deleteComment`, `api/validation.php`, `api/replies.php`, `sql/` ni la capa de presentación. Tampoco el `catch` de conexión compartido (decisión 5.1-d). |
| **Pasos (especialidades)** | *PHP:* normalizar con `normalizeText`; validar en el orden autor → vacío → mínimo → máximo con `validateAuthor` y `validateContent`, pasando los mensajes "El comentario…" del catálogo; responder `422` con `{"success": false, "error": "<mensaje>"}`; insertar con sentencia preparada y `NOW()`, ignorando cualquier `created_at` del cliente; envolver el `INSERT` en `try/catch` y responder `500` con "No se pudo completar la operación. Intentá de nuevo más tarde", sin detalles técnicos. *DBA:* sin cambios de esquema; verificar en phpMyAdmin que lo insertado tiene `created_at` del servidor y el texto normalizado (`\n`). |
| **Skill** | `agregar-endpoint-api` (SKILLS.md) |
| **Formato de salida** | Diff acotado a `api/comments.php` y una tabla de casos con la petición, el código HTTP y el cuerpo de la respuesta obtenidos con `curl` o la consola del navegador. |
| **Criterio de listo** | Estas respuestas, verificadas una por una: válido → `200` `{"success": true, "id": n}`; autor de 1 o de 51 caracteres → `422` "El nombre del autor debe tener entre 2 y 50 caracteres"; contenido de solo espacios → `422` "El comentario no puede estar vacío"; 2 caracteres → `422` "El comentario debe tener al menos 3 caracteres"; 501 caracteres → `422` "El comentario no puede superar los 500 caracteres"; autor y contenido inválidos a la vez → solo el error de autor; 500 caracteres con saltos `\r\n` → `200`; `created_at` enviado por el cliente → ignorado. `GET` y `DELETE` devuelven lo mismo que antes. Ningún dato inválido queda en la tabla. |
| **Condición de detención** | Detenerse y consultar si cumplir el objetivo exige modificar `validation.php`, cambiar la forma del JSON de D-09 o tocar `GET`/`DELETE`, o si aparece una contradicción entre `requirements.md` y `design.md`. |

### 4.4 Resumen

| | Worker A — Frontend | Worker B — Backend |
|---|---|---|
| Rama | `feature/alinear-comentarios-ui` | `feature/alinear-comentarios-api` |
| Worktree | `../app-comentarios-frontend` | `../app-comentarios-backend` |
| IDs | F-COM-002 CA-2 · D-09 | F-COM-001 CA-2 a CA-6 · RN-001, RN-002, RN-005, RN-007, RN-008 · D-02 |
| Archivos | `index.html`, `js/app.js`, `css/style.css` | `api/comments.php` |
| Skill | `vista-vanilla-js` | `agregar-endpoint-api` |
| Evidencia | Capturas y `grep` de textos | Tabla de casos HTTP y diff |

---

## 5. Integración y riesgos

### 5.1 Decisiones implícitas que se cierran ANTES de crear los worktrees

Si estas decisiones quedan abiertas, cada worker supondría algo distinto y el merge funcionaría pero el resultado sería incoherente. Se registran acá y se copian en los dos contratos.

| # | Decisión | Propuesta | Respaldo |
|---|---|---|---|
| a | Forma del JSON y código de error | Se mantiene D-09 sin cambios: `422` + `{"success": false, "error"}`. El frontend no lee `response.status`, solo `data.error`. | `design.md` D-02, D-09 |
| b | Texto de éxito "Comentario publicado correctamente" (no está en el catálogo) | Eliminarlo: ante un éxito se limpia el formulario y se recarga el listado, igual que en las respuestas. | `AGENTS.md` (usar solo textos del catálogo) · `plan_ejecucion.md` §1 |
| c | Mensajes de red del frontend ("Error de conexión", "Error al cargar comentarios") | Reemplazarlos por "No se pudo completar la operación. Intentá de nuevo más tarde". | `requirements.md` §7 (error inesperado) |
| d | Mensaje del `500` en el backend ("Error de conexión a la base de datos") | **Decidido por Martin:** usar "No se pudo completar la operación. Intentá de nuevo más tarde" solo en el `catch` del `INSERT` de `createComment`. El `catch` de conexión compartido no se modifica, para no afectar a `GET` y `DELETE`. | `requirements.md` §7 · `AGENTS.md` (D-06, no reestructurar más allá de la tarea) |
| e | Duración del mensaje de error (hoy desaparece a los 3 s) | Los errores quedan visibles hasta el siguiente envío. Lo escrito se conserva siempre. | `design.md` D-09 |

### 5.2 Orden de merge

1. **Backend primero** (`feature/alinear-comentarios-api` → `master`). Es la fuente de verdad de la validación y no depende del frontend.
2. **Frontend después** (`feature/alinear-comentarios-ui` → `master`), una vez que el backend está integrado, para verificar los mensajes reales del catálogo de punta a punta.

No se esperan conflictos de merge porque los archivos son disjuntos. Si aparece alguno, es señal de que un worker salió de su alcance y se rechaza ese diff.

### 5.3 Gate de integración

Se aplica a cada rama antes de mergear:

1. **Autoverificación del worker:** entrega la evidencia de su "formato de salida". Un reporte de "listo" sin evidencia se rechaza.
2. **Revisión del diff por el orquestador:**
   - `git diff --stat master...<rama>` solo muestra archivos del alcance del contrato.
   - Sin textos fuera del catálogo, sin `htmlspecialchars` en la API y sin SQL concatenado.
   - Sin `new Date()` para formatear fechas y sin interpolar texto de usuario sin `escapeHtml`.
3. **Revisión cruzada (opcional):** un subagente revisor de solo lectura (sin permiso de edición) revisa el diff contra `AGENTS.md` y devuelve hallazgos con archivo, línea y evidencia.
4. **Aprobación humana:** Martin aprueba el merge.

### 5.4 Prueba de humo (en `master`, después de los dos merges)

1. Vaciar la tabla `comments` (y `replies`) en una base de prueba → se ve "Aún no hay comentarios".
2. Publicar un comentario válido → aparece primero, con la fecha `dd/mm/aaaa hh:mm`, el formulario se limpia y no aparece ningún texto de éxito.
3. Publicar con autor "A" → "El nombre del autor debe tener entre 2 y 50 caracteres", y lo escrito se conserva.
4. Publicar contenido de solo espacios, de 2 caracteres y de 501 caracteres (quitando el `maxlength` con DevTools) → los tres mensajes literales del catálogo.
5. Publicar `<script>alert(1)</script>` → se muestra como texto, no se ejecuta.
6. Responder a un comentario → sigue funcionando (regresión de F-RES-001).
7. Botón "Publicar" deshabilitado durante el envío (con la red en "Slow 3G" en DevTools).

### 5.5 Si los criterios de los workers son incompatibles

- Decide la spec, en el orden `requirements.md` → `design.md` → `AGENTS.md`.
- Si la spec no resuelve el caso, **decide Martin** y la decisión se registra en `design.md` antes de reintentar. Ningún agente decide un conflicto de criterio.
- Se corrige solo la rama que se apartó del contrato. No se parchea en `master`.

### 5.6 Riesgos

| Riesgo | Mitigación |
|---|---|
| Un worker prueba contra la versión vieja del otro frente (por ejemplo, A ve los mensajes viejos del backend) | Es esperado. A solo verifica que muestra `data.error`, sea cual sea. Los textos exactos se verifican en la prueba de humo. |
| Los dos worktrees comparten la misma base local | Los dos solo insertan datos de prueba. El vaciado del paso 1 de la prueba de humo se hace en una base de prueba o al final. |
| El worker B "mejora" `validation.php` o `GET` | Queda fuera de alcance por contrato y se detecta con `git diff --stat` en el gate. |
| El worker A cambia el subtítulo "Semana 1" u otros textos no pedidos | Fuera de alcance (`AGENTS.md`: no reestructurar más allá de la tarea). Se rechaza en la revisión del diff. |
| Worktrees olvidados | Limpieza obligatoria al terminar (§5.7). |

### 5.7 Limpieza

```bash
git worktree remove ../app-comentarios-frontend
git worktree remove ../app-comentarios-backend
git worktree prune
git branch -d feature/alinear-comentarios-ui feature/alinear-comentarios-api
git worktree list
```

### 5.8 Seguridad y permisos de los workers

- Los workers no reciben credenciales distintas de las de `config.php` local ni acceso a producción.
- Worker A sin acceso a `api/` ni `sql/`. Worker B sin acceso a la capa de presentación.
- El revisor opcional trabaja sin permiso de edición.

---

## 6. Síntesis

**¿Qué me costó más, decidir si los frentes eran independientes o escribir los contratos de los workers?**

Escribir los contratos. Decidir la independencia fue rápido: los archivos eran disjuntos y el contrato JSON ya estaba fijado en `design.md` D-09. Al escribir el criterio de listo y la condición de detención de cada worker aparecieron las decisiones implícitas de la §5.1: el texto de éxito fuera del catálogo, los mensajes de red y el `500` compartido por `GET` y `DELETE`. Ningún archivo se pisaba, pero sin esas decisiones cada worker habría resuelto distinto lo que el usuario ve. Fue la confirmación práctica de que "aislar archivos no es aislar decisiones".

También descarté la idea inicial de dos orquestadores con cuatro workers (CSS, JS, DBA, PHP). CSS y JS comparten los nombres de clase de `index.html`, la tarea no tiene cambios de esquema que justifiquen un DBA, y dos orquestadores dejaban sin responsable la integración entre frontend y backend, que es justo donde está el riesgo.
