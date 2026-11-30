# Registro de configuración y despliegue — App de Comentarios

## 1. Herramienta y modo de trabajo

* Herramienta: OpenCode

* Modo para planificar: Plan Mode / lectura y análisis sin escritura de código

* Modo para ejecutar: Build Mode / ejecución por pasos con aprobación previa

* En qué momento cambiaste de modo y por qué: Cambié de Plan Mode a Build Mode una vez revisado el plan inicial, corregidos los desvíos de alcance y validado el orden de capas (`sql/schema.sql`, backend PHP y vista con Vanilla JS), para pasar de la definición arquitectónica sin escritura a la creación efectiva de los archivos del proyecto.

## 2. AGENTS.md destilado

### Reglas

* Validar siempre en el servidor (`api/validation.php`) recortando espacios en los extremos, midiendo longitud con `mb_strlen` en UTF-8 y respetando el orden: autor (`2..50`), contenido vacío, mínimo (`3`), máximo (`500`) y existencia del comentario padre (`404` si no existe, `422` si falla validación, `200` con `{"success": true, "id"}` en éxito) (origen: RN-001 · RN-002 · RN-005 · RN-006 · RN-008 · D-02)

* Usar exclusivamente sentencias preparadas de `PDO` para consultas SQL con datos del usuario; la API devuelve JSON crudo y el escape se hace en `js/app.js` al renderizar (`escapeHtml` / `textContent`), sin exponer detalles técnicos de error (origen: D-06)

* Mantener respuestas de un solo nivel vinculadas únicamente a `comments.id` (`replies.comment_id`), impidiendo responder a una respuesta tanto en la interfaz como en `api/replies.php` (origen: RN-004 · D-03)

* Tratar el autor como texto libre (`2..50` caracteres) sin entidad de usuario ni autenticación (origen: RN-005 · D-04), y sostener una conversación única global sin tabla ni columna de artículo (origen: D-07)

* Generar `created_at` en MySQL (`DEFAULT CURRENT_TIMESTAMP` o `NOW()`), ignorando cualquier fecha enviada por el cliente, y mostrarla como `dd/mm/aaaa hh:mm` formateando la cadena en `js/app.js` sin `new Date()` (origen: RN-007 · D-08)

* Ordenar los comentarios con `ORDER BY created_at DESC, id DESC` y las respuestas con `ORDER BY created_at ASC, id ASC`, devolviéndolas anidadas en `GET api/comments.php` con una sola consulta de respuestas (origen: D-05); enviar los formularios con `fetch` + JSON, deshabilitando el botón durante el envío (origen: D-09)

* Utilizar exactamente los textos de error y estado del catálogo de `requirements.md` §7, mantener `snake_case` en inglés en tablas, columnas y claves JSON, y respetar el estilo existente del código (funciones PHP/JS en `camelCase`) (origen: requirements.md §3 y §7)

* Respetar la precedencia documental `requirements.md → design.md → AGENTS.md` y detenerse a consultar ante cualquier contradicción o laguna nueva que afecte al código, incluidas las dudas abiertas de `design.md` §5 (origen: precedencia documental)

### Regla que acota alcance

* Por archivo y módulo: los atributos nativos HTML5 (`required`, `minlength`, `maxlength`) y las ayudas de Vanilla JS (contador de caracteres, deshabilitado del botón, mostrar el `error` recibido) solo aplican a la capa de presentación (`index.html`, `js/app.js`, `css/style.css`) como refuerzo visual; la validación obligatoria y las respuestas `422`/`404` aplican exclusivamente en el backend (`api/validation.php`, `api/comments.php`, `api/replies.php`), mientras que `sql/schema.sql` solo define la estructura de tablas, índices y datos de ejemplo en `InnoDB` / `utf8mb4` sin lógica de negocio

### Lo que le pediste al agente que NO haga

* No implementes frameworks backend ni frontend (Laravel, Symfony, React, Vue, jQuery, Tailwind), Composer ni librerías externas

* No aceptes fechas enviadas por el cliente ni agregues tablas o columnas de artículos o usuarios/sesiones; todo eso está fuera de alcance en v1

* No renombres ni reestructures lo existente (tabla `comments`, `api/comments.php`, `index.html`, `js/app.js`) más allá de lo que exija la feature

* No implementes respuestas anidadas (responder a otra respuesta), paginación, edición, borrado, moderación, tiempo real, caché ni colas

* No toques ni escribas código de implementación ni asumas soluciones ante dudas o contradicciones no resueltas sin pedir confirmación previa

## 3. Prompt de Plan Mode

Encargo en Plan Mode referenciando `requirements.md` y `design.md`:

