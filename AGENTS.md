# AGENTS.md — App de Comentarios

Contexto permanente del proyecto. Aplica a toda tarea, sin excepción.
Los procedimientos específicos de cada tipo de tarea están en `SKILLS.md`.

## Stack
PHP 8.2, MySQL (InnoDB, utf8mb4) con PDO, HTML5 + Vanilla JS + CSS, XAMPP.
API REST que devuelve JSON, consumida con `fetch`.

## Precedencia documental
`requirements.md` → `design.md` → `AGENTS.md`.
Ante una contradicción o laguna nueva que afecte al código (incluidas las dudas abiertas de `design.md` §5), detenerse y consultar. No asumir soluciones.

## Reglas

### Validación
- Validar siempre en el servidor (`api/validation.php`).
- Recortar espacios en los extremos y medir longitud con `mb_strlen` en UTF-8.
- Un salto de línea cuenta como 1 carácter: normalizar `\r\n` a `\n` antes de medir.
- Orden de comprobaciones: autor (`2..50`), contenido vacío, mínimo (`3`), máximo (`500`). Se informa un solo error por envío.
- Falla de validación: `422`. Éxito: `200` con `{"success": true, "id": ...}`.
- Origen: RN-001, RN-002, RN-005, RN-006, RN-008, D-02.

### Seguridad y datos
- Consultas SQL con datos del usuario: solo sentencias preparadas de `PDO`.
- La API devuelve JSON crudo; el escape se hace en `js/app.js` al renderizar (`escapeHtml` / `textContent`).
- No exponer detalles técnicos de error al cliente. (D-06)
- `created_at` lo genera MySQL (`DEFAULT CURRENT_TIMESTAMP` o `NOW()`) en hora de Argentina (UTC-03:00); se ignora cualquier fecha enviada por el cliente. (RN-007, D-08)

### Modelo
- El autor es texto libre (`2..50` caracteres): sin entidad de usuario ni autenticación. (RN-005, D-04)
- Conversación única global: sin tabla ni columna de artículo. (D-07)
- Comentarios ordenados con `ORDER BY created_at DESC, id DESC`. (D-05)

### Convenciones
- Usar exactamente los textos de error y estado del catálogo de `requirements.md` §7.
- Tablas, columnas y claves JSON en `snake_case` y en inglés.
- Funciones PHP y JS en `camelCase`. Respetar el estilo existente del código.
- Los formularios se envían con `fetch` + JSON. (D-09)

## Alcance por capa
- **Presentación** (`index.html`, `js/app.js`, `css/style.css`): atributos HTML5 (`required`, `minlength`, `maxlength`) y ayudas de Vanilla JS son solo refuerzo visual.
- **Backend** (`api/validation.php`, `api/comments.php`, `api/replies.php`): la validación obligatoria y las respuestas `422`/`404` viven únicamente acá.
- **Base de datos** (`sql/schema.sql`): solo estructura, índices y datos de ejemplo. Sin lógica de negocio.

## Prohibiciones (fuera de alcance en v1)
- Frameworks backend o frontend (Laravel, Symfony, React, Vue, jQuery, Tailwind), Composer y librerías externas.
- Aceptar fechas enviadas por el cliente.
- Tablas o columnas de artículos, usuarios o sesiones.
- Respuestas anidadas (responder a una respuesta), paginación, edición, borrado, moderación, tiempo real, caché y colas.
- Renombrar o reestructurar lo existente (tabla `comments`, `api/comments.php`, `index.html`, `js/app.js`) más allá de lo que exija la tarea.

## Skills disponibles
Ver `SKILLS.md`: `plan-antes-de-codigo`, `agregar-endpoint-api`, `vista-vanilla-js`.