# SKILLS.md — Skills Registry de la App de Comentarios

AGENTS.md define el contexto (qué reglas valen siempre).
Una skill define una capacidad (cómo se hace un tipo de tarea) y solo se usa cuando su descripción coincide.

## Registro

| Skill | Cuándo se usa | Estado |
|---|---|---|
| `plan-antes-de-codigo` | Planificar una feature antes de escribir código | Por redactar |
| `agregar-endpoint-api` | Crear o modificar un endpoint JSON en `api/` | Redactada |
| `vista-vanilla-js` | Tocar `index.html`, `js/app.js` o `css/style.css` | Por redactar |

---

## Skill 1 (completa): agregar-endpoint-api

```markdown
---
name: agregar-endpoint-api
description: Usar al crear o modificar un endpoint JSON en api/ de la App de Comentarios (PHP 8.2 + PDO) que reciba datos del usuario, los valide con api/validation.php y responda 200/422/404 con los mensajes del catálogo. No usar para cambios solo de vista (js/app.js, css/style.css) ni de sql/schema.sql.
---

# Instrucciones

1. Leer en requirements.md las reglas RN y el catálogo de mensajes §7 que apliquen, y en design.md la decisión relacionada. Si hay contradicción o laguna, detenerse y consultar antes de escribir código.
2. Crear o editar un único archivo en api/ con una sola responsabilidad. No renombrar ni reestructurar archivos existentes.
3. Normalizar y validar los datos reutilizando las funciones de api/validation.php (normalizar \r\n a \n, trim, mb_strlen en UTF-8), sin duplicar reglas. Orden: autor (2..50), contenido vacío, mínimo (3), máximo (500); se informa un solo error por envío. Si falla, responder 422 con el mensaje literal del catálogo.
4. Si el recurso depende de un comentario padre, comprobar que exista con una sentencia preparada de PDO. Si no existe, responder 404.
5. Insertar solo con sentencias preparadas de PDO. created_at lo genera MySQL; ignorar cualquier fecha enviada por el cliente.
6. Responder JSON crudo: {"success": true, "id": ...} con 200, o {"error": "<mensaje del catálogo>"} con el código que corresponda. No escapar HTML en la API.
7. Capturar PDOException y devolver el mensaje "No se pudo completar la operación. Intentá de nuevo más tarde" (catálogo §7), sin detalles técnicos.
8. Probar manualmente: caso válido, autor corto, contenido vacío, contenido de 2 y de 501 caracteres, y padre inexistente.

# Cuándo NO activar

- Cambios solo de interfaz o estilos.
- Cambios de estructura de tablas (sql/schema.sql).
- Tareas de planificación sin código.
- Funciones fuera de alcance v1: paginación, edición, borrado, respuestas anidadas.
```

---

## Skill 2 (borrador): plan-antes-de-codigo

```markdown
---
name: plan-antes-de-codigo
description: Usar al iniciar una feature nueva de la App de Comentarios, antes de escribir código: leer la especificación, señalar contradicciones y presentar estructura y plan por capas para revisión. No usar para correcciones menores ni cuando el plan ya fue aprobado.
---

# Instrucciones

1. Trabajar en Plan Mode: solo lectura y análisis, sin escribir código de implementación.
2. Leer en orden requirements.md, design.md y AGENTS.md.
3. Señalar primero contradicciones y dudas pendientes. No resolverlas por cuenta propia.
4. Presentar la estructura de archivos y módulos, y recién después la lógica por etapa: Paso A (sql/schema.sql), Paso B (persistencia, validación y endpoints PHP), Paso C (vista y Vanilla JS).
5. Detenerse al terminar el plan y esperar la revisión. Pasar a Build Mode solo con aprobación y de a un paso.

# Cuándo NO activar

- Correcciones menores de una línea.
- Tareas cuyo plan ya fue revisado y aprobado.
```

---

## Skill 3 (borrador): vista-vanilla-js

```markdown
---
name: vista-vanilla-js
description: Usar al modificar la interfaz de la App de Comentarios (index.html, js/app.js, css/style.css): render seguro de comentarios y respuestas, formato de fecha, envío con fetch y estados del formulario. No usar para endpoints PHP ni para el esquema SQL.
---

# Instrucciones

1. Escapar todo texto recibido de la API al renderizar (escapeHtml o textContent). La API devuelve JSON crudo.
2. Mostrar la fecha como dd/mm/aaaa hh:mm formateando la cadena recibida, sin new Date().
3. Enviar los formularios con fetch + JSON y deshabilitar el botón durante el envío.
4. Mostrar el error recibido del servidor tal cual. Los atributos HTML5 y el contador de caracteres son solo refuerzo visual.
5. Mostrar el formulario "Responder" solo en comentarios principales, nunca en una respuesta.

# Cuándo NO activar

- Cambios en api/ o en sql/schema.sql.
- Frameworks o librerías externas (jQuery, React, Vue, Tailwind).
```