```text
Actúa en Plan Mode como arquitecto y desarrollador para la "App de Comentarios" (PHP 8.2, MySQL con mysqli, Vanilla JS y XAMPP).
Lee en orden requirements.md (RN-001..008, F-COM-001, F-COM-002, F-RES-001, criterios de aceptación y catálogo de mensajes §7), design.md (arquitectura en 3 capas, decisiones D-01..D-09, estructura de módulos y fuera de alcance §4) y AGENTS.md (precedencia, restricciones globales, roles de Agentes 1..3 y checklist §5).

Primero señala cualquier contradicción o duda técnica pendiente (como el cómputo de saltos de línea en `mb_strlen` o la estrategia futura de paginación/artículos). Luego presenta la estructura de archivos y módulos del proyecto primero, y recién después la lógica de cada etapa (Paso A: base de datos `sql/schema.sql`; Paso B: persistencia, validación y endpoints PHP; Paso C: vista y Vanilla JS). No escribas código de implementación todavía: detente al terminar el plan para revisión.
```

## 4. Revisión del plan

### Corrección 1

* Pedí cambiar: Ajustar el orden de validaciones en la capa de aplicación PHP y explicitar el tratamiento de `404` frente a `422` y `303` antes de pasar a código.

* Motivo: Evitar que un comentario padre inexistente o un contenido inválido se evalúen con códigos HTTP o mensajes distintos a los definidos en `requirements.md` §7 y `design.md` D-02/D-09.

* Resultado: El plan fijó primero la normalización de trim/UTF-8, el orden estricto de comprobaciones, los códigos `404`/`422`/`303` y los mensajes literales del catálogo.

### Corrección 2

* Pedí cambiar: Separar claramente la conexión/persistencia (`db.php`), la validación (`validacion.php`), los controladores POST (`comentar.php`, `responder.php`) y la renderización (`index.php`, `vistas.php`), eliminando mezclas de SQL, reglas y HTML.

* Motivo: Cumplir la separación en tres capas de `design.md` y facilitar el mantenimiento y la trazabilidad por módulo.

* Resultado: Cada archivo quedó acotado a una única responsabilidad dentro de su capa sin lógica cruzada.

### Corrección 3

* Pedí cambiar: Acotar la primera ejecución al esquema de base de datos y a la estructura de carpetas/módulos antes de avanzar con los handlers y la vista.

* Motivo: Verificar primero las tablas `comentarios` y `respuestas`, la clave foránea simple, los índices y el charset/motor en XAMPP antes de construir el resto.

* Resultado: El plan ordenó la ejecución en pasos verificables y dejó registrada la revisión previa al código final.

## 5. Ejecución del andamiaje

Archivos previstos para F-RES-001 sobre el proyecto base existente (pendientes de generar):

* `sql/schema.sql` (se agrega la tabla `replies` con FK `comment_id` → `comments.id` e índice `(comment_id, created_at)`)

* `api/validation.php` (nuevo: normalización y validación de `author` y `content`)

* `api/replies.php` (nuevo: `POST` de respuesta → `200` / `422` / `404`)

* `api/comments.php` (`GET` devuelve cada comentario con sus `replies` anidadas)

* `js/app.js` y `css/style.css` (render de respuestas, formulario "Responder" solo en comentarios principales, errores del servidor, formato de fecha)

### Desvíos entre el plan revisado y lo que se generó

* El andamiaje del plan original (`db.php`, `validacion.php`, `comentar.php`, `responder.php`, `index.php`, `vistas.php`, con `mysqli` y POST → Redirect → GET) nunca se generó. El proyecto real es una API REST JSON con `PDO` y `fetch`. En la v0.5 de la especificación los documentos se alinearon con el proyecto existente en lugar de reescribirlo.

## 6. Contraste con el sprint de la Semana 1

* Problema que pasó en la Semana 1: Se mezclaron decisiones de alcance y validaciones sobre la marcha sin una especificación previa cerrada, generando retrabajo y criterios inconsistentes entre lo esperado y lo implementado.

* Regla que lo habría evitado: Exigir la precedencia `requirements.md → design.md → AGENTS.md`, validar siempre en el servidor con reglas trazables (`RN-001..008` y `D-01..D-09`) y cerrar el alcance de v1 antes de generar código.

* Evidencia de que hoy funciona: El plan y el andamiaje separan las tres capas, conservan las restricciones de v1 (conversación única global, respuestas de un solo nivel, `303`/`422`/`404` y mensajes del catálogo) sin dejar código mezclado ni desvíos en la estructura.

## 7. Conclusión

* En mi próxima tarea con el agente empezaré siempre en Plan Mode citando la especificación y pidiendo primero la estructura y el plan antes de cualquier lógica o código. También definiré explícitamente qué no debe hacer y revisaré el plan en busca de desvíos de alcance antes de cambiar a modo ejecución